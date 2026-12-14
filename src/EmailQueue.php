<?php

namespace Ace;

class EmailQueue
{
    private const CLAIM_LEASE_MINUTES = 10;

    /**
     * Get the PDO instance from the application.
     */
    private static function pdo(): \PDO
    {
        return Application::$app->db->pdo;
    }

    /**
     * Queue a single email for background delivery.
     * Returns the queue row ID.
     */
    public static function queue(
        string $to,
        string $subject,
        string $view,
        array $params = [],
        ?string $reference = null,
        int $priority = 10
    ): int {
        $pdo = self::pdo();

        // Split "Name <email>" format if provided
        $name = '';
        $email = trim($to);
        if (preg_match('/^(.+?)\s*<([^>]+)>$/', $email, $m)) {
            $name = trim($m[1]);
            $email = trim($m[2]);
        }

        $stmt = $pdo->prepare("
            INSERT INTO email_queue (recipient_email, recipient_name, subject, view_template, view_params, reference, priority)
            VALUES (:email, :name, :subject, :view, :params, :reference, :priority)
        ");
        $stmt->execute([
            ':email'     => $email,
            ':name'      => $name,
            ':subject'   => $subject,
            ':view'      => $view,
            ':params'    => json_encode($params, JSON_UNESCAPED_UNICODE),
            ':reference' => $reference,
            ':priority'  => $priority,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Queue multiple emails at once (batch insert).
     *
     * $messages format: [['to'=>..., 'name'=>..., 'subject'=>..., 'view'=>..., 'params'=>[...]], ...]
     * Returns count of queued items.
     */
    public static function queueMessages(array $messages, ?string $reference = null, int $priority = 10): int
    {
        if (empty($messages)) {
            return 0;
        }

        $pdo = self::pdo();
        $count = 0;
        $ownsTransaction = !$pdo->inTransaction();
        $savepoint = 'email_queue_' . bin2hex(random_bytes(4));

        $stmt = $pdo->prepare("
            INSERT INTO email_queue (recipient_email, recipient_name, subject, view_template, view_params, reference, priority)
            VALUES (:email, :name, :subject, :view, :params, :reference, :priority)
        ");

        if ($ownsTransaction) {
            $pdo->beginTransaction();
        } else {
            $pdo->exec('SAVEPOINT ' . $savepoint);
        }

        try {
            foreach ($messages as $msg) {
                $to = trim($msg['to'] ?? '');
                $name = trim($msg['name'] ?? '');
                $subject = $msg['subject'] ?? '';
                $view = $msg['view'] ?? '';
                $params = $msg['params'] ?? [];

                if (empty($to) || empty($view)) {
                    continue;
                }

                // Handle "Name <email>" format
                if (empty($name) && preg_match('/^(.+?)\s*<([^>]+)>$/', $to, $m)) {
                    $name = trim($m[1]);
                    $to = trim($m[2]);
                }

                $stmt->execute([
                    ':email'     => $to,
                    ':name'      => $name,
                    ':subject'   => $subject,
                    ':view'      => $view,
                    ':params'    => json_encode($params, JSON_UNESCAPED_UNICODE),
                    ':reference' => $reference,
                    ':priority'  => $priority,
                ]);

                $count++;
            }

            if ($ownsTransaction) {
                $pdo->commit();
            } else {
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }

            return $count;
        } catch (\Throwable $e) {
            if ($ownsTransaction) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } else {
                $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
            throw $e;
        }
    }

    /**
     * Process pending emails from the queue (up to $limit).
     * Sends via Mail::send() and retries failed messages through later queue runs.
     * Marks as 'sent' or 'failed' with last_error.
     *
     * @return array ['processed'=>int, 'sent'=>int, 'failed'=>int]
     */
    public static function processQueue(int $limit = 20): array
    {
        $pdo = self::pdo();
        $result = ['processed' => 0, 'sent' => 0, 'failed' => 0];

        $limit = max(1, min(100, $limit));
        self::recoverExpiredClaims($pdo);
        $successStmt = $pdo->prepare("
            UPDATE email_queue
            SET status = 'sent', processed_at = NOW(), claimed_at = NULL, last_error = NULL
            WHERE id = :id AND status = 'processing'
        ");
        $failStmt = $pdo->prepare("
            UPDATE email_queue
            SET status = CASE WHEN attempts >= max_attempts THEN 'failed' ELSE 'pending' END,
                claimed_at = NULL,
                available_at = CASE WHEN attempts >= max_attempts THEN available_at ELSE DATE_ADD(NOW(), INTERVAL 1 MINUTE) END,
                last_error = :error
            WHERE id = :id AND status = 'processing'
        ");

        $broadcastLogSentStmt = $pdo->prepare("
            UPDATE admin_broadcast_logs 
            SET status = 'sent' 
            WHERE queue_reference = :reference
              AND recipient_email = :email
              AND status = 'queued'
        ");
        $broadcastLogFailStmt = $pdo->prepare("
            UPDATE admin_broadcast_logs 
            SET status = 'failed' 
            WHERE queue_reference = :reference
              AND recipient_email = :email
              AND status = 'queued'
        ");

        for ($i = 0; $i < $limit; $i++) {
            $row = self::claimNext($pdo);
            if ($row === null) {
                break;
            }

            $result['processed']++;

            $params = json_decode($row['view_params'], true);
            if (!is_array($params)) {
                $params = [];
            }

            try {
                $sent = Mail::send(
                    $row['recipient_email'],
                    $row['subject'],
                    $row['view_template'],
                    $params,
                    0
                );

                if ($sent) {
                    $successStmt->execute([':id' => $row['id']]);
                    $result['sent']++;

                    // Sync status in admin_broadcast_logs if part of a broadcast
                    if (!empty($row['reference']) && str_starts_with($row['reference'], 'BROADCAST-')) {
                        try {
                            $broadcastLogSentStmt->execute([
                                ':reference' => $row['reference'],
                                ':email' => $row['recipient_email']
                            ]);
                        } catch (\Throwable $eLog) {
                            // Non-blocking log sync failure
                        }
                    }
                } else {
                    $error = Mail::getLastError() ?: 'Mail::send() returned false';
                    $failStmt->execute([':error' => $error, ':id' => $row['id']]);
                    $result['failed']++;

                    if (!empty($row['reference']) && str_starts_with($row['reference'], 'BROADCAST-')) {
                        try {
                            if ((int) $row['attempts'] >= (int) $row['max_attempts']) {
                                $broadcastLogFailStmt->execute([
                                    ':reference' => $row['reference'],
                                    ':email' => $row['recipient_email']
                                ]);
                            }
                        } catch (\Throwable $eLog) {
                            // Non-blocking log sync failure
                        }
                    }
                }
            } catch (\Throwable $e) {
                $failStmt->execute([':error' => $e->getMessage(), ':id' => $row['id']]);
                $result['failed']++;
                error_log("EmailQueue: Failed to send email #{$row['id']}: " . $e->getMessage());

                if (!empty($row['reference']) && str_starts_with($row['reference'], 'BROADCAST-')) {
                    try {
                        if ((int) $row['attempts'] >= (int) $row['max_attempts']) {
                            $broadcastLogFailStmt->execute([
                                ':reference' => $row['reference'],
                                ':email' => $row['recipient_email']
                            ]);
                        }
                    } catch (\Throwable $eLog) {
                        // Non-blocking log sync failure
                    }
                }
            }
        }

        return $result;
    }

    private static function recoverExpiredClaims(\PDO $pdo): void
    {
        $stmt = $pdo->prepare("
            UPDATE email_queue
            SET status = CASE WHEN attempts >= max_attempts THEN 'failed' ELSE 'pending' END,
                claimed_at = NULL,
                available_at = NOW(),
                last_error = 'Worker stopped before completing this email; it was returned to the queue.'
            WHERE status = 'processing'
              AND (claimed_at IS NULL OR claimed_at <= DATE_SUB(NOW(), INTERVAL " . self::CLAIM_LEASE_MINUTES . " MINUTE))
        ");
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            error_log('EmailQueue: Recovered ' . $stmt->rowCount() . ' email(s) from expired worker claims.');
        }

        $broadcastStmt = $pdo->prepare("
            UPDATE admin_broadcast_logs bl
            INNER JOIN email_queue q
                ON q.reference COLLATE utf8mb4_unicode_ci = bl.queue_reference COLLATE utf8mb4_unicode_ci
                AND q.recipient_email COLLATE utf8mb4_unicode_ci = bl.recipient_email COLLATE utf8mb4_unicode_ci
            SET bl.status = 'failed'
            WHERE bl.status = 'queued'
              AND q.status = 'failed'
              AND q.reference LIKE 'BROADCAST-%'
        ");
        $broadcastStmt->execute();
    }

    private static function claimNext(\PDO $pdo): ?array
    {
        $pdo->beginTransaction();
        try {
            $row = $pdo->query("
                SELECT id, recipient_email, recipient_name, subject, view_template, view_params,
                       reference, attempts, max_attempts
                FROM email_queue
                WHERE status = 'pending'
                  AND attempts < max_attempts
                  AND available_at <= NOW()
                ORDER BY priority ASC, created_at ASC
                LIMIT 1
                FOR UPDATE
            ")->fetch(\PDO::FETCH_ASSOC);

            if (!$row) {
                $pdo->commit();
                return null;
            }

            $claimStmt = $pdo->prepare("
                UPDATE email_queue
                SET status = 'processing', attempts = attempts + 1, claimed_at = NOW()
                WHERE id = :id AND status = 'pending'
            ");
            $claimStmt->execute([':id' => $row['id']]);
            if ($claimStmt->rowCount() !== 1) {
                throw new \RuntimeException('Unable to claim email queue row ' . $row['id'] . '.');
            }

            $pdo->commit();
            $row['attempts'] = (int) $row['attempts'] + 1;
            return $row;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Process queue in the background after PHP output is sent.
     * Uses register_shutdown_function + output buffer flushing.
     * Call this once per request to trigger background processing.
     */
    public static function processAfterResponse(int $limit = 20): void
    {
        static $registered = false;
        if ($registered) {
            return;
        }
        $registered = true;

        register_shutdown_function(function () use ($limit) {
            // Try to close the connection to the client first
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } else {
                // Apache/mod_php: flush output and send Connection: close
                if (!headers_sent()) {
                    $size = ob_get_length();
                    if ($size !== false && $size > 0) {
                        header('Content-Length: ' . $size);
                    }
                    header('Connection: close');
                }
                // Flush all output buffers
                while (ob_get_level() > 0) {
                    ob_end_flush();
                }
                flush();
            }

            // Now process emails in background
            ignore_user_abort(true);
            set_time_limit(120);

            try {
                $result = self::processQueue($limit);
                if ($result['failed'] > 0) {
                    error_log('EmailQueue background dispatch: ' . $result['failed'] . ' email(s) failed during this attempt.');
                }
            } catch (\Throwable $e) {
                error_log("EmailQueue background processing error: " . $e->getMessage());
            }
        });
    }

    /**
     * Get queue stats globally or for a specific reference.
     *
     * @return array ['total'=>int, 'pending'=>int, 'processing'=>int, 'sent'=>int, 'failed'=>int]
     */
    public static function getStatus(?string $reference = null): array
    {
        $pdo = self::pdo();

        if ($reference !== null) {
            $stmt = $pdo->prepare("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                FROM email_queue
                WHERE reference = :ref
            ");
            $stmt->execute([':ref' => $reference]);
        } else {
            $stmt = $pdo->query("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
                FROM email_queue
            ");
        }

        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return [
            'total'      => (int) ($row['total'] ?? 0),
            'pending'    => (int) ($row['pending'] ?? 0),
            'processing' => (int) ($row['processing'] ?? 0),
            'sent'       => (int) ($row['sent'] ?? 0),
            'failed'     => (int) ($row['failed'] ?? 0),
        ];
    }
}
