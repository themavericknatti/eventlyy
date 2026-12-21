<?php
/**
 * Dedicated Event Flyer & Ticket Sales Page
 *
 * Editorial Broadsheet & Ticket Stub layout (Desktop, Tablet, Mobile)
 * with Light & Dark mode support and proper multi-variant site logo rendering.
 *
 * @package Eventlyy
 * @subpackage Views/Flyer
 */

$siteLogo = site_setting('site_logo');
$siteTitle = site_setting('site_title', 'Eventlyy');

$eventImg = !empty($event->image) ? $event->image : 'https://images.unsplash.com/photo-1506157786151-b8491531f063?w=1600&q=85&auto=format&fit=crop';
$eventDate = strtotime($event->date ?? '');
$now = time();
$liveWindowEnd = $eventDate ? $eventDate + (event_completion_hours() * 3600) : 0;
$isLiveNow = !$isCompleted && ($eventDate && $now >= $eventDate && $now <= $liveWindowEnd);
$isToday = !$isCompleted && ($eventDate && date('Y-m-d', $now) === date('Y-m-d', $eventDate));

$salesCloseTimestamp = $eventDate ?: 0;
$hoursUntilClose = $salesCloseTimestamp ? ($salesCloseTimestamp - $now) / 3600 : 0;
$showCountdown = !$isCompleted && !$isLiveNow && $salesCloseTimestamp && $hoursUntilClose > 0 && $hoursUntilClose <= 24;

$rawDesc = $event->description ?? '';
$shortDesc = (mb_strlen($rawDesc) > 260) ? mb_strimwidth($rawDesc, 0, 260, '…') : $rawDesc;

$currencySymbol = get_currency_symbol();
$flyerUrl = event_flyer_url($event);
$eventUrl = event_url($event);
$eventSlug = !empty($event->custom_url) ? $event->custom_url : ($event->slug ?? $event->id);
$checkoutUrl = url('f/' . $eventSlug . '/checkout');

