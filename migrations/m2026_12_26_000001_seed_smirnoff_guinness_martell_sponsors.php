<?php

use Ace\Migration;

class m2026_12_26_000001_seed_smirnoff_guinness_martell_sponsors extends Migration
{
    public function up(): void
    {
        $sponsors = [
            [
                'name' => 'Smirnoff',
                'type' => 'text',
                'text_content' => 'SMIRNOFF',
                'text_color' => '#e11d48',
                'text_font' => 'display',
                'text_style' => 'bold_caps',
                'badge_text' => 'SPIRITS PARTNER',
                'website_url' => 'https://smirnoff.com',
                'sort_order' => 8,
            ],
            [
                'name' => 'Guinness',
                'type' => 'text',
                'text_content' => 'GUINNESS',
                'text_color' => '#d4af37',
                'text_font' => 'serif',
                'text_style' => 'bold_caps',
                'badge_text' => 'BEVERAGE PARTNER',
                'website_url' => 'https://guinness.com',
                'sort_order' => 9,
            ],
            [
                'name' => 'Martell',
                'type' => 'text',
                'text_content' => 'MARTELL',
                'text_color' => '#c8a45d',
                'text_font' => 'serif',
                'text_style' => 'bold_caps',
                'badge_text' => 'COGNAC HOUSE',
                'website_url' => 'https://martell.com',
                'sort_order' => 10,
            ],
        ];

        $checkStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `platform_sponsors` WHERE LOWER(`name`) = LOWER(:name)");
        $insertStmt = $this->pdo->prepare("
            INSERT INTO `platform_sponsors`
                (`name`, `type`, `image_url`, `text_content`, `text_color`, `text_font`, `text_style`, `badge_text`, `website_url`, `sort_order`, `is_active`, `created_at`, `updated_at`)
            VALUES
                (:name, :type, NULL, :text_content, :text_color, :text_font, :text_style, :badge_text, :website_url, :sort_order, 1, NOW(), NOW())
        ");

        foreach ($sponsors as $sponsor) {
            $checkStmt->execute(['name' => $sponsor['name']]);
            if ((int)$checkStmt->fetchColumn() > 0) {
                continue;
            }
            $insertStmt->execute($sponsor);
        }
    }

    public function down(): void
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM `platform_sponsors`
            WHERE LOWER(`name`) IN ('smirnoff', 'guinness', 'martell')
        ");
        $stmt->execute();
    }
}
