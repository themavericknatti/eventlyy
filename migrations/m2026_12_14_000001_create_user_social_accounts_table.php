<?php

use Ace\Migration;

class m2026_12_14_000001_create_user_social_accounts_table extends Migration
{
    public function up(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `user_social_accounts` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `user_id` BIGINT NOT NULL,
                `provider` VARCHAR(10) NOT NULL,
                `provider_user_id` VARCHAR(180) NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `user_social_provider_identity` (`provider`, `provider_user_id`),
                UNIQUE KEY `user_social_provider_user` (`user_id`, `provider`),
                CONSTRAINT `user_social_accounts_user_fk`
                    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS `user_social_accounts`');
    }
}
