<?php

/**
 * Host Payout Setup Reminder Banner
 *
 * Non-blocking banner displayed on key host pages (Dashboard, Create Event)
 * when the host has not yet configured payout bank/account details.
 *
 * @package Eventlyy
 * @subpackage Views/Partials
 */

if (!empty($isAdmin)) {
    return;
}

$__payoutReminderUser = user();
if (!$__payoutReminderUser || empty($__payoutReminderUser->id)) {
    return;
}

$__hasPayoutConfigured = false;
try {
    $__pdo = \Ace\Application::$app->db->pdo;
    $__stmt = $__pdo->prepare("SELECT payout_bank, payout_account FROM host_profiles WHERE user_id = :user_id LIMIT 1");
    $__stmt->execute(['user_id' => (int)$__payoutReminderUser->id]);
    $__profile = $__stmt->fetch(\PDO::FETCH_ASSOC);
    $__hasPayoutConfigured = $__profile && !empty(trim((string)($__profile['payout_bank'] ?? ''))) && !empty(trim((string)($__profile['payout_account'] ?? '')));
} catch (\Throwable $e) {
    return;
}

if ($__hasPayoutConfigured) {
    return;
}
?>
<div class="host-payout-reminder" role="status" aria-live="polite">
    <div class="host-payout-reminder__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
            <line x1="2" y1="10" x2="22" y2="10"></line>
        </svg>
    </div>
    <div class="host-payout-reminder__body">
        <strong>Set up your payout details to get paid</strong>
        <p>You can create and publish events anytime, but you'll need a bank name and account number in Host Settings before receiving ticket payouts.</p>
    </div>
    <a href="<?= e(route('host/settings')) ?>" class="host-payout-reminder__cta">
        Set Up Payouts &rarr;
    </a>
</div>

<style>
.host-payout-reminder {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.95rem 1.25rem;
    margin-bottom: 1.25rem;
    border-radius: 14px;
    background: rgb(245 158 11 / 0.1);
    border: 1px solid rgb(245 158 11 / 0.35);
    color: rgb(var(--text));
    flex-wrap: wrap;
}

:root[data-theme='dark'] .host-payout-reminder {
    background: rgb(245 158 11 / 0.12);
    border-color: rgb(245 158 11 / 0.3);
}

.host-payout-reminder__icon {
    flex: 0 0 auto;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgb(245 158 11 / 0.16);
    color: #d97706;
}

:root[data-theme='dark'] .host-payout-reminder__icon {
    color: #fbbf24;
}

.host-payout-reminder__body {
    flex: 1 1 240px;
    min-width: 0;
}

.host-payout-reminder__body strong {
    display: block;
    font-size: 0.92rem;
    font-weight: 700;
    color: rgb(var(--text));
    margin-bottom: 0.15rem;
}

.host-payout-reminder__body p {
    margin: 0;
    font-size: 0.82rem;
    line-height: 1.45;
    color: rgb(var(--muted));
}

.host-payout-reminder__cta {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.55rem 1.05rem;
    border-radius: 10px;
    background: #d97706;
    color: #ffffff !important;
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 0.15s ease, transform 0.15s ease;
}

.host-payout-reminder__cta:hover {
    background: #b45309;
    transform: translateY(-1px);
}

@media (max-width: 640px) {
    .host-payout-reminder {
        padding: 0.85rem 1rem;
        gap: 0.75rem;
    }
    .host-payout-reminder__cta {
        width: 100%;
    }
}
</style>
