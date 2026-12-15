<?php

/**
 * Dedicated Flyer Checkout Page
 *
 * Editorial Box-Office & Ticket Stub single-page checkout.
 * Matches the Broadsheet Flyer design with Light & Dark modes and full responsiveness.
 *
 * @package Eventlyy
 * @subpackage Views/Flyer
 */

$eventDate = strtotime($event->date ?? '');
$currencySymbol = get_currency_symbol();
$flyerUrl = $flyerUrl ?? event_flyer_url($event);
$siteTitle = site_setting('site_title', 'Eventlyy');
$totalPassesCount = 0;
if (!empty($selectedItems) && is_iterable($selectedItems)) {
    foreach ($selectedItems as $item) {
        $totalPassesCount += (int)($item['qty'] ?? 0);
    }
}
$isFreeOrder = (!empty($selectedItems) && $totalAmount <= 0.00);

// Layaway (Partial Payment / Installment Plan) Configuration
$allowLayaway = !empty($event->allow_partial_payment);
$minPercent = (int)($event->partial_payment_min_percent ?? 25);
if ($minPercent < 10 || $minPercent > 90) {
    $minPercent = 25;
}
$depositTicketSubtotal = round($subtotal * ($minPercent / 100), 2);
$totalCharges = ($passFee && $subtotal > 0 ? $fee : 0.00) + ($subtotal > 0 ? $extraCharge : 0.00);
$layawayDueToday = $depositTicketSubtotal + $totalCharges;
$layawayRemainingBalance = max(0, $subtotal - $depositTicketSubtotal);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>Express Checkout — <?= e($event->name) ?></title>

    <?= site_favicon_tags() ?>

    <script>
        (function() {
            try {
                var saved = localStorage.getItem('theme');
                if (saved) {
                    document.documentElement.setAttribute('data-theme', saved);
                } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">

    <?php $flyerCheckoutVer = asset_version('assets/css/flyer-checkout.css'); ?>
    <link rel="stylesheet" href="{{ route('assets/css/flyer-checkout.css') }}?v=<?= $flyerCheckoutVer ?>">

    <?php
    $thPrimaryHex   = function_exists('theme_primary_color') ? theme_primary_color() : '#108a55';
    $thSecondaryHex = function_exists('theme_secondary_color') ? theme_secondary_color() : '#1aae6c';
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $thPrimaryHex))   $thPrimaryHex   = '#108a55';
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $thSecondaryHex)) $thSecondaryHex = '#1aae6c';

    $thToRgb = function (string $hex): string {
        $hex = ltrim($hex, '#');
        return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
    };
    $thPrimaryRgb   = $thToRgb($thPrimaryHex);
    $thSecondaryRgb = $thToRgb($thSecondaryHex);
    ?>
    <style id="flyer-checkout-theme-overrides">
    :root {
        --flyer-dominant-rgb: <?= $thPrimaryRgb ?>;
        --flyer-dominant: <?= $thPrimaryHex ?>;
        --flyer-accent: <?= $thSecondaryHex ?>;
        --flyer-accent-rgb: <?= $thSecondaryRgb ?>;
    }
    </style>
