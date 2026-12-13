<?php

namespace App\Services;

use Ace\Application;
use Ace\EmailQueue;
use Ace\Mail;

class HostPurchaseNotificationService
{
    public function notifyOfTicketPurchase(
        array $event,
        array $tickets,
        string $buyerName,
        string $buyerEmail,
        float $totalAmount,
        string $reference,
        string $paymentMethod
    ): void {
        $organizerId = (int)($event['organizer_id'] ?? 0);
        if ($organizerId <= 0) {
            error_log('Unable to notify event host of ticket purchase: event organizer is missing.');
            return;
        }

        try {
            $hostStmt = Application::$app->db->pdo->prepare('SELECT name, email FROM users WHERE id = :id LIMIT 1');
            $hostStmt->execute(['id' => $organizerId]);
            $host = $hostStmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $lookupError) {
            error_log('Unable to look up event host for ticket purchase notification: ' . $lookupError->getMessage());
            return;
        }

        if (!$host || !filter_var($host['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            error_log('Unable to notify event host of ticket purchase: host email is missing or invalid for event ' . ($event['id'] ?? 'unknown') . '.');
            return;
        }

        $message = [
            'to' => $host['email'],
            'name' => $host['name'] ?? 'Event host',
            'subject' => 'New Ticket Purchase - ' . ($event['name'] ?? 'Your Event'),
            'view' => 'emails/host_ticket_purchase',
            'params' => [
                'host_name' => $host['name'] ?? 'Event host',
                'event_name' => $event['name'] ?? 'Your Event',
                'event_date' => !empty($event['date']) ? date('D, M d, Y g:i A', strtotime($event['date'])) : 'TBA',
                'buyer_name' => $buyerName,
                'buyer_email' => $buyerEmail,
                'tickets' => $tickets,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'reference' => $reference
            ]
        ];

        try {
            if (EmailQueue::queueMessages([$message], $reference, 5) !== 1) {
                throw new \RuntimeException('Host purchase notification was not added to the email queue.');
            }
            EmailQueue::processAfterResponse();
        } catch (\Throwable $queueError) {
            error_log('Host purchase notification queue failed for ' . $reference . ': ' . $queueError->getMessage());
            try {
                Mail::send(
                    $message['to'],
                    $message['subject'],
                    $message['view'],
                    $message['params']
                );
            } catch (\Throwable $mailError) {
                error_log('Host purchase notification email failed for ' . $reference . ': ' . $mailError->getMessage());
            }
        }
    }
}