$absEventImg = str_starts_with($eventImg, 'http') ? $eventImg : url($eventImg);
$absSiteLogo = !empty($siteLogo) ? (str_starts_with($siteLogo, 'http') ? $siteLogo : url($siteLogo)) : '';
$waShareText = urlencode($event->name . " — " . (!empty($event->date) ? date('M j, Y · g:i A', strtotime($event->date)) : 'TBA') . " · " . ($event->location ?? 'TBA') . "\nGet tickets:");
$tweetText = urlencode("Check out " . ($event->name ?? 'this event') . " on " . $siteTitle);
$encodedFlyerUrl = urlencode($flyerUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title><?= e($event->name) ?> — Flyer &amp; Tickets | <?= e($siteTitle) ?></title>

    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($event->name) ?> — Event Flyer">
    <meta property="og:description" content="<?= e($shortDesc) ?>">
    <meta property="og:image" content="<?= e($absEventImg) ?>">
    <meta property="og:image:secure_url" content="<?= e($absEventImg) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= e($event->name) ?> event poster">
    <meta property="og:url" content="<?= e($flyerUrl) ?>">
    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <?php if (!empty($absSiteLogo)): ?>
    <meta property="og:logo" content="<?= e($absSiteLogo) ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($event->name) ?>">
    <meta name="twitter:description" content="<?= e($shortDesc) ?>">
    <meta name="twitter:image" content="<?= e($absEventImg) ?>">
    <meta name="twitter:image:alt" content="<?= e($event->name) ?> event poster">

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

    <?php $flyerVer = asset_version('assets/css/flyer.css'); ?>
    <link rel="stylesheet" href="{{ route('assets/css/flyer.css') }}?v=<?= $flyerVer ?>">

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
    <style id="flyer-theme-overrides">
    :root {
        --flyer-brand: <?= $thPrimaryHex ?>;
        --flyer-brand-rgb: <?= $thPrimaryRgb ?>;
        --flyer-accent: <?= $thSecondaryHex ?>;
        --flyer-accent-rgb: <?= $thSecondaryRgb ?>;
    }
    </style>
</head>
<body>

    <!-- Minimal Editorial Header -->
    <header class="flyer-nav-bar">
        <div class="flyer-nav-inner">
            <div class="flyer-nav-left">
                <a href="<?= url('/') ?>" class="flyer-brand-link" title="<?= e($siteTitle) ?> Home" aria-label="<?= e($siteTitle) ?> Home">
                    <?= site_logo_render('flyer') ?>
                </a>
                <span class="flyer-nav-tag">Flyer</span>
            </div>

            <div class="flyer-nav-right">
                <a href="<?= e($eventUrl) ?>" class="flyer-nav-link" title="View full event page">
                    ← <span class="flyer-back-full">Event Page</span><span class="flyer-back-short">Details</span>
                </a>
                <a href="#tickets-section" class="flyer-nav-cta">Get Tickets</a>
                <button type="button" id="flyer-theme-toggle" class="flyer-theme-btn" aria-label="Toggle theme" title="Toggle theme">🌓</button>
            </div>
        </div>
    </header>

    <!-- Broadsheet Split Canvas -->
    <main class="flyer-main">
        <div class="flyer-grid">

            <!-- Left Column: Framed Print Poster & Share Strip -->
            <div class="flyer-poster-col">
                <div class="flyer-poster-frame" id="flyer-poster-trigger" title="Click to inspect full poster">
                    <img src="<?= e($eventImg) ?>" alt="<?= e($event->name) ?> Poster" class="flyer-poster-img" loading="eager">
                    <div class="flyer-poster-tools">
                        <span>OFFICIAL POSTER</span>
                        <div class="flyer-tool-actions">
                            <button type="button" class="flyer-tool-link" id="btn-zoom-poster">Zoom</button>
                            <a href="<?= e($eventImg) ?>" download="<?= e($event->name) ?>_Flyer" target="_blank" rel="noopener" class="flyer-tool-link" onclick="event.stopPropagation()">Save</a>
                        </div>
                    </div>
                </div>

                <div class="flyer-share-strip">
                    <span class="flyer-share-label">Share</span>
                    <div class="flyer-share-links">
                        <button type="button" class="flyer-share-link" id="btn-copy-link" data-url="<?= e($flyerUrl) ?>">
                            <span id="copy-btn-label">Copy Link</span>
                        </button>
                        <a href="https://api.whatsapp.com/send?text=<?= $waShareText ?>%20<?= $encodedFlyerUrl ?>" target="_blank" rel="noopener" class="flyer-share-link">WhatsApp</a>
                        <a href="https://twitter.com/intent/tweet?text=<?= $tweetText ?>&url=<?= $encodedFlyerUrl ?>" target="_blank" rel="noopener" class="flyer-share-link">X</a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $encodedFlyerUrl ?>" target="_blank" rel="noopener" class="flyer-share-link">Facebook</a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $encodedFlyerUrl ?>" target="_blank" rel="noopener" class="flyer-share-link">LinkedIn</a>
                    </div>
                </div>
            </div>

            <!-- Right Column: Editorial Hierarchy & Ticket Stub Desk -->
            <div class="flyer-content-col">

                <div class="flyer-overline">
                    <?php if ($isCompleted): ?>
                        <span class="flyer-overline-muted">Concluded</span>
                    <?php elseif ($isLiveNow): ?>
                        <span><span class="flyer-live-dot"></span>Live Gate Sales</span>
                    <?php elseif ($isToday): ?>
                        <span>Happening Today</span>
                    <?php else: ?>
                        <span>Upcoming Event</span>
                    <?php endif; ?>

                    <?php if (!empty($event->category)): ?>
                        <span class="flyer-overline-muted">&middot; <?= e($event->category) ?></span>
                    <?php endif; ?>

                    <?php if (!empty($event->is_recurring)): ?>
                        <span class="flyer-overline-muted">&middot; Series</span>
                    <?php endif; ?>

                    <?php if (!empty($event->allow_partial_payment)): ?>
                        <span>&middot; Layaway Available</span>
                    <?php endif; ?>
                </div>

                <h1 class="flyer-title"><?= e($event->name) ?></h1>

                <!-- Hairline-Divided Facts Strip -->
                <div class="flyer-facts-strip">
                    <div class="flyer-fact">
                        <span class="flyer-fact-label">Date &amp; Time</span>
                        <span class="flyer-fact-val"><?= $eventDate ? date('D, M d · g:i A', $eventDate) : 'Date TBA' ?></span>
                    </div>
                    <div class="flyer-fact">
                        <span class="flyer-fact-label">Venue</span>
                        <span class="flyer-fact-val"><?= e($event->location ?? 'Venue TBA') ?></span>
                    </div>
                    <?php if (!empty($event->organizer_name)): ?>
                        <div class="flyer-fact">
                            <span class="flyer-fact-label">Presented By</span>
                            <span class="flyer-fact-val"><?= e($event->organizer_name) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($showCountdown): ?>
                    <div class="flyer-countdown-bar" id="flyer-countdown-card" data-close-timestamp="<?= $salesCloseTimestamp ?>">
                        <span class="flyer-countdown-text">Online sales close in</span>
                        <span class="flyer-countdown-timer">
                            <span id="fcd-hours">--</span>h : <span id="fcd-mins">--</span>m : <span id="fcd-secs">--</span>s
                        </span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($event->description)): ?>
                    <div class="flyer-about">
                        <p class="flyer-about-text"><?= nl2br(e($shortDesc)) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!$isCompleted): ?>
                    <a href="<?= route('event/' . $eventSlug . '/activities') ?>" class="flyer-activity-strip">
                        <span>Open Live Activity Hub (Polls, Trivia &amp; Requests)</span>
                        <span>→</span>
                    </a>
                <?php endif; ?>

                <!-- Ticket Selection Form -->
                <form method="GET" action="<?= e($checkoutUrl) ?>" id="flyer-tickets-form">
                    <input type="hidden" name="occ_id" value="<?= (int)($event->id ?? 0) ?>">
                    <?php if (!empty($event->recurrence_sequence)): ?>
                        <input type="hidden" name="occ" value="<?= (int)$event->recurrence_sequence ?>">
                    <?php endif; ?>
                    <?php if (!empty($refCode)): ?>
                        <input type="hidden" name="ref" value="<?= e($refCode) ?>">
                    <?php endif; ?>

                    <section class="flyer-tickets-desk" id="tickets-section">
                        <div class="flyer-tickets-head">
                            <h2>Tickets</h2>
                            <span class="flyer-tickets-note">Instant QR Delivery</span>
                        </div>

                        <?php if ($isCompleted): ?>
                            <div class="flyer-empty-state">
                                <strong>Ticket Sales Closed</strong>
                                <p>This event has concluded.</p>
                            </div>
                        <?php elseif (empty($ticketTypes)): ?>
                            <div class="flyer-empty-state">
                                <strong>No Tiers Available</strong>
                                <p>No ticket tiers are currently listed for this event.</p>
                            </div>
                        <?php else: ?>
                            <div class="flyer-tiers-list">
                                <?php foreach ($ticketTypes as $tt):
                                    $ttPrice = (float)($tt['price'] ?? 0);
                                    $ttCap = (int)($tt['capacity'] ?? 0);
                                    $ttSold = (int)($tt['sold'] ?? 0);
                                    $admits = max(1, (int)($tt['admits'] ?? 1));
                                    $remaining = \App\Services\TicketInventoryService::remaining($ttCap, $ttSold);
                                    $maxPurchaseQty = $ttCap > 0
                                        ? \App\Services\TicketInventoryService::maxPackages($remaining, $admits)
                                        : 20;
                                    $isSoldOut = ($ttCap > 0 && $remaining <= 0);
                                ?>
                                    <div class="flyer-tier-row<?= $isSoldOut ? ' flyer-tier-row--soldout' : '' ?>"
                                         data-tier-id="<?= $tt['id'] ?>"
                                         data-price="<?= $ttPrice ?>"
                                         data-label="<?= e($tt['name']) ?>">
                                        <div class="flyer-tier-info">
                                            <div class="flyer-tier-name-row">
                                                <span class="flyer-tier-name"><?= e($tt['name']) ?></span>
                                                <?php if ($isSoldOut): ?>
                                                    <span class="flyer-tier-tag flyer-tier-tag--soldout">Sold Out</span>
                                                <?php elseif ($ttCap > 0 && $remaining <= 15): ?>
                                                    <span class="flyer-tier-tag flyer-tier-tag--low"><?= $remaining ?> left</span>
                                                <?php endif; ?>
                                                <?php if ($admits > 1): ?>
                                                    <span class="flyer-tier-tag">&middot; Admits <?= $admits ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($tt['max_per_person'])): ?>
                                                    <span class="flyer-tier-tag">&middot; Max <?= (int)$tt['max_per_person'] ?>/person</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($tt['description'])): ?>
                                                <p class="flyer-tier-desc"><?= e($tt['description']) ?></p>
                                            <?php endif; ?>
                                            <?php if ($ttCap > 0): ?>
                                                <p class="flyer-tier-stock"><?= number_format($ttSold) ?> sold &middot; <strong><?= number_format($remaining) ?></strong> left</p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="flyer-stepper">
                                            <button type="button" class="flyer-stepper-btn" data-action="dec" <?= $isSoldOut ? 'disabled' : '' ?> aria-label="Decrease quantity">−</button>
                                            <span class="flyer-stepper-val" aria-live="polite">0</span>
                                            <input type="hidden" name="qty[<?= $tt['id'] ?>]" value="0" class="flyer-qty-input" data-max="<?= $isSoldOut ? 0 : $maxPurchaseQty ?>" data-max-per-person="<?= !empty($tt['max_per_person']) ? (int)$tt['max_per_person'] : '' ?>">
                                            <button type="button" class="flyer-stepper-btn" data-action="inc" <?= $isSoldOut ? 'disabled' : '' ?> aria-label="Increase quantity">+</button>
                                        </div>

                                        <div class="flyer-tier-price<?= $ttPrice <= 0 ? ' flyer-tier-price--free' : '' ?>">
                                            <?= $ttPrice > 0 ? format_price($ttPrice) : 'Free' ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Perforated Stub Receipt -->
                            <div class="flyer-receipt">
                                <div class="flyer-summary-lines" id="flyer-summary-lines">
                                    <p class="flyer-summary-empty">Select tickets above to continue.</p>
                                </div>
                                <div class="flyer-summary-total">
                                    <span>Total</span>
                                    <strong id="flyer-total-val"><?= format_price(0) ?></strong>
                                </div>
                                <button type="submit" id="btn-proceed-order" class="flyer-checkout-cta" disabled>
                                    <span id="cta-btn-text">Select Tickets to Continue</span>
                                </button>
                            </div>
                        <?php endif; ?>

                        <div class="flyer-calendar-row">
                            <span>Add to Calendar:</span>
                            <a href="<?= event_google_calendar_url($event) ?>" target="_blank" rel="noopener">Google</a>
                            <a href="<?= event_ics_url($event) ?>" download>Apple / iCal</a>
                            <a href="<?= event_outlook_calendar_url($event) ?>" target="_blank" rel="noopener">Outlook</a>
                        </div>
                    </section>
                </form>

            </div>
        </div>
    </main>

    <!-- Sticky Mobile Checkout Bar -->
    <div class="flyer-mobile-bar" id="flyer-mobile-bar">
        <div>
            <span class="flyer-mobile-bar-count" id="fmb-count">0 Tickets</span>
            <span class="flyer-mobile-bar-total" id="fmb-total"><?= format_price(0) ?></span>
        </div>
        <button type="button" class="flyer-mobile-bar-btn" id="fmb-btn">Checkout →</button>
    </div>

    <!-- Fullscreen Poster Lightbox -->
    <div id="flyer-lightbox-modal" class="flyer-lightbox-modal" role="dialog" aria-modal="true" aria-label="Flyer Poster Lightbox">
        <button type="button" class="flyer-lightbox-close" id="flyer-lightbox-close" aria-label="Close poster viewer">&times;</button>
        <img class="flyer-lightbox-img" id="flyer-lightbox-img" src="<?= e($eventImg) ?>" alt="<?= e($event->name) ?> Full Poster">
        <a href="<?= e($eventImg) ?>" download="<?= e($event->name) ?>_Flyer" target="_blank" rel="noopener" class="flyer-tool-link" style="color:#fff;">Download Full Flyer</a>
    </div>

    <div id="flyer-toast-box" class="flyer-toast-box" aria-live="polite"></div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var themeBtn = document.getElementById('flyer-theme-toggle');
        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('theme', next); } catch (e) {}
            });
        }

        var tierRows = document.querySelectorAll('.flyer-tier-row');
        var summaryLines = document.getElementById('flyer-summary-lines');
        var totalVal = document.getElementById('flyer-total-val');
        var submitBtn = document.getElementById('btn-proceed-order');
        var ctaBtnText = document.getElementById('cta-btn-text');
        var mobileBar = document.getElementById('flyer-mobile-bar');
        var fmbCount = document.getElementById('fmb-count');
        var fmbTotal = document.getElementById('fmb-total');
        var fmbBtn = document.getElementById('fmb-btn');
        var flyerForm = document.getElementById('flyer-tickets-form');
        var currencySymbol = '<?= e($currencySymbol) ?>';

        function formatPrice(val) {
            return currencySymbol + Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function escapeHtml(str) {
            return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function refreshOrder() {
            var total = 0;
            var totalCount = 0;
            var linesHtml = '';

            tierRows.forEach(function (row) {
                var price = parseFloat(row.getAttribute('data-price')) || 0;
                var label = row.getAttribute('data-label') || 'Ticket';
                var input = row.querySelector('.flyer-qty-input');
                var qty = parseInt(input ? input.value : 0, 10) || 0;

                row.classList.toggle('is-selected', qty > 0);

                if (qty > 0) {
                    var subtotal = price * qty;
                    total += subtotal;
                    totalCount += qty;
                    linesHtml += '<div class="flyer-summary-row"><span>' + qty + 'x ' + escapeHtml(label) + '</span><strong>' + (subtotal > 0 ? formatPrice(subtotal) : 'Free') + '</strong></div>';
                }
            });

            if (totalCount === 0) {
                if (summaryLines) summaryLines.innerHTML = '<p class="flyer-summary-empty">Select tickets above to continue.</p>';
                if (totalVal) totalVal.textContent = formatPrice(0);
                if (submitBtn) {
                    submitBtn.disabled = true;
                    if (ctaBtnText) ctaBtnText.textContent = 'Select Tickets to Continue';
                }
                if (mobileBar) mobileBar.classList.remove('active');
            } else {
                var formattedTotal = total > 0 ? formatPrice(total) : 'Free';
                if (summaryLines) summaryLines.innerHTML = linesHtml;
                if (totalVal) totalVal.textContent = formattedTotal;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    if (ctaBtnText) ctaBtnText.textContent = total > 0 ? ('Checkout (' + totalCount + ') • ' + formattedTotal) : ('Claim Free Passes (' + totalCount + ')');
                }
                if (mobileBar) {
                    if (fmbCount) fmbCount.textContent = totalCount + ' Ticket' + (totalCount > 1 ? 's' : '');
                    if (fmbTotal) fmbTotal.textContent = formattedTotal;
                    mobileBar.classList.add('active');
                }
            }
        }

        tierRows.forEach(function (row) {
            var decBtn = row.querySelector('[data-action="dec"]');
            var incBtn = row.querySelector('[data-action="inc"]');
            var numSpan = row.querySelector('.flyer-stepper-val');
            var input = row.querySelector('.flyer-qty-input');
            var max = parseInt(input ? input.getAttribute('data-max') : 20, 10) || 20;
            var maxPP = input ? input.getAttribute('data-max-per-person') : '';
            var maxPerPerson = maxPP ? parseInt(maxPP, 10) : null;
            var effectiveMax = (maxPerPerson && maxPerPerson > 0) ? Math.min(max, maxPerPerson) : max;

            if (decBtn && incBtn && numSpan && input) {
                decBtn.addEventListener('click', function () {
                    var cur = parseInt(input.value, 10) || 0;
                    if (cur > 0) {
                        cur--;
                        input.value = cur;
                        numSpan.textContent = cur;
                        refreshOrder();
                    }
                });
                incBtn.addEventListener('click', function () {
                    var cur = parseInt(input.value, 10) || 0;
                    if (cur < effectiveMax) {
                        cur++;
                        input.value = cur;
                        numSpan.textContent = cur;
                        refreshOrder();
                    } else if (maxPerPerson && maxPerPerson > 0 && cur >= maxPerPerson) {
                        toast('Limit: Max ' + maxPerPerson + ' ticket(s) per person.');
                    }
                });
            }
        });

        if (fmbBtn && flyerForm) {
            fmbBtn.addEventListener('click', function () { flyerForm.submit(); });
        }

        var posterTrigger = document.getElementById('flyer-poster-trigger');
        var zoomBtn = document.getElementById('btn-zoom-poster');
        var lightboxModal = document.getElementById('flyer-lightbox-modal');
        var lightboxClose = document.getElementById('flyer-lightbox-close');

        function openLightbox() {
            if (!lightboxModal) return;
            lightboxModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        function closeLightbox() {
            if (!lightboxModal) return;
            lightboxModal.style.display = 'none';
            document.body.style.overflow = '';
        }

        if (posterTrigger) posterTrigger.addEventListener('click', openLightbox);
        if (zoomBtn) zoomBtn.addEventListener('click', function (e) { e.stopPropagation(); openLightbox(); });
        if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
        if (lightboxModal) {
            lightboxModal.addEventListener('click', function (e) {
                if (e.target === lightboxModal) closeLightbox();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && lightboxModal && lightboxModal.style.display === 'flex') closeLightbox();
        });

        var countdownCard = document.getElementById('flyer-countdown-card');
        if (countdownCard) {
            var closeTs = parseInt(countdownCard.getAttribute('data-close-timestamp'), 10) * 1000;
            var hoursEl = document.getElementById('fcd-hours');
            var minsEl = document.getElementById('fcd-mins');
            var secsEl = document.getElementById('fcd-secs');

            function updateCountdown() {
                var diff = closeTs - Date.now();
                if (diff <= 0) {
                    if (hoursEl) hoursEl.textContent = '00';
                    if (minsEl) minsEl.textContent = '00';
                    if (secsEl) secsEl.textContent = '00';
                    return;
                }
                var totalSecs = Math.floor(diff / 1000);
                if (hoursEl) hoursEl.textContent = String(Math.floor(totalSecs / 3600)).padStart(2, '0');
                if (minsEl) minsEl.textContent = String(Math.floor((totalSecs % 3600) / 60)).padStart(2, '0');
                if (secsEl) secsEl.textContent = String(totalSecs % 60).padStart(2, '0');
            }
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }

        function toast(msg) {
            var box = document.getElementById('flyer-toast-box');
            if (!box) return;
            var el = document.createElement('div');
            el.className = 'flyer-toast';
            el.textContent = msg;
            box.appendChild(el);
            setTimeout(function () {
                el.style.opacity = '0';
                el.style.transition = 'opacity 0.25s ease';
                setTimeout(function () { el.remove(); }, 250);
            }, 2600);
        }

        var copyBtn = document.getElementById('btn-copy-link');
        var copyLabel = document.getElementById('copy-btn-label');
        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                var url = copyBtn.getAttribute('data-url') || window.location.href;
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(url).then(function () {
                        toast('Flyer link copied!');
                        if (copyLabel) {
                            copyLabel.textContent = 'Copied!';
                            setTimeout(function () { copyLabel.textContent = 'Copy Link'; }, 2000);
                        }
                    });
                } else {
                    var temp = document.createElement('textarea');
                    temp.value = url;
                    temp.style.position = 'fixed';
                    temp.style.top = '-9999px';
                    document.body.appendChild(temp);
                    temp.select();
                    try {
                        document.execCommand('copy');
                        toast('Flyer link copied!');
                        if (copyLabel) {
                            copyLabel.textContent = 'Copied!';
                            setTimeout(function () { copyLabel.textContent = 'Copy Link'; }, 2000);
                        }
                    } catch (err) {}
                    document.body.removeChild(temp);
                }
            });
        }

        refreshOrder();
    });
    </script>
    <?php echo $this->include('partials/holiday-fx', []); ?>
</body>
</html>