</head>
<body>

    <!-- Top Navigation -->
    <header class="co-nav">
        <div class="co-nav-inner">
            <div class="co-nav-left">
                <a href="<?= url('/') ?>" title="<?= e($siteTitle) ?> Home" aria-label="<?= e($siteTitle) ?> Home">
                    <?= site_logo_render('flyer') ?>
                </a>
                <a href="<?= e($flyerUrl) ?>" class="back-pill-btn" title="Return to flyer poster">
                    ← Back to Flyer
                </a>
            </div>
            <div class="co-nav-right">
                <span class="checkout-security-pill">256-Bit SSL</span>
                <button type="button" id="co-theme-toggle" class="co-theme-btn" aria-label="Toggle theme" title="Toggle theme">🌓</button>
            </div>
        </div>
    </header>

    <!-- Editorial Split Stage -->
    <main class="checkout-single-stage">
        <div class="checkout-glass-pod">

            <!-- Left: Ticket Stub & Ledger Summary -->
            <section class="summary-column" aria-label="Order Summary">
                <div class="summary-header">
                    <div class="summary-overline">Order Summary</div>
                    <h1><?= e($event->name) ?></h1>
                    <div class="summary-meta-text">
                        <span><?= $eventDate ? date('l, M d, Y • g:i A', $eventDate) : 'Date TBA' ?></span>
                        <span><?= e($event->location ?? 'Venue TBA') ?></span>
                    </div>
                </div>

                <div>
                    <span class="summary-section-label">Selected Passes (<?= $totalPassesCount ?>)</span>
                    <div class="selected-tickets-box">
                        <?php if (empty($selectedItems)): ?>
                            <p style="font-size:0.86rem; color:var(--co-muted); padding:1rem 0;">No tickets currently selected.</p>
                        <?php else: ?>
                            <?php foreach ($selectedItems as $item):
                                $fKind = $item['ticket_kind'] ?? 'standard';
                                $fAdmits = (int)($item['admits'] ?? 1);
                                $fHasSeating = !empty($item['has_seating']) || !empty($item['section_name']);
                                $fSection = $item['section_name'] ?? '';
                                $fRow = $item['row_name'] ?? '';
                                $fSeatStart = $item['seat_start'] ?? null;
                            ?>
                                <div class="ticket-item-pill">
                                    <div class="ticket-item-top">
                                        <strong class="ticket-item-title"><?= e($item['name']) ?></strong>
                                        <strong class="ticket-item-price">
                                            <?= (float)$item['subtotal'] > 0 ? format_price($item['subtotal']) : 'Free' ?>
                                        </strong>
                                    </div>
                                    <div class="ticket-item-meta">
                                        <span>Qty: <strong><?= (int)$item['qty'] ?></strong></span>
                                        <?php if ($fKind === 'duo' || $fAdmits === 2): ?>
                                            <span>&middot;</span>
                                            <span>Duo Pass (Admits 2)</span>
                                        <?php elseif ($fAdmits > 1): ?>
                                            <span>&middot;</span>
                                            <span>Admits <?= $fAdmits ?></span>
                                        <?php endif; ?>
                                        <?php if ($fHasSeating): ?>
                                            <span>&middot;</span>
                                            <span><?= $fSection ? 'Section ' . e($fSection) : 'Seated' ?><?= $fRow ? ' · Row ' . e($fRow) : '' ?><?= $fSeatStart !== null ? ' · Seat ' . e($fSeatStart) : '' ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Perforated Stub Receipt Ledger -->
                <div class="breakdown-charges-box">
                    <div class="charge-row">
                        <span>Subtotal</span>
                        <strong id="val-subtotal"><?= (!empty($selectedItems) && $subtotal <= 0) ? 'Free' : format_price($subtotal) ?></strong>
                    </div>

                    <div class="charge-row" id="row-fee" style="<?= $fee > 0 ? '' : 'display:none;' ?>">
                        <span>Platform Fee (<?= $platformFeePercent ?>%)</span>
                        <strong id="val-fee"><?= format_price($fee) ?></strong>
                    </div>

                    <div class="charge-row" id="row-extra" style="<?= $extraCharge > 0 ? '' : 'display:none;' ?>">
                        <span>Processing</span>
                        <strong id="val-extra"><?= format_price($extraCharge) ?></strong>
                    </div>

                    <div class="charge-row charge-row--addons" id="row-addons" style="display:none;">
                        <span>Add-Ons &amp; Merch</span>
                        <strong id="val-addons">+<?= format_price(0) ?></strong>
                    </div>

                    <div class="charge-row charge-row--discount" id="row-discount" style="display:none;">
                        <span>Discount Applied</span>
                        <strong id="val-discount">-</strong>
                    </div>

                    <div class="charge-row charge-row--discount" id="row-credit" style="display:none;">
                        <span>Event Credit Applied</span>
                        <strong id="val-credit">-</strong>
                    </div>

                    <div class="charge-row" id="row-layaway-deposit" style="display:none;">
                        <span>Deposit Portion (<?= $minPercent ?>%)</span>
                        <strong id="val-layaway-deposit"><?= format_price($depositTicketSubtotal) ?></strong>
                    </div>
                    <div class="charge-row" id="row-layaway-remaining" style="display:none;">
                        <span>Remaining Balance Later</span>
                        <strong id="val-layaway-remaining"><?= format_price($layawayRemainingBalance) ?></strong>
                    </div>

                    <div class="charge-row grand-total">
                        <span id="label-total-due">Total Due</span>
                        <strong id="val-total">
                            <?= (!empty($selectedItems) && $totalAmount <= 0) ? 'Free' : format_price($totalAmount) ?>
                        </strong>
                    </div>
                </div>

                <div class="summary-trust-badges">
                    <span>SSL Encrypted</span>
                    <span>&middot;</span>
                    <span>Instant QR Issuance</span>
                    <span>&middot;</span>
                    <span>Verified Host</span>
                </div>
            </section>

            <!-- Right: Attendee & Payment Action Pane -->
            <section class="form-column" aria-label="Attendee Details and Payment">
                <div class="form-header">
                    <h2>Attendee Details</h2>
                    <p>Your tickets and digital QR pass will be delivered immediately to this address.</p>
                </div>

                <form method="POST" action="<?= e(url('f/' . (!empty($event->custom_url) ? $event->custom_url : ($event->slug ?? $event->id)) . '/checkout')) ?>" id="flyer-checkout-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= e($event->id) ?>">
                    <?php
                        $effectiveRef = !empty($refCode) ? $refCode : trim($_GET['ref'] ?? ($_POST['ref'] ?? ''));
                        if (!empty($effectiveRef)):
                    ?>
                        <input type="hidden" name="ref" value="<?= e($effectiveRef) ?>">
                    <?php endif; ?>

                    <?php foreach ($qtyMap as $ttId => $q): ?>
                        <input type="hidden" name="qty[<?= (int)$ttId ?>]" value="<?= (int)$q ?>">
                    <?php endforeach; ?>

                    <div class="input-group">
                        <label for="att-name">Full Name *</label>
                        <input type="text" id="att-name" name="name" class="cyber-input" required autocomplete="name" placeholder="e.g. Jane Doe" value="<?= e($currentUser->name ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="att-email">Email Address *</label>
                        <input type="email" id="att-email" name="email" class="cyber-input" required autocomplete="email" autocorrect="off" autocapitalize="off" spellcheck="false" placeholder="e.g. jane@example.com" value="<?= e($currentUser->email ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="att-phone">
                            WhatsApp / Mobile Number
                            <span class="co-rec-tag">Recommended</span>
                        </label>
                        <input type="tel" id="att-phone" name="phone" class="cyber-input" autocomplete="tel" placeholder="e.g. +234 801 234 5678" value="<?= e($currentUser->phone ?? '') ?>">
                    </div>

                    <div class="co-wa-row">
                        <input type="checkbox" name="whatsapp_delivery" id="chk-flyer-whatsapp" value="1" checked>
                        <label for="chk-flyer-whatsapp">
                            <strong>Send ticket QR pass to WhatsApp</strong>
                            <span class="co-wa-sub">Deliver admission QR pass and event-day gate alerts directly to WhatsApp.</span>
                        </label>
                    </div>

                    <div class="input-group">
                        <label for="promo-code">Promo Code</label>
                        <div class="promo-flex-wrap">
                            <input type="text" id="promo-code" name="promo_code" class="cyber-input" placeholder="e.g. DISCOUNT20" autocomplete="off" style="text-transform:uppercase;">
                            <button type="button" class="promo-apply-btn" id="btn-apply-code">Apply</button>
                        </div>
                        <span id="promo-status-msg" class="promo-status-msg" aria-live="polite"></span>
                    </div>

                    <div class="co-credit-box">
                        <div class="co-credit-head">
                            <label>Have Event Credits?</label>
                            <a href="<?= \url('/layaway/credits') ?>" target="_blank" class="co-credit-link">Check balance ↗</a>
                        </div>
                        <?php if (!empty($totalCreditBalance) && $totalCreditBalance > 0): ?>
                            <p class="co-credit-desc">Available credit: <strong><?= format_price($totalCreditBalance) ?></strong></p>
                            <button type="button" class="co-credit-btn" id="btn-apply-credit">
                                Apply <?= format_price(min($totalCreditBalance, $totalAmount)) ?> Credit
                            </button>
                        <?php else: ?>
                            <p class="co-credit-desc">Redeem credits from uncompleted layaways on this purchase.</p>
                            <button type="button" class="co-credit-btn" id="btn-apply-credit">Apply Available Credits</button>
                        <?php endif; ?>
                        <input type="hidden" name="use_credit" id="flyer-use-credit-input" value="0">
                        <span id="credit-status-msg" class="promo-status-msg" style="display:none;" aria-live="polite"></span>
                    </div>

                    <?php if (!empty($eventAddons)): ?>
                    <div class="flyer-addons-section">
                        <div class="co-addons-head">
                            <h3>Ticket Add-Ons &amp; Merch</h3>
                            <span class="co-addons-tag">Optional</span>
                        </div>
                        <div class="co-addons-list">
                            <?php foreach ($eventAddons as $addon):
                                $aId = (int)$addon['id'];
                                $aPrice = (float)$addon['price'];
                                $aStock = $addon['quantity'] !== null ? max(0, (int)$addon['quantity'] - (int)($addon['total_sold'] ?? $addon['sold_count'] ?? 0)) : null;
                                $isSoldOut = ($aStock !== null && $aStock <= 0);
                            ?>
                                <div class="flyer-addon-item" data-addon-id="<?= $aId ?>" data-price="<?= $aPrice ?>">
                                    <div class="flyer-addon-thumb-wrap">
                                        <?php if (!empty($addon['image'])): ?>
                                            <img src="<?= e($addon['image']) ?>" alt="<?= e($addon['name']) ?>" onclick="openFlyerAddonImageModal('<?= e($addon['image']) ?>', '<?= e(addslashes($addon['name'])) ?>')" title="Click to view image">
                                        <?php else: ?>
                                            <span style="font-size:1.1rem; opacity:0.6;">+</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="co-addon-info">
                                        <div class="co-addon-title-row">
                                            <strong><?= e($addon['name']) ?></strong>
                                            <span class="co-addon-price"><?= $aPrice > 0 ? format_price($aPrice) : 'Free' ?></span>
                                            <?php if ($isSoldOut): ?>
                                                <span style="font-size:0.72rem; font-weight:700; color:#dc2626;">Sold Out</span>
                                            <?php elseif ($aStock !== null && $aStock <= 10): ?>
                                                <span style="font-size:0.72rem; font-weight:700; color:#d97706;">Only <?= $aStock ?> left</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($addon['description'])): ?>
                                            <p class="co-addon-desc"><?= e($addon['description']) ?></p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="co-addon-stepper">
                                        <?php if ($isSoldOut): ?>
                                            <span style="font-size:0.76rem; color:var(--co-muted); font-weight:600;">Sold Out</span>
                                        <?php else: ?>
                                            <button type="button" class="flyer-addon-minus" data-id="<?= $aId ?>" aria-label="Decrease quantity">−</button>
                                            <input type="number" name="addons[<?= $aId ?>]" id="flyer-addon-qty-<?= $aId ?>" class="flyer-addon-qty" value="0" min="0" <?= $aStock !== null ? 'max="' . $aStock . '"' : '' ?> data-price="<?= $aPrice ?>" data-name="<?= e($addon['name']) ?>">
                                            <button type="button" class="flyer-addon-plus" data-id="<?= $aId ?>" aria-label="Increase quantity">+</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($allowLayaway && !$isFreeOrder && !empty($selectedItems)): ?>
                    <div class="payment-plan-section">
                        <label class="payment-plan-label">Payment Plan</label>
                        <input type="hidden" name="payment_type" id="input-payment-type" value="full">
                        <input type="hidden" name="deposit_percent" id="input-deposit-percent" value="<?= (int)$minPercent ?>">

                        <div class="payment-plan-grid">
                            <button type="button" class="payment-plan-card payment-plan-card--active" id="plan-btn-full" onclick="selectFlyerPaymentType('full')">
                                <div class="plan-card-header">
                                    <strong class="plan-card-title">Pay in Full</strong>
                                    <span class="plan-card-badge" id="plan-badge-full">Active</span>
                                </div>
                                <p class="plan-card-desc">
                                    Pay <strong id="plan-full-text"><?= format_price($totalAmount) ?></strong> today for instant QR passes.
                                </p>
                            </button>

                            <button type="button" class="payment-plan-card" id="plan-btn-layaway" onclick="selectFlyerPaymentType('layaway')">
                                <div class="plan-card-header">
                                    <strong class="plan-card-title">Reserve with Deposit</strong>
                                    <span class="plan-card-badge"><?= $minPercent ?>% Min</span>
                                </div>
                                <p class="plan-card-desc">
                                    Pay <strong id="plan-layaway-due-text"><?= format_price($layawayDueToday) ?></strong> today; balance <span id="plan-layaway-remain-text"><?= format_price($layawayRemainingBalance) ?></span> later.
                                </p>
                            </button>
                        </div>

                        <div class="layaway-plan-details" id="layaway-plan-details" style="display:none;">
                            <strong>Layaway Breakdown</strong>
                            <div class="layaway-details-row">
                                <span>Ticket Deposit (<?= $minPercent ?>%)</span>
                                <strong id="layaway-box-deposit"><?= format_price($depositTicketSubtotal) ?></strong>
                            </div>
                            <?php if ($fee > 0): ?>
                            <div class="layaway-details-row">
                                <span>Platform Fee (<?= $platformFeePercent ?>%)</span>
                                <strong><?= format_price($fee) ?></strong>
                            </div>
                            <?php endif; ?>
                            <?php if ($extraCharge > 0): ?>
                            <div class="layaway-details-row">
                                <span>Processing Charge</span>
                                <strong><?= format_price($extraCharge) ?></strong>
                            </div>
                            <?php endif; ?>
                            <div class="layaway-details-row">
                                <span>Due Today</span>
                                <strong id="layaway-box-due-today"><?= format_price($layawayDueToday) ?></strong>
                            </div>
                            <div class="layaway-details-row">
                                <span>Remaining Later</span>
                                <strong id="layaway-box-remaining"><?= format_price($layawayRemainingBalance) ?></strong>
                            </div>
                            <div class="layaway-details-note">
                                Your pass is reserved immediately; QR ticket activates once the remaining balance is paid before the event.
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="payment-method-indicator">
                        <div>
                            <span id="pm-icon"><?= $isFreeOrder ? '🎁' : '💳' ?></span>
                            <span id="pm-label"><?= $isFreeOrder ? 'Complimentary Registration (No Payment Required)' : 'Secured via Paystack Gateway' ?></span>
                        </div>
                        <span class="payment-badge" id="pm-badge"><?= $isFreeOrder ? 'FREE' : 'SECURE' ?></span>
                    </div>

                    <input type="hidden" name="payment_method" id="input-payment-method" value="<?= $isFreeOrder ? 'free' : 'paystack' ?>">

                    <div>
                        <button type="submit" class="pay-action-btn" id="btn-pay-action" <?= empty($selectedItems) ? 'disabled' : '' ?>>
                            <span id="pay-btn-icon"><?= $isFreeOrder ? '⚡' : '🔒' ?></span>
                            <span id="pay-btn-text">
                                <?php if (empty($selectedItems)): ?>
                                    Select Tickets to Continue
                                <?php elseif ($isFreeOrder): ?>
                                    Claim Free Tickets
                                <?php else: ?>
                                    Pay <?= format_price($totalAmount) ?> with Paystack
                                <?php endif; ?>
                            </span>
                        </button>
                        <p class="form-trust-note">
                            By completing this order, you agree to the Terms of Service. Admission passes are generated instantly.
                        </p>
                    </div>
                </form>
            </section>

        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var themeBtn = document.getElementById('co-theme-toggle');
        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('theme', next); } catch (e) {}
            });
        }

        const promoBtn = document.getElementById('btn-apply-code');
        const promoInput = document.getElementById('promo-code');
        const promoMsg = document.getElementById('promo-status-msg');
        const rowDiscount = document.getElementById('row-discount');
        const valDiscount = document.getElementById('val-discount');
        const valTotal = document.getElementById('val-total');
        const labelTotal = document.getElementById('label-total-due');
        const payBtn = document.getElementById('btn-pay-action');
        const payBtnText = document.getElementById('pay-btn-text');
        const payBtnIcon = document.getElementById('pay-btn-icon');
        const pmLabel = document.getElementById('pm-label');
        const rowAddons = document.getElementById('row-addons');
        const valAddons = document.getElementById('val-addons');
        const valSubtotal = document.getElementById('val-subtotal');
        const pmBadge = document.getElementById('pm-badge');
        const pmIcon = document.getElementById('pm-icon');
        const pmInput = document.getElementById('input-payment-method');
        const rowFee = document.getElementById('row-fee');
        const valFee = document.getElementById('val-fee');
        const rowExtra = document.getElementById('row-extra');
        const valExtra = document.getElementById('val-extra');
        const form = document.getElementById('flyer-checkout-form');

        const eventId = '<?= $event->id ?>';
        const baseTicketSubtotal = <?= (float)$subtotal ?>;
        const passFee = <?= $passFee ? 'true' : 'false' ?>;
        const platformFeePercent = <?= (float)$platformFeePercent ?>;
        const baseExtraCharge = <?= (float)$extraCharge ?>;
        const minPercent = <?= (int)$minPercent ?>;
        const currencySymbol = '<?= e($currencySymbol) ?>';

        let appliedDiscount = 0.0;
        let currentPaymentType = 'full';
        let formattedTotalFull = '<?= format_price($totalAmount) ?>';
        let formattedLayawayDue = '<?= format_price($layawayDueToday) ?>';
        let formattedDepositTicket = '<?= format_price($depositTicketSubtotal) ?>';
        let formattedLayawayRemaining = '<?= format_price($layawayRemainingBalance) ?>';

        function formatMoney(amount) {
            return currencySymbol + Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function recalcFlyerAll() {
            let addonsSubtotal = 0.0;
            const addonInputs = document.querySelectorAll('.flyer-addon-qty');
            addonInputs.forEach(input => {
                const qty = parseInt(input.value || 0, 10);
                const price = parseFloat(input.dataset.price || 0);
                if (qty > 0 && price > 0) addonsSubtotal += (qty * price);
            });

            if (rowAddons && valAddons) {
                if (addonsSubtotal > 0) {
                    rowAddons.style.display = 'flex';
                    valAddons.textContent = '+' + formatMoney(addonsSubtotal);
                } else {
                    rowAddons.style.display = 'none';
                }
            }

            const combinedSubtotal = baseTicketSubtotal + addonsSubtotal;
            if (valSubtotal) valSubtotal.textContent = combinedSubtotal > 0 ? formatMoney(combinedSubtotal) : 'Free';

            const netSubtotal = Math.max(0, combinedSubtotal - appliedDiscount);
            const calcFee = (passFee && netSubtotal > 0) ? Math.round(netSubtotal * (platformFeePercent / 100) * 100) / 100 : 0.00;
            const calcExtraCharge = netSubtotal > 0 ? baseExtraCharge : 0.00;
            const finalTotal = netSubtotal > 0 ? Math.max(0, Math.round((netSubtotal + calcFee + calcExtraCharge) * 100) / 100) : 0.00;

            if (valFee) valFee.textContent = formatMoney(calcFee);
            if (rowFee) rowFee.style.display = calcFee > 0 ? 'flex' : 'none';
            if (valExtra) valExtra.textContent = formatMoney(calcExtraCharge);
            if (rowExtra) rowExtra.style.display = calcExtraCharge > 0 ? 'flex' : 'none';

            const isFree = (finalTotal <= 0);
            const newDepositTicket = Math.round(netSubtotal * (minPercent / 100) * 100) / 100;
            const newLayawayDue = Math.round((newDepositTicket + calcFee + calcExtraCharge) * 100) / 100;
            const newLayawayRemain = Math.max(0, Math.round((netSubtotal - newDepositTicket) * 100) / 100);

            formattedTotalFull = finalTotal > 0 ? formatMoney(finalTotal) : 'Free';
            formattedLayawayDue = formatMoney(newLayawayDue);
            formattedDepositTicket = formatMoney(newDepositTicket);
            formattedLayawayRemaining = formatMoney(newLayawayRemain);

            const planFullText = document.getElementById('plan-full-text');
            const planDueText = document.getElementById('plan-layaway-due-text');
            const planRemainText = document.getElementById('plan-layaway-remain-text');
            const boxDeposit = document.getElementById('layaway-box-deposit');
            const boxDue = document.getElementById('layaway-box-due-today');
            const boxRemain = document.getElementById('layaway-box-remaining');
            const valDep = document.getElementById('val-layaway-deposit');
            const valRemain = document.getElementById('val-layaway-remaining');
            const planSection = document.querySelector('.payment-plan-section');

            if (planFullText) planFullText.textContent = formattedTotalFull;
            if (planDueText) planDueText.textContent = formattedLayawayDue;
            if (planRemainText) planRemainText.textContent = formattedLayawayRemaining;
            if (boxDeposit) boxDeposit.textContent = formattedDepositTicket;
            if (boxDue) boxDue.textContent = formattedLayawayDue;
            if (boxRemain) boxRemain.textContent = formattedLayawayRemaining;
            if (valDep) valDep.textContent = formattedDepositTicket;
            if (valRemain) valRemain.textContent = formattedLayawayRemaining;

            if (isFree) {
                if (planSection) planSection.style.display = 'none';
                if (valTotal) valTotal.textContent = 'Free';
                if (payBtnText) payBtnText.textContent = 'Claim Free Tickets';
                if (payBtnIcon) payBtnIcon.textContent = '⚡';
                if (pmLabel) pmLabel.textContent = 'Complimentary Registration (No Payment Required)';
                if (pmBadge) pmBadge.textContent = 'FREE';
                if (pmIcon) pmIcon.textContent = '🎁';
                if (pmInput) pmInput.value = 'free';
            } else {
                if (planSection) planSection.style.display = 'flex';
                if (pmBadge) pmBadge.textContent = 'SECURE';
                if (pmIcon) pmIcon.textContent = '💳';
                if (pmInput) pmInput.value = 'paystack';
                if (payBtnIcon) payBtnIcon.textContent = '🔒';
                selectFlyerPaymentType(currentPaymentType);
            }
        }

        document.querySelectorAll('.flyer-addon-minus').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const input = document.getElementById('flyer-addon-qty-' + this.dataset.id);
                if (input) {
                    let val = parseInt(input.value || 0, 10);
                    if (val > 0) { input.value = val - 1; recalcFlyerAll(); }
                }
            });
        });

        document.querySelectorAll('.flyer-addon-plus').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const input = document.getElementById('flyer-addon-qty-' + this.dataset.id);
                if (input) {
                    let val = parseInt(input.value || 0, 10);
                    const max = input.getAttribute('max') ? parseInt(input.getAttribute('max'), 10) : 9999;
                    if (val < max) { input.value = val + 1; recalcFlyerAll(); }
                }
            });
        });

        document.querySelectorAll('.flyer-addon-qty').forEach(input => {
            input.addEventListener('input', function() {
                let val = parseInt(this.value || 0, 10);
                if (isNaN(val) || val < 0) val = 0;
                const maxAttr = this.getAttribute('max');
                if (maxAttr && val > parseInt(maxAttr, 10)) val = parseInt(maxAttr, 10);
                this.value = val;
                recalcFlyerAll();
            });
        });

        window.selectFlyerPaymentType = function(type) {
            currentPaymentType = type;
            const input = document.getElementById('input-payment-type');
            const details = document.getElementById('layaway-plan-details');
            const btnFull = document.getElementById('plan-btn-full');
            const btnLayaway = document.getElementById('plan-btn-layaway');
            const badgeFull = document.getElementById('plan-badge-full');
            const rowDeposit = document.getElementById('row-layaway-deposit');
            const rowRemaining = document.getElementById('row-layaway-remaining');

            if (input) input.value = type;

            if (type === 'layaway') {
                if (details) details.style.display = 'flex';
                if (btnLayaway) btnLayaway.classList.add('payment-plan-card--active');
                if (btnFull) btnFull.classList.remove('payment-plan-card--active');
                if (badgeFull) badgeFull.style.display = 'none';
                if (rowDeposit) rowDeposit.style.display = 'flex';
                if (rowRemaining) rowRemaining.style.display = 'flex';
                if (labelTotal) labelTotal.textContent = 'Due Today (Deposit + Fees)';
                if (valTotal) valTotal.textContent = formattedLayawayDue;
                if (payBtnText) payBtnText.textContent = `Pay Deposit (${formattedLayawayDue}) with Paystack`;
                if (pmLabel) pmLabel.textContent = 'Secured Deposit via Paystack Gateway';
            } else {
                if (details) details.style.display = 'none';
                if (btnFull) btnFull.classList.add('payment-plan-card--active');
                if (btnLayaway) btnLayaway.classList.remove('payment-plan-card--active');
                if (badgeFull) badgeFull.style.display = 'inline-block';
                if (rowDeposit) rowDeposit.style.display = 'none';
                if (rowRemaining) rowRemaining.style.display = 'none';
                if (labelTotal) labelTotal.textContent = 'Total Due';
                if (valTotal) valTotal.textContent = formattedTotalFull;
                if (payBtnText) payBtnText.textContent = `Pay ${formattedTotalFull} with Paystack`;
                if (pmLabel) pmLabel.textContent = 'Secured via Paystack Gateway';
            }
        };

        if (promoBtn && promoInput) {
            promoInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); promoBtn.click(); }
            });

            promoBtn.addEventListener('click', function() {
                const code = promoInput.value.trim();
                if (!code) {
                    promoMsg.textContent = 'Please enter a coupon code.';
                    promoMsg.style.color = '#ef4444';
                    return;
                }
                const emailInput = document.getElementById('att-email');
                const emailVal = emailInput ? emailInput.value.trim() : '';

                promoBtn.disabled = true;
                promoBtn.textContent = 'Verifying...';

                fetch('/checkout/validate-promo', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({
                        code: code, event_id: eventId, subtotal: baseTicketSubtotal, email: emailVal,
                        csrf_token: '<?= e(csrf_token()) ?>'
                    })
                })
                .then(r => r.json())
                .then(data => {
                    promoBtn.disabled = false;
                    promoBtn.textContent = 'Apply';
                    if (data.success) {
                        promoMsg.textContent = '✓ ' + (data.message || 'Coupon code applied!');
                        promoMsg.style.color = '#10b981';
                        promoInput.style.borderColor = '#10b981';
                        if (rowDiscount && valDiscount) {
                            rowDiscount.style.display = 'flex';
                            valDiscount.textContent = '-' + data.formatted_discount;
                        }
                        const discAmount = parseFloat(data.discount !== undefined ? data.discount : (data.discount_amount || 0));
                        appliedDiscount = (data.is_free || discAmount >= baseTicketSubtotal) ? (baseTicketSubtotal + 999999) : discAmount;
                        recalcFlyerAll();
                    } else {
                        promoMsg.textContent = '✕ ' + (data.message || 'Invalid promo code.');
                        promoMsg.style.color = '#ef4444';
                        promoInput.style.borderColor = '#ef4444';
                    }
                })
                .catch(() => {
                    promoBtn.disabled = false;
                    promoBtn.textContent = 'Apply';
                    promoMsg.textContent = 'Network error while validating promo code.';
                    promoMsg.style.color = '#ef4444';
                });
            });
        }

        const creditBtn = document.getElementById('btn-apply-credit');
        const creditMsg = document.getElementById('credit-status-msg');
        const rowCredit = document.getElementById('row-credit');
        const valCredit = document.getElementById('val-credit');
        const useCreditInput = document.getElementById('flyer-use-credit-input');

        let flyerOtpModal = null;
        function getFlyerCreditEmail() {
            const emailInput = document.querySelector('input[name="email"]') || document.getElementById('buyer-email');
            return emailInput ? emailInput.value.trim() : '<?= !empty($currentUser->email) ? e($currentUser->email) : '' ?>';
        }

        function createFlyerOtpModal() {
            if (flyerOtpModal) return;
            const div = document.createElement('div');
            div.id = 'flyer-credit-otp-modal';
            div.innerHTML = `
                <div style="position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:9999; display:flex; align-items:center; justify-content:center; padding:1rem;">
                    <div style="background:var(--co-surface); color:var(--co-text); border:1px solid var(--co-line); border-radius:12px; padding:1.75rem; max-width:400px; width:100%; text-align:center;">
                        <h3 style="margin:0 0 0.45rem; font-size:1.1rem;">Email Verification Required</h3>
                        <p id="flyer-otp-desc" style="font-size:0.84rem; color:var(--co-muted); margin:0 0 1.1rem;">A 6-digit code has been sent to your email.</p>
                        <div id="flyer-otp-msg" style="display:none; margin-bottom:0.75rem; padding:0.5rem; border-radius:6px; font-size:0.82rem; font-weight:600;"></div>
                        <input type="text" id="flyer-otp-input" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" placeholder="••••••"
                               style="width:100%; text-align:center; font-size:1.45rem; font-weight:700; letter-spacing:0.3em; padding:0.65rem; border:1.5px solid var(--co-line-strong); border-radius:8px; background:var(--co-bg); color:var(--co-text); outline:none; font-family:monospace; box-sizing:border-box;" />
                        <button type="button" id="flyer-otp-verify" style="width:100%; margin-top:0.75rem; padding:0.75rem; border:none; border-radius:8px; background:var(--flyer-dominant); color:#fff; font-weight:700; font-size:0.94rem; cursor:pointer;">Verify &amp; Apply Credits</button>
                        <button type="button" id="flyer-otp-resend" style="margin-top:0.5rem; background:none; border:none; color:var(--flyer-dominant); font-size:0.82rem; font-weight:600; cursor:pointer; text-decoration:underline;">Resend Code</button>
                        <button type="button" id="flyer-otp-cancel" style="margin-top:0.25rem; background:none; border:none; color:var(--co-muted); font-size:0.82rem; cursor:pointer;">Cancel</button>
                    </div>
                </div>`;
            document.body.appendChild(div);
            flyerOtpModal = div;

            document.getElementById('flyer-otp-cancel').addEventListener('click', () => { flyerOtpModal.style.display = 'none'; creditBtn.disabled = false; creditBtn.textContent = 'Apply Available Credits'; });
            document.getElementById('flyer-otp-verify').addEventListener('click', flyerVerifyOtp);
            document.getElementById('flyer-otp-resend').addEventListener('click', () => { flyerSendOtp(getFlyerCreditEmail()); });
            document.getElementById('flyer-otp-input').addEventListener('keydown', (e) => { if (e.key === 'Enter') flyerVerifyOtp(); });
        }

        function flyerShowOtpMsg(msg, isError) {
            const el = document.getElementById('flyer-otp-msg');
            if (!el) return;
            el.style.display = 'block';
            el.style.background = isError ? 'rgba(220,38,38,0.12)' : 'rgba(16,185,129,0.12)';
            el.style.color = isError ? '#ef4444' : '#10b981';
            el.textContent = msg;
        }

        function flyerSendOtp(email) {
            fetch('/checkout/credit/send-otp', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ email: email, csrf_token: '<?= csrf_token() ?>' }) })
            .then(r => r.json())
            .then(data => { flyerShowOtpMsg(data.message, !data.success); })
            .catch(() => { flyerShowOtpMsg('Failed to send code.', true); });
        }

        function flyerVerifyOtp() {
            const code = document.getElementById('flyer-otp-input').value.trim();
            if (code.length !== 6) { flyerShowOtpMsg('Please enter a 6-digit code.', true); return; }
            const btn = document.getElementById('flyer-otp-verify');
            btn.disabled = true; btn.textContent = 'Verifying...';
            fetch('/checkout/credit/verify-otp', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ otp: code, csrf_token: '<?= csrf_token() ?>' }) })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    flyerShowOtpMsg('✓ ' + data.message, false);
                    setTimeout(() => { flyerOtpModal.style.display = 'none'; flyerFetchCredits(getFlyerCreditEmail()); }, 800);
                } else {
                    flyerShowOtpMsg(data.message, true);
                    btn.disabled = false; btn.textContent = 'Verify & Apply Credits';
                }
            })
            .catch(() => { flyerShowOtpMsg('Verification failed.', true); btn.disabled = false; btn.textContent = 'Verify & Apply Credits'; });
        }

        function flyerFetchCredits(email) {
            creditBtn.disabled = true;
            creditBtn.textContent = 'Checking credits...';
            fetch('/checkout/validate-credit', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ email: email, current_total: '<?= $totalAmount ?>', csrf_token: '<?= csrf_token() ?>' })
            })
            .then(r => r.json())
            .then(data => {
                if (data.requires_otp) {
                    createFlyerOtpModal();
                    flyerOtpModal.style.display = 'block';
                    flyerSendOtp(email);
                    if (creditMsg) { creditMsg.style.display = 'block'; creditMsg.style.color = '#6366f1'; creditMsg.textContent = 'Email verification required — check your inbox.'; }
                    return;
                }
                if (creditMsg) creditMsg.style.display = 'block';
                if (data.success) {
                    if (creditMsg) { creditMsg.style.color = '#10b981'; creditMsg.textContent = '✓ ' + data.message; }
                    if (rowCredit && valCredit) { rowCredit.style.display = 'flex'; valCredit.textContent = '-' + data.formatted_discount; }
                    if (useCreditInput) useCreditInput.value = '1';
                    appliedDiscount = data.is_free ? (baseTicketSubtotal + 999999) : parseFloat(data.applied_credit || 0);
                    recalcFlyerAll();
                    creditBtn.textContent = '✓ Credit Applied (' + data.formatted_discount + ')';
                } else {
                    if (creditMsg) { creditMsg.style.color = '#ef4444'; creditMsg.textContent = '✕ ' + (data.message || 'No credits found.'); }
                    if (rowCredit) rowCredit.style.display = 'none';
                    if (useCreditInput) useCreditInput.value = '0';
                    creditBtn.disabled = false;
                    creditBtn.textContent = 'Apply Available Credits';
                }
            })
            .catch(() => {
                creditBtn.disabled = false; creditBtn.textContent = 'Apply Available Credits';
                if (creditMsg) { creditMsg.style.display = 'block'; creditMsg.style.color = '#ef4444'; creditMsg.textContent = 'Failed to check event credits.'; }
            });
        }

        if (creditBtn) {
            creditBtn.addEventListener('click', function() {
                const email = getFlyerCreditEmail();
                if (!email) {
                    if (creditMsg) { creditMsg.style.display = 'block'; creditMsg.style.color = '#ef4444'; creditMsg.textContent = 'Please enter your email above first.'; }
                    const emailInput = document.querySelector('input[name="email"]');
                    if (emailInput) emailInput.focus();
                    return;
                }
                flyerFetchCredits(email);
            });
        }

        if (form && payBtn) {
            form.addEventListener('submit', function() {
                payBtn.disabled = true;
                if (payBtnText) payBtnText.textContent = 'Processing Secure Checkout...';
                if (payBtnIcon) payBtnIcon.textContent = '⏳';
            });
        }
    });

    window.openFlyerAddonImageModal = function(src, title) {
        let modal = document.getElementById('flyer-addon-lightbox');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'flyer-addon-lightbox';
            modal.style.cssText = 'position:fixed; inset:0; z-index:99999; background:rgba(0,0,0,0.85); display:flex; align-items:center; justify-content:center; padding:1.5rem; cursor:pointer;';
            modal.innerHTML = `
                <div style="position:relative; max-width:500px; width:100%; background:var(--co-surface); color:var(--co-text); border:1px solid var(--co-line); border-radius:10px; overflow:hidden; cursor:default;" onclick="event.stopPropagation()">
                    <div style="display:flex; align-items:center; justify-content:space-between; padding:0.85rem 1.25rem; border-bottom:1px solid var(--co-line);">
                        <strong id="flyer-lightbox-title" style="font-size:0.95rem;"></strong>
                        <button type="button" onclick="closeFlyerAddonImageModal()" style="background:none; border:none; font-size:1.3rem; cursor:pointer; color:var(--co-muted); padding:2px 6px;">✕</button>
                    </div>
                    <div style="padding:1rem; text-align:center;">
                        <img id="flyer-lightbox-img" src="" alt="Preview" style="max-width:100%; max-height:420px; border-radius:6px; object-fit:contain;" />
                    </div>
                </div>
            `;
            modal.onclick = closeFlyerAddonImageModal;
            document.body.appendChild(modal);
        }
        document.getElementById('flyer-lightbox-title').textContent = title || 'Merchandise Preview';
        document.getElementById('flyer-lightbox-img').src = src;
        modal.style.display = 'flex';
    };

    window.closeFlyerAddonImageModal = function() {
        const modal = document.getElementById('flyer-addon-lightbox');
        if (modal) modal.style.display = 'none';
    };
    </script>
    <?php echo $this->include('partials/holiday-fx', []); ?>
</body>
</html>
