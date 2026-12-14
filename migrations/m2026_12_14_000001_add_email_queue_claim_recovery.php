<?php

use Ace\Migration;

class m2026_12_14_000001_add_email_queue_claim_recovery extends Migration
{
    public function up(): void
    {
        $this->pdo->exec("
            ALTER TABLE `email_queue`
                ADD COLUMN `available_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ADD COLUMN `claimed_at` DATETIME NULL DEFAULT NULL,
                ADD INDEX `idx_email_queue_available` (`status`, `available_at`, `priority`, `created_at`),
                ADD INDEX `idx_email_queue_claimed` (`status`, `claimed_at`)
        ");

        $this->pdo->exec("
            UPDATE `email_queue`
            SET `claimed_at` = DATE_SUB(NOW(), INTERVAL 10 MINUTE)
            WHERE `status` = 'processing'
        ");

        $this->pdo->exec("
            ALTER TABLE `admin_broadcast_logs`
                ADD COLUMN `queue_reference` VARCHAR(100) NULL,
                ADD INDEX `idx_broadcast_queue_reference` (`queue_reference`, `recipient_email`, `status`)
        ");
    }

    public function down(): void
    {
        $this->pdo->exec("
            ALTER TABLE `admin_broadcast_logs`
                DROP INDEX `idx_broadcast_queue_reference`,
                DROP COLUMN `queue_reference`
        ");

        $this->pdo->exec("
            ALTER TABLE `email_queue`
                DROP INDEX `idx_email_queue_available`,
                DROP INDEX `idx_email_queue_claimed`,
                DROP COLUMN `available_at`,
                DROP COLUMN `claimed_at`
        ");
    }
}
