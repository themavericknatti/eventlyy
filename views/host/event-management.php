<?php

/**
 * Host Event Management View
 *
 * Comprehensive event analytics, attendee management, staff deployment, and unified control center.
 *
 * @package Evently
 * @subpackage Views/Host
 * @author Celio Natti
 * @version 2.0.0
 */

$siteName = site_setting('site_title', 'Eventlyy');

if (!isset($event)) {
    $event = (object) [
        'id' => null,
        'name' => '',
        'date' => '',
        'location' => '',
        'image' => '',
        'status' => '',
        'slug' => '',
        'custom_url' => '',
    ];
} elseif (is_array($event)) {
    $event = (object) $event;
}

$eventDate = strtotime($event->date ?? '');
$now = time();
$liveWindowEnd = $eventDate ? $eventDate + (event_completion_hours() * 3600) : 0;
$isCompleted = ($eventDate && $now > $liveWindowEnd) || in_array($event->status ?? '', ['completed', 'past']);
$isLiveNow = !$isCompleted && ($eventDate && $now >= $eventDate && $now <= $liveWindowEnd);
$isUpcoming = !$isCompleted && !$isLiveNow;
$eventImg = !empty($event->image) ? $event->image : 'https://images.unsplash.com/photo-1506157786151-b8491531f063?w=800&q=80&auto=format&fit=crop';

// Public Event URL & Dedicated Flyer URL
$publicUrl = url('event/' . (!empty($event->custom_url) ? $event->custom_url : ($event->slug ?? $event->id)));
$flyerUrl = event_flyer_url($event);
$isFlyerEnabled = !empty($event->flyer_page_enabled);

// Headless API & Custom Domain Embed URLs
$eventIdentifier = !empty($event->custom_url) ? $event->custom_url : ($event->slug ?? $event->id);
$apiEventUrl = url('api/v1/events/' . $eventIdentifier);
$apiCheckoutUrl = url('api/v1/events/' . $eventIdentifier . '/checkout');
$embedUrl = url('embed/' . $eventIdentifier);
$webCheckoutUrl = url('checkout/' . $eventIdentifier);

// Event statistics
$totalRevenue = $totalRevenue ?? 0;
$ticketsSold = $ticketsSold ?? 0;
$onlineTicketsSold = $onlineTicketsSold ?? 0;
$ticketsIssued = $ticketsIssued ?? 0;
$ticketsLayaway = $ticketsLayaway ?? 0;
$ticketsRemaining = $ticketsRemaining ?? max(0, ($totalCapacity ?? 0) - $ticketsSold);
$totalCapacity = $totalCapacity ?? 0;
$occupancyPercentage = $occupancyPercentage ?? 0;
$avgPrice = $avgPrice ?? 0;
$eventAddons = $eventAddons ?? [];
$totalAddonsSold = $totalAddonsSold ?? 0;
$totalAddonsRevenue = $totalAddonsRevenue ?? 0.0;
$purchasedAddons = $purchasedAddons ?? [];
$collectedAddonsCount = $collectedAddonsCount ?? 0;
$pendingAddonsCount = $pendingAddonsCount ?? 0;
$canDelete = ($ticketsSold == 0) && !$isCompleted && (($event->status ?? '') !== 'completed');
$domainRequest = $domainRequest ?? null;
$domainFee = (float)get_setting('custom_domain_fee', 10000.00);
$isDomainActive = $domainRequest && ($domainRequest['status'] ?? '') === 'approved_active';
$isDomainPending = $domainRequest && ($domainRequest['status'] ?? '') === 'pending';
$isDomainRejected = $domainRequest && ($domainRequest['status'] ?? '') === 'rejected';
$isDomainFeatureEnabled = (site_setting('custom_domain_enabled', '0') === '1');
?>

@extends('layouts/host')

@section('title')
Manage <?= e($event->name) ?> - <?= e($siteName) ?> Host
@endsection

@section('content')
<div class="event-mgmt-wrapper" style="margin-bottom: 2.5rem;">

    <!-- ════════════════════════════════════════════════════════════════
         1. TOP CONTEXT BAR & BREADCRUMB
         ════════════════════════════════════════════════════════════════ -->
    <div class="mgmt-topbar">
        <div style="display:flex; align-items:center; gap:0.85rem; flex-wrap:wrap;">
            <?php if (!empty($isAdmin)): ?>
                <a href="{{ route('admin/events/' . $event->id) }}" class="back-link" style="display:inline-flex; align-items:center; gap:0.4rem; font-weight:800; text-decoration:none; color:#6366f1; font-size:0.88rem;">
                    ← Admin Event View
                </a>
                <span style="opacity:0.35;">|</span>
                <a href="{{ route('admin/events') }}" class="back-link" style="display:inline-flex; align-items:center; gap:0.35rem; font-weight:700; text-decoration:none; color:rgb(var(--muted)); font-size:0.85rem;">
                    All Admin Events
                </a>
                <span style="opacity:0.35;">|</span>
            <?php endif; ?>
            <a href="{{ route('host/dashboard') }}" class="back-link" style="display:inline-flex; align-items:center; gap:0.4rem; font-weight:700; text-decoration:none; color:rgb(var(--brand)); font-size:0.88rem;">
                ← Host Dashboard
            </a>
        </div>
        <div class="mgmt-topbar-actions">
            <a href="{{ route('host/event/accounting/' . $event->id) }}" class="admin-action-btn" style="background:rgba(11,115,102,0.12); color:#0B7366; border-color:rgba(11,115,102,0.3); font-weight:700;" title="View official financial accounting & settlement report">
                <span>📊</span> Accounting Report
            </a>
            <a href="<?= e($publicUrl) ?>" target="_blank" class="admin-action-btn" title="Open public event listing in new tab">
                <span>👁️</span> Public Page
            </a>
            <button type="button" class="admin-action-btn" id="copy-event-link-btn" data-url="<?= e($publicUrl) ?>" title="Copy main event link">
                <span>🔗</span> Copy Link
            </button>
            <?php if ($isFlyerEnabled): ?>
                <a href="<?= e($flyerUrl) ?>" target="_blank" class="admin-action-btn" style="background:rgba(99,102,241,0.12); color:#6366f1; border-color:rgba(99,102,241,0.3);" title="Open dedicated flyer ticket page">
                    <span>🎨</span> Flyer Page
                </a>
                <button type="button" class="admin-action-btn" id="copy-flyer-link-btn" data-url="<?= e($flyerUrl) ?>" title="Copy dedicated short flyer link">
                    <span>📋</span> Copy Flyer Link
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Admin Impersonation Notice (if Admin is managing another host's event) -->
    <?php if (!empty($isAdmin) && !empty($organizerName)): ?>
        <div class="mgmt-admin-notice" style="display:flex; align-items:center; gap:0.6rem; background:rgba(99,102,241,0.08); border:1px solid rgba(99,102,241,0.22); border-radius:14px; padding:0.65rem 1.1rem; margin-bottom:1.25rem;">
            <span style="font-size:1.15rem;">🛡️</span>
            <div style="font-size:0.85rem; line-height:1.45;">
                <strong style="color:#6366f1;">Super Admin Mode:</strong>
                <span> Managing event owned by <strong><?= e($organizerName) ?></strong> (<?= e($organizerEmail) ?>)</span>
            </div>
        </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════════════════════════════════
         2. HERO EVENT IDENTITY & ACTION HUB
         ════════════════════════════════════════════════════════════════ -->
    <section class="form-card mgmt-hero-card">
        <div class="mgmt-hero-grid">
            <!-- Event Image Preview -->
            <div class="mgmt-hero-media">
                <img src="<?= e($eventImg) ?>" alt="<?= e($event->name) ?>" class="mgmt-hero-thumb" />
                <?php if ($isLiveNow): ?>
                    <span class="mgmt-live-chip">LIVE NOW</span>
                <?php endif; ?>
            </div>

            <!-- Event Details -->
            <div class="mgmt-hero-details">
                <div class="mgmt-badges-row">
                    <?php if ($isCompleted): ?>
                        <span class="mgmt-status-pill mgmt-pill--completed">🏁 Concluded &amp; Settled</span>
                    <?php elseif ($isLiveNow): ?>
                        <span class="mgmt-status-pill mgmt-pill--live">
                            <span class="pulse-dot"></span> 🔴 Live Happening Now
                        </span>
                    <?php else: ?>
                        <span class="mgmt-status-pill mgmt-pill--upcoming">📅 Upcoming Event</span>
                    <?php endif; ?>

                    <?php if (!empty($event->category)): ?>
                        <span class="mgmt-category-pill"><?= e($event->category) ?></span>
                    <?php endif; ?>

                    <!-- Countdown or Time capsule -->
                    <?php if ($isUpcoming && $eventDate): ?>
                        <?php 
                            $diffDays = ceil(($eventDate - $now) / 86400);
                            $countdownText = $diffDays <= 1 ? "Starts Today / Tomorrow" : "Starts in {$diffDays} days";
                        ?>
                        <span class="mgmt-countdown-pill">⏱️ <?= $countdownText ?></span>
                    <?php endif; ?>

                    <?php if (!empty($event->is_recurring)): ?>
                        <div style="display:inline-flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                            <span style="display:inline-flex; align-items:center; gap:0.35rem; padding:0.25rem 0.65rem; border-radius:20px; font-size:0.75rem; font-weight:700; background:rgba(99,102,241,0.15); color:#818cf8; border:1px solid rgba(99,102,241,0.3);">
                                🔄 Recurring Series (Occurrence #<?= e($event->recurrence_sequence ?? 1) ?> of <?= e($event->recurrence_count ?? 'multiple') ?> &bull; <?= ucfirst(e($event->recurrence_type ?? 'Series')) ?>)
                            </span>
                            <?php if (!empty($recurringOccurrences) && count($recurringOccurrences) > 1): ?>
                                <select class="event-select" style="padding:0.2rem 0.55rem; font-size:0.75rem; border-radius:6px; font-weight:600; background:rgba(99,102,241,0.08); color:#818cf8; border:1px solid rgba(99,102,241,0.25); cursor:pointer;" onchange="if(this.value && this.value != '<?= $event->id ?>') window.location.href = '<?= route('host/event/management/') ?>' + this.value;" title="Switch Occurrence to Manage">
                                    <?php foreach ($recurringOccurrences as $occ): ?>
                                        <option value="<?= $occ['id'] ?>" <?= $occ['id'] == $event->id ? 'selected' : '' ?>>
                                            Date: <?= date('M j, Y', strtotime($occ['date'])) ?> (#<?= e($occ['recurrence_sequence'] ?? '?') ?>) <?= $occ['id'] == $event->id ? '★ Current' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <h1 class="mgmt-event-title"><?= e($event->name) ?></h1>
                
                <div class="mgmt-meta-items">
                    <span>🗓️ <?= $eventDate ? date('l, M d, Y • g:i A', $eventDate) : 'Date TBA' ?></span>
                    <span>📍 <?= e($event->location ?? 'Venue TBA') ?></span>
                </div>

                <!-- Primary Management Action Buttons -->
                <div class="mgmt-action-buttons">
                    <?php if (!$isCompleted): ?>
                        <a href="{{ route('host/event/' . $event->id . '/tickets-setup') }}" class="admin-action-btn primary" style="text-decoration:none; background:rgb(var(--brand)); color:#fff; font-weight:700;">
                            <span>🎟️</span> Tickets &amp; Seating Studio
                        </a>
                        <a href="{{ route('host/event/edit/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none;">
                            <span>✏️</span> Edit Essentials
                        </a>
                    <?php else: ?>
                        <button class="admin-action-btn" disabled style="opacity:0.5; cursor:not-allowed;" title="Completed events cannot be edited">
                            <span>✏️</span> Edit (Locked)
                        </button>
                    <?php endif; ?>

                    <a href="{{ route('host/event/ticket-verification/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none; background:rgba(59,130,246,0.1); color:#2563eb; border-color:rgba(59,130,246,0.25);">
                        <span>🎟️</span> Ticket Scanner
                    </a>

                    <a href="{{ route('host/event/referrals/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none; background:rgba(16,185,129,0.1); color:#10b981; border-color:rgba(16,185,129,0.25);">
                        <span>🔗</span> Promoters &amp; Ref
                    </a>

                    <a href="{{ route('host/event/activities/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none; background:rgba(236,72,153,0.1); color:#ec4899; border-color:rgba(236,72,153,0.25);">
                        <span>🎉</span> Activities Studio
                    </a>

                    <a href="{{ route('host/event/accounting/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none; background:rgba(11,115,102,0.1); color:#0B7366; border-color:rgba(11,115,102,0.25); font-weight:700;" title="View official financial accounting & settlement report">
                        <span>📊</span> Accounting Report
                    </a>

                    <form method="POST" action="{{ route('host/event/duplicate/' . $event->id) }}" style="display:inline;" onsubmit="return confirm('Duplicate this event? A new draft copy will be created with all ticket tiers and guests.');">
                        <?= csrf_field() ?>
                        <button type="submit" class="admin-action-btn" style="background:rgba(147,51,234,0.1); color:#9333ea; border-color:rgba(147,51,234,0.25);" title="Clone this event as a new draft">
                            <span>📋</span> Duplicate
                        </button>
                    </form>

                    <?php if ($isCompleted): ?>
                        <form method="POST" action="{{ route('host/event/management/' . $event->id . '/send-feedback') }}" style="display:inline;" onsubmit="return confirm('Send review and rating request email to all verified attendees?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="admin-action-btn" style="background:rgba(245,158,11,0.12); color:#d97706; border-color:rgba(245,158,11,0.3);">
                                <span>⭐</span> Request Reviews
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="{{ route('host/event/management/' . $event->id . '/send-reminders') }}" style="display:inline;" onsubmit="return confirm('Broadcast an event reminder email to all registered attendees?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="admin-action-btn" style="background:rgba(99,102,241,0.1); color:#6366f1; border-color:rgba(99,102,241,0.25);">
                                <span>📧</span> Send Reminder
                            </button>
                        </form>

                        <button type="button" class="admin-action-btn" id="btn-open-event-day-alert" style="background:rgba(37,211,102,0.12); color:#16a34a; border-color:rgba(37,211,102,0.3); font-weight:700;" title="Broadcast an Event Day Alert via WhatsApp and Email">
                            <span>📢</span> Event Day Alert
                        </button>
                    <?php endif; ?>

                    <?php if ($eventDate && $now >= $eventDate && !$isCompleted): ?>
                        <form method="POST" action="{{ route('host/event/management/' . $event->id . '/complete') }}" style="display:inline;" onsubmit="return confirm('Mark this event as Completed? This will close sales and release funds.');">
                            <?= csrf_field() ?>
                            <button type="submit" class="admin-action-btn" style="background:rgba(16,185,129,0.15); color:#059669; border-color:rgba(16,185,129,0.3); font-weight:700;">
                                <span>✅</span> Mark Completed
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ════════════════════════════════════════════════════════════════
         3. FOUR CORE KPIS & FINANCIAL METRICS STRIP
         ════════════════════════════════════════════════════════════════ -->
    <section class="mgmt-kpi-grid" style="margin-bottom:1.75rem;">
        <article class="mgmt-kpi-card" style="border-left:4px solid #10b981;">
            <span class="mgmt-kpi-label">Gross Revenue</span>
            <div class="mgmt-kpi-val" style="color:#10b981;"><?= format_price($totalRevenue + $totalAddonsRevenue) ?></div>
            <span class="mgmt-kpi-sub">
                <?= format_price($totalRevenue) ?> tickets<?php if ($totalAddonsRevenue > 0): ?> + <strong style="color:#0d9488;"><?= format_price($totalAddonsRevenue) ?> merch</strong><?php endif; ?><?php if (!empty($eventDiscounts) && $eventDiscounts > 0): ?> <span style="color:#ef4444; font-size:0.73rem;">(-<?= format_price($eventDiscounts) ?> promo)</span><?php endif; ?>
            </span>
        </article>

        <article class="mgmt-kpi-card" style="border-left:4px solid #3b82f6;">
            <span class="mgmt-kpi-label">Tickets Sold &amp; Capacity</span>
            <div class="mgmt-kpi-val"><?= number_format($ticketsSold) ?> <span style="font-size:0.9rem; color:rgb(var(--muted));">/ <?= number_format($totalCapacity) ?></span></div>
            <span class="mgmt-kpi-sub">
                <?= number_format($onlineTicketsSold) ?> online<?php if ($ticketsIssued > 0): ?> &middot; <strong style="color:#6366f1;"><?= number_format($ticketsIssued) ?> issued</strong><?php endif; ?><?php if ($ticketsLayaway > 0): ?> &middot; <strong style="color:#b45309;"><?= number_format($ticketsLayaway) ?> layaway</strong><?php endif; ?> &middot; <strong style="color:#10b981;"><?= number_format($ticketsRemaining) ?> left</strong>
            </span>
        </article>

        <article class="mgmt-kpi-card" style="border-left:4px solid #8b5cf6;">
            <span class="mgmt-kpi-label">Seat Occupancy</span>
            <div class="mgmt-kpi-val"><?= number_format($occupancyPercentage, 1) ?>%</div>
            <div class="mgmt-kpi-progress">
                <div class="mgmt-kpi-progress-fill" style="width:<?= min(100, $occupancyPercentage) ?>%;"></div>
            </div>
        </article>

        <article class="mgmt-kpi-card" style="border-left:4px solid #f59e0b;">
            <span class="mgmt-kpi-label">Average Ticket Price</span>
            <div class="mgmt-kpi-val"><?= format_price($avgPrice) ?></div>
            <span class="mgmt-kpi-sub">Weighted tier average</span>
        </article>
    </section>

    <?php if (($layawayReservedAmount ?? 0) > 0): ?>
    <section style="margin-bottom:1.75rem;">
        <div class="mgmt-layaway-banner">
            <span class="mgmt-layaway-icon">⏳</span>
            <div class="mgmt-layaway-body">
                <span class="mgmt-layaway-title">Layaway Reserved: <?= format_price($layawayReservedAmount) ?></span>
                <span class="mgmt-layaway-count">(<?= (int)$layawayActiveCount ?> active plan<?= (int)$layawayActiveCount !== 1 ? 's' : '' ?>)</span>
            </div>
            <span class="mgmt-layaway-note">Partial deposits locked until attendees complete full payment</span>
        </div>
    </section>
    <?php endif; ?>

    <!-- ════════════════════════════════════════════════════════════════
         4. ORGANIZED TAB NAVIGATION
         ════════════════════════════════════════════════════════════════ -->
    <?php 
        $currentTab = $activeTab ?? ($_GET['tab'] ?? (!empty($search) || $page > 1 ? 'attendees' : 'overview'));
        if (!$isDomainFeatureEnabled && !$isAdmin && $currentTab === 'api-embed') {
            $currentTab = 'overview';
        }
    ?>
    <div class="mgmt-tab-nav" style="margin-bottom:1.5rem;">
        <button type="button" class="mgmt-tab-btn <?= $currentTab === 'overview' ? 'active' : '' ?>" data-tab="overview">
            <span>📊</span> Overview &amp; Tiers
        </button>
        <button type="button" class="mgmt-tab-btn <?= $currentTab === 'attendees' ? 'active' : '' ?>" data-tab="attendees">
            <span>🎟️</span> Attendees &amp; Orders <span class="mgmt-tab-counter"><?= count($tickets) ?></span>
        </button>
        <button type="button" class="mgmt-tab-btn <?= $currentTab === 'staffing' ? 'active' : '' ?>" data-tab="staffing">
            <span>🛡️</span> Staff Support <span class="mgmt-tab-counter"><?= count($teamMembers ?? []) ?></span>
        </button>
        <?php if (!empty($eventAddons)): ?>
        <button type="button" class="mgmt-tab-btn <?= $currentTab === 'merchandise' ? 'active' : '' ?>" data-tab="merchandise">
            <span>🛍️</span> Merchandise <span class="mgmt-tab-counter"><?= count($purchasedAddons) ?></span>
        </button>
        <?php endif; ?>
        <button type="button" class="mgmt-tab-btn <?= $currentTab === 'reviews' ? 'active' : '' ?>" data-tab="reviews">
            <span>⭐</span> Reviews <span class="mgmt-tab-counter"><?= count($reviews ?? []) ?></span>
        </button>
        <button type="button" class="mgmt-tab-btn <?= $currentTab === 'settings' ? 'active' : '' ?>" data-tab="settings">
            <span>⚙️</span> Controls &amp; Danger Zone
        </button>
        <?php if ($isDomainFeatureEnabled || $isAdmin): ?>
        <button type="button" class="mgmt-tab-btn <?= $currentTab === 'api-embed' ? 'active' : '' ?>" data-tab="api-embed">
            <span>🌐</span> Custom Domain &amp; API
            <?php if (!$isDomainFeatureEnabled && $isAdmin): ?>
                <span style="font-size:0.65rem; background:rgba(239,68,68,0.18); color:#ef4444; padding:0.15rem 0.4rem; border-radius:4px; margin-left:0.25rem; font-weight:800;">Admin Preview</span>
            <?php endif; ?>
        </button>
        <?php endif; ?>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         TAB 1: OVERVIEW & TICKET TIERS BREAKDOWN
         ════════════════════════════════════════════════════════════════ -->
    <div class="mgmt-tab-panel <?= $currentTab === 'overview' ? 'active' : '' ?>" id="tab-overview">
        <div class="mgmt-grid-2col">
            <!-- Left: Occupancy Radial Gauge -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem; display:flex; flex-direction:column; justify-content:space-between;">
                <div style="margin-bottom:1rem;">
                    <h3 style="margin:0; font-size:1.1rem; font-weight:800;">Ticket Occupancy &amp; Fill Rate</h3>
                    <p style="margin:0.25rem 0 0; font-size:0.82rem; color:rgb(var(--muted));">Total seats booked vs total venue capacity</p>
                </div>

                <div class="occupancy-chart-grid" style="align-items:center; margin:1rem 0;">
                    <div class="radial-chart-container">
                        <svg class="radial-chart-svg" viewBox="0 0 100 100" aria-hidden="true">
                            <circle class="radial-chart-bg" cx="50" cy="50" r="45"></circle>
                            <circle class="radial-chart-fill" cx="50" cy="50" r="45" style="stroke-dashoffset: <?= 283 - (283 * (min(100, $occupancyPercentage) / 100)) ?>;"></circle>
                        </svg>
                        <div class="radial-chart-center">
                            <span class="radial-chart-percent"><?= number_format($occupancyPercentage, 1) ?>%</span>
                            <span class="radial-chart-label">Occupancy</span>
                        </div>
                    </div>

                    <div style="flex:1; min-width:0; display:flex; flex-direction:column; gap:0.65rem;">
                        <div class="mgmt-stat-mini-row">
                            <span style="color:rgb(var(--muted));">Total Capacity:</span>
                            <strong><?= number_format($totalCapacity) ?> seats</strong>
                        </div>
                        <div class="mgmt-stat-mini-row">
                            <span style="color:rgb(var(--muted));">Tickets Sold / Taken:</span>
                            <strong style="color:#10b981;"><?= number_format($ticketsSold) ?></strong>
                        </div>
                        <?php if ($onlineTicketsSold > 0): ?>
                            <div class="mgmt-stat-mini-row">
                                <span style="color:rgb(var(--muted));">Online Sales:</span>
                                <strong><?= number_format($onlineTicketsSold) ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if ($ticketsIssued > 0): ?>
                            <div class="mgmt-stat-mini-row">
                                <span style="color:rgb(var(--muted));">Issued / Comp Tickets:</span>
                                <strong style="color:#6366f1;"><?= number_format($ticketsIssued) ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if ($ticketsLayaway > 0): ?>
                            <div class="mgmt-stat-mini-row">
                                <span style="color:rgb(var(--muted));">Layaway Reservations:</span>
                                <strong style="color:#b45309;"><?= number_format($ticketsLayaway) ?></strong>
                            </div>
                        <?php endif; ?>
                        <div class="mgmt-stat-mini-row">
                            <span style="color:rgb(var(--muted));">Available Remaining:</span>
                            <strong><?= number_format($ticketsRemaining) ?> seats</strong>
                        </div>
                    </div>
                </div>

                <div style="padding-top:0.75rem; border-top:1px solid rgb(var(--muted) / 0.1); display:flex; justify-content:space-between; align-items:center;">
                    <?php if (!$isCompleted): ?>
                        <button type="button" id="add-ticket-manual-btn" class="admin-action-btn primary" style="width:100%; justify-content:center; padding:0.6rem 1rem;">
                            <span>🎟️</span> Issue Complimentary / Offline Ticket
                        </button>
                    <?php else: ?>
                        <button type="button" class="admin-action-btn" disabled style="width:100%; justify-content:center; opacity:0.5; cursor:not-allowed;">
                            <span>🔒</span> Ticket Issuance Closed
                        </button>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Right: Tier by Tier Breakdown -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem;">
                <div style="margin-bottom:1rem;">
                    <h3 style="margin:0; font-size:1.1rem; font-weight:800;">Ticket Tiers &amp; Pricing</h3>
                    <p style="margin:0.25rem 0 0; font-size:0.82rem; color:rgb(var(--muted));">Sales performance and revenue generated per tier</p>
                </div>

                <div style="display:flex; flex-direction:column; gap:0.85rem;">
                    <?php foreach ($ticketTypes as $tt): 
                        $tCap = (int)($tt['capacity'] ?? 0);
                        $tSold = (int)($tt['sold'] ?? 0);
                        $tIssued = (int)($tt['issued'] ?? 0);
                        $tLayaway = (int)($tt['layaway'] ?? 0);
                        $tRemaining = (int)($tt['remaining'] ?? max(0, $tCap - $tSold));
                        $tPrice = (float)($tt['price'] ?? 0);
                        $tPercent = $tCap > 0 ? min(100, round(($tSold / $tCap) * 100)) : 0;
                        $tRev = isset($tt['revenue']) ? (float)$tt['revenue'] : ($tSold * $tPrice);
                    ?>
                        <div class="mgmt-tier-item">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.4rem;">
                                <div>
                                    <strong style="font-size:0.95rem; color:rgb(var(--text));"><?= e($tt['name']) ?></strong>
                                    <span style="font-size:0.82rem; font-weight:700; color:<?= $tPrice > 0 ? '#10b981' : 'rgb(var(--muted))' ?>; margin-left:0.4rem;">
                                        <?= $tPrice > 0 ? format_price($tPrice) : 'Free' ?>
                                    </span>
                                </div>
                                <div style="text-align:right;">
                                    <span style="font-size:0.88rem; font-weight:800; color:rgb(var(--text));"><?= format_price($tRev) ?></span>
                                    <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block;"><?= number_format($tSold) ?> / <?= number_format($tCap) ?> sold</span>
                                </div>
                            </div>
                            <div class="mgmt-tier-bar">
                                <div class="mgmt-tier-fill" style="width:<?= $tPercent ?>%;"></div>
                            </div>
                            <div style="display:flex; justify-content:space-between; gap:0.5rem; flex-wrap:wrap; font-size:0.75rem; color:rgb(var(--muted)); margin-top:0.3rem;">
                                <span><?= $tPercent ?>% occupancy &middot; <strong style="color:#10b981;"><?= number_format($tRemaining) ?> left</strong></span>
                                <?php if ($tIssued > 0 || $tLayaway > 0): ?>
                                    <span>
                                        <?php if ($tIssued > 0): ?><span style="color:#6366f1; font-weight:600;"><?= number_format($tIssued) ?> issued</span><?php endif; ?>
                                        <?php if ($tIssued > 0 && $tLayaway > 0): ?> &middot; <?php endif; ?>
                                        <?php if ($tLayaway > 0): ?><span style="color:#b45309; font-weight:600;"><?= number_format($tLayaway) ?> layaway</span><?php endif; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Merchandise & Add-Ons Performance -->
            <?php if (!empty($eventAddons)): ?>
                <section class="form-card" style="margin-top:1.5rem; margin-bottom:0; padding:1.5rem; border-color:rgba(13,148,136,0.3);">
                    <div style="margin-bottom:1rem; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.5rem;">
                        <div>
                            <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:#0d9488; display:flex; align-items:center; gap:6px;">
                                <span>🛍️</span> Merchandise &amp; Add-Ons Performance
                            </h3>
                            <p style="margin:0.25rem 0 0; font-size:0.82rem; color:rgb(var(--muted));">Sales volume, stock levels, and revenue generated from checkout upselling</p>
                        </div>
                        <span style="font-size:0.85rem; font-weight:800; color:#0d9488; background:rgba(13,148,136,0.12); padding:4px 10px; border-radius:99px;">
                            Total Merch: <?= format_price($totalAddonsRevenue) ?>
                        </span>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:0.85rem;">
                        <?php foreach ($eventAddons as $ea): 
                            $eaSold = (int)($ea['total_units_sold'] ?? $ea['sold_count'] ?? 0);
                            $eaPrice = (float)($ea['price'] ?? 0);
                            $eaRev = (float)($ea['total_addon_revenue'] ?? ($eaSold * $eaPrice));
                            $eaCap = $ea['quantity'] !== null ? (int)$ea['quantity'] : null;
                            $eaPercent = ($eaCap && $eaCap > 0) ? min(100, round(($eaSold / $eaCap) * 100)) : 100;
                        ?>
                            <div class="mgmt-tier-item" style="border-left:3px solid #0d9488;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.4rem;">
                                    <div style="display:flex; align-items:center; gap:0.65rem;">
                                        <?php if (!empty($ea['image'])): ?>
                                            <img src="<?= e($ea['image']) ?>" alt="<?= e($ea['name']) ?>" style="width:36px; height:36px; border-radius:7px; object-fit:cover; border:1px solid rgba(13,148,136,0.3); flex-shrink:0;" />
                                        <?php else: ?>
                                            <div style="width:36px; height:36px; border-radius:7px; background:rgba(13,148,136,0.1); border:1px solid rgba(13,148,136,0.2); display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0;">🛍️</div>
                                        <?php endif; ?>
                                        <div>
                                            <strong style="font-size:0.95rem; color:rgb(var(--text));"><?= e($ea['name']) ?></strong>
                                            <span style="font-size:0.82rem; font-weight:700; color:#0d9488; margin-left:0.4rem;">
                                                <?= $eaPrice > 0 ? format_price($eaPrice) : 'Free' ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div style="text-align:right;">
                                        <span style="font-size:0.88rem; font-weight:800; color:#0d9488;"><?= format_price($eaRev) ?></span>
                                        <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block;">
                                            <?= number_format($eaSold) ?> sold <?= $eaCap !== null ? '/ ' . number_format($eaCap) . ' total' : '(unlimited)' ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($eaCap !== null && $eaCap > 0): ?>
                                    <div class="mgmt-tier-bar">
                                        <div class="mgmt-tier-fill" style="width:<?= $eaPercent ?>%; background:#0d9488;"></div>
                                    </div>
                                    <div style="display:flex; justify-content:space-between; font-size:0.75rem; color:rgb(var(--muted)); margin-top:0.3rem;">
                                        <span><?= $eaPercent ?>% inventory sold</span>
                                        <span><?= number_format(max(0, $eaCap - $eaSold)) ?> remaining</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         TAB 2: ATTENDEE LIST & ORDERS
         ════════════════════════════════════════════════════════════════ -->
    <div class="mgmt-tab-panel <?= $currentTab === 'attendees' ? 'active' : '' ?>" id="tab-attendees">
        <section class="form-card" style="padding:1.5rem; border-radius:20px;">
            <!-- Header Toolbar -->
            <div class="mgmt-table-toolbar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem; padding-bottom:1rem; border-bottom:1px solid rgb(var(--muted) / 0.1);">
                <div>
                    <h3 style="margin:0; font-size:1.15rem; font-weight:800;">Registered Attendees</h3>
                    <p style="margin:0.25rem 0 0; font-size:0.82rem; color:rgb(var(--muted));">Manage admissions, gate check-ins, and ticket refunds</p>
                </div>
                <div style="display:flex; align-items:center; gap:0.65rem; flex-wrap:wrap;">
                    <!-- Dedicated Accounting Report Page -->
                    <a href="{{ route('host/event/accounting/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none; font-size:0.82rem; padding:0.45rem 0.95rem; border-radius:10px; font-weight:700; background:rgba(11,115,102,0.12); color:#0B7366; border:1px solid rgba(11,115,102,0.3);" title="View official financial accounting & settlement report">
                        <span>📊</span> Accounting Report
                    </a>
                    <!-- Direct CSV Export -->
                    <a href="{{ route('host/event/management/' . $event->id . '/export') }}" class="admin-action-btn primary" style="text-decoration:none; font-size:0.82rem; padding:0.45rem 0.95rem; border-radius:10px; font-weight:700;">
                        <span>📥</span> Export CSV
                    </a>
                </div>
            </div>

            <!-- Pending Transactions / Payment Protection Alert -->
            <?php if (!empty($pendingTransactions)): ?>
                <div style="background: rgba(245, 158, 11, 0.08); border: 1.5px solid rgba(245, 158, 11, 0.35); border-radius: 14px; padding: 1rem 1.25rem; margin-bottom: 1.25rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.75rem;">
                        <div style="display:flex; align-items:center; gap:0.5rem;">
                            <span style="font-size:1.2rem;">⚡</span>
                            <div>
                                <strong style="font-size:0.92rem; color:#b45309;">Pending Orders Detected (<?= count($pendingTransactions) ?>)</strong>
                                <span style="font-size:0.78rem; color:rgb(var(--muted)); display:block;">If an attendee completed checkout on Paystack, click verify below to instantly confirm and issue their tickets.</span>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:0.5rem;">
                        <?php foreach ($pendingTransactions as $pTx): ?>
                            <div class="mgmt-pending-item" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; background:rgb(var(--card)); padding:0.6rem 0.85rem; border-radius:10px; border:1px solid rgb(var(--muted) / 0.12);">
                                <div class="mgmt-pending-info" style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap; min-width:0;">
                                    <strong style="font-size:0.86rem;"><?= e($pTx['payer_name'] ?: 'Guest') ?></strong>
                                    <span style="font-size:0.76rem; color:rgb(var(--muted));">(<?= e($pTx['payer_email']) ?>)</span>
                                    <span style="font-size:0.75rem; font-family:monospace; color:#6366f1; word-break:break-all;">#<?= e($pTx['reference']) ?></span>
                                    <span style="font-size:0.8rem; font-weight:700; color:rgb(var(--brand));"><?= format_price($pTx['total_amount']) ?></span>
                                </div>
                                <div style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                                    <form method="POST" action="<?= route('host/event/transaction/' . $pTx['reference'] . '/verify') ?>" class="mgmt-pending-form" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="tab" value="attendees">
                                        <button type="submit" class="admin-action-btn" style="font-size:0.76rem; padding:0.35rem 0.75rem; background:rgba(99,102,241,0.12); color:#4f46e5; border:1px solid rgba(99,102,241,0.3); font-weight:700; border-radius:6px; cursor:pointer;" title="Re-query Paystack gateway to check if payment succeeded">
                                            🔄 Verify with Paystack
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= route('host/event/transaction/' . $pTx['reference'] . '/dismiss') ?>" class="mgmt-pending-form" style="margin:0;" onsubmit="return confirm('Dismiss pending transaction #<?= e($pTx['reference']) ?>? This marks it as cancelled/failed and removes it from this alert list.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="tab" value="attendees">
                                        <button type="submit" class="admin-action-btn" style="font-size:0.76rem; padding:0.35rem 0.65rem; background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.25); font-weight:700; border-radius:6px; cursor:pointer;" title="Dismiss abandoned or invalid transaction">
                                            ✕ Dismiss
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Search and Filter Bar -->
            <div class="mgmt-filter-row" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem;">
                <div style="flex:1; min-width:240px; max-width:400px;">
                    <form method="GET" action="" id="tickets-search-form" data-server-search="true" style="margin:0;">
                        <input type="hidden" name="tab" value="attendees">
                        <input id="search-tickets" name="search" type="text" placeholder="🔍 Search attendee name, email, or tier..." value="<?= e($search ?? '') ?>" class="mgmt-search-input" />
                    </form>
                </div>

                <!-- Status Filter Pills -->
                <div class="mgmt-status-filter-pills" id="attendee-status-pills">
                    <button type="button" class="status-pill-btn active" data-filter="all">All</button>
                    <button type="button" class="status-pill-btn" data-filter="checked">Checked In</button>
                    <button type="button" class="status-pill-btn" data-filter="awaiting">Awaiting Entry</button>
                    <button type="button" class="status-pill-btn" data-filter="comped">Comped (Free)</button>
                    <button type="button" class="status-pill-btn" data-filter="refunded">Refunded</button>
                </div>
            </div>

            <!-- Responsive Attendees Table / Cards Container -->
            <div class="mgmt-attendees-container">
                <?php if (empty($tickets)): ?>
                    <div class="empty-state" style="padding:3rem 1.5rem; text-align:center; color:rgb(var(--muted));">
                        <span style="font-size:2.5rem; display:block; margin-bottom:0.5rem;">🎟️</span>
                        <p style="font-weight:700; margin:0 0 0.25rem;">No attendee tickets found.</p>
                        <span style="font-size:0.82rem;">Tickets purchased by attendees will appear here automatically.</span>
                    </div>
                <?php else: ?>
                    <!-- Desktop / Large Tablet Table View -->
                    <div class="au-table-wrap mgmt-desktop-table">
                        <table class="au-table" id="tickets-table">
                            <thead>
                                <tr>
                                    <th>Attendee</th>
                                    <th>Ticket Tier</th>
                                    <th>Amount</th>
                                    <th>Purchase Date</th>
                                    <th>Gate Status</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tickets as $t): 
                                    $isEventStarted = !empty($event->date) && strtotime($event->date) <= time();
                                    $isCheckedIn = !empty($t['checked_in']);
                                    $isRefunded = in_array($t['status'] ?? '', ['Cancelled', 'Refunded']);
                                    $isComped = ($t['status'] === 'Comped') || !empty($t['is_issued']);
                                    
                                    $filterAttr = $isRefunded ? 'refunded' : ($isCheckedIn ? 'checked' : ($isComped ? 'comped' : 'awaiting'));
                                ?>
                                <tr class="attendee-row" data-status="<?= $filterAttr ?>" data-ticket-id="<?= e($t['id']) ?>">
                                    <td>
                                        <div style="display:flex; align-items:center; gap:0.65rem;">
                                            <div class="attendee-avatar">
                                                <?= strtoupper(substr($t['attendee_name'] ?: 'A', 0, 1)) ?>
                                            </div>
                                            <div>
                                                <strong style="font-size:0.9rem; color:rgb(var(--text)); display:block;"><?= e($t['attendee_name']) ?></strong>
                                                <span style="font-size:0.75rem; color:rgb(var(--muted));"><?= e($t['attendee_email']) ?></span>
                                                <?php if (!empty($t['attendee_phone'])): ?>
                                                    <a href="<?= e(\App\Services\WhatsAppService::generateDirectWhatsAppUrl($t['attendee_phone'], \App\Services\WhatsAppService::buildTicketPassMessage(['name'=>$event->name, 'date'=>$event->date, 'location'=>$event->location], $t))) ?>" target="_blank" rel="noopener" style="font-size:0.72rem; color:#16a34a; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:3px; margin-top:2px;" title="Chat / Send VIP Pass on WhatsApp">
                                                        <span>💬</span> <?= e($t['attendee_phone']) ?>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="mgmt-tier-badge"><?= e($t['ticket_tier']) ?></span>
                                    </td>
                                    <td>
                                        <strong style="font-size:0.88rem;"><?= format_price($t['price']) ?></strong>
                                    </td>
                                    <td style="font-size:0.8rem; color:rgb(var(--muted)); white-space:nowrap;">
                                        <?= date('M d, Y', strtotime($t['purchase_date'])) ?>
                                    </td>
                                    <td>
                                        <?php if ($isRefunded): ?>
                                            <span class="au-status-badge au-status--suspended" id="attendee-status-badge-<?= e($t['id']) ?>">Refunded</span>
                                        <?php elseif (($t['status'] ?? '') === 'Layaway'): ?>
                                            <span class="au-status-badge" style="background:rgba(99,102,241,0.12); color:#6366f1; border:1px solid rgba(99,102,241,0.25);" id="attendee-status-badge-<?= e($t['id']) ?>">
                                                ⏳ Layaway Plan
                                            </span>
                                        <?php elseif ($isCheckedIn): ?>
                                            <span class="au-status-badge au-status--active" id="attendee-status-badge-<?= e($t['id']) ?>">
                                                ✓ In (<?= date('H:i', strtotime($t['checked_in_at'])) ?>)
                                            </span>
                                        <?php else: ?>
                                            <span class="au-status-badge au-status--attendee" id="attendee-status-badge-<?= e($t['id']) ?>">Awaiting Entry</span>
                                        <?php endif; ?>
                                        <?php if (!empty($t['is_issued'])): ?>
                                            <span style="font-size:0.68rem; font-weight:700; color:#6366f1; display:block; margin-top:2px;">Issued Comp</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right;">
                                        <div style="display:inline-flex; gap:0.35rem; align-items:center; justify-content:flex-end;">
                                            <button type="button" class="admin-action-btn btn-open-ticket-modal" data-ticket-id="<?= e($t['id']) ?>" data-detail-url="{{ route('host/event/ticket/' . $t['id']) }}" style="padding:0.3rem 0.65rem; font-size:0.76rem; border-radius:6px; font-weight:700;" title="View ticket pass modal">
                                                👁️ View
                                            </button>

                                            <?php if (!$isRefunded): ?>
                                                <?php if (($t['status'] ?? '') === 'Layaway'): ?>
                                                    <button type="button" class="admin-action-btn" disabled style="padding:0.3rem 0.65rem; font-size:0.76rem; border-radius:6px; background:rgba(99,102,241,0.08); color:#6366f1; border:1px solid rgba(99,102,241,0.25); opacity:0.85; cursor:not-allowed;" title="Layaway plan incomplete — full payment required before check-in">
                                                        🔒 Incomplete
                                                    </button>
                                                <?php elseif ($isCheckedIn): ?>
                                                    <form method="POST" action="<?= route('host/event/ticket/' . $t['id'] . '/action') ?>" class="attendee-checkin-form" data-ticket-id="<?= e($t['id']) ?>" style="display:inline;">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="tab" value="attendees">
                                                        <input type="hidden" name="action" value="uncheck">
                                                        <button type="submit" class="admin-action-btn" style="padding:0.3rem 0.65rem; font-size:0.76rem; border-radius:6px; background:rgba(245,158,11,0.12); color:#d97706; font-weight:700; border:1px solid rgba(245,158,11,0.25);" title="Undo check-in">
                                                            ↩️ Uncheck
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" action="<?= route('host/event/ticket/' . $t['id'] . '/action') ?>" class="attendee-checkin-form" data-ticket-id="<?= e($t['id']) ?>" style="display:inline;">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="tab" value="attendees">
                                                        <input type="hidden" name="action" value="check_in">
                                                        <button type="submit" class="admin-action-btn primary" style="padding:0.3rem 0.65rem; font-size:0.76rem; border-radius:6px; font-weight:700;" title="Check in this attendee">
                                                            🎟️ Check In
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if (!$isCheckedIn && !$isEventStarted && ($t['status'] ?? '') !== 'Layaway'): ?>
                                                    <form method="POST" action="<?= route('host/event/ticket/' . $t['id'] . '/action') ?>" class="attendee-refund-form" data-ticket-id="<?= e($t['id']) ?>" style="display:inline;" onsubmit="return confirm('Are you sure you want to refund this ticket?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="tab" value="attendees">
                                                        <input type="hidden" name="action" value="refund">
                                                        <button type="submit" class="admin-action-btn danger" style="padding:0.3rem 0.65rem; font-size:0.76rem; border-radius:6px; font-weight:700;">
                                                            Refund
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Tablet & Mobile Cards View -->
                    <div class="au-cards-list mgmt-mobile-cards">
                        <?php foreach ($tickets as $t): 
                            $isEventStarted = !empty($event->date) && strtotime($event->date) <= time();
                            $isCheckedIn = !empty($t['checked_in']);
                            $isRefunded = in_array($t['status'] ?? '', ['Cancelled', 'Refunded']);
                            $isComped = ($t['status'] === 'Comped') || !empty($t['is_issued']);
                            
                            $filterAttr = $isRefunded ? 'refunded' : ($isCheckedIn ? 'checked' : ($isComped ? 'comped' : 'awaiting'));
                        ?>
                        <div class="attendee-card attendee-row" data-status="<?= $filterAttr ?>" data-ticket-id="<?= e($t['id']) ?>">
                            <!-- Card Header: Avatar, Name, Email, Tier -->
                            <div class="attendee-card-header">
                                <div class="attendee-card-user">
                                    <div class="attendee-avatar">
                                        <?= strtoupper(substr($t['attendee_name'] ?: 'A', 0, 1)) ?>
                                    </div>
                                    <div class="attendee-user-info">
                                        <strong class="attendee-user-name"><?= e($t['attendee_name']) ?></strong>
                                        <span class="attendee-user-email"><?= e($t['attendee_email']) ?></span>
                                        <?php if (!empty($t['attendee_phone'])): ?>
                                            <a href="<?= e(\App\Services\WhatsAppService::generateDirectWhatsAppUrl($t['attendee_phone'], \App\Services\WhatsAppService::buildTicketPassMessage(['name'=>$event->name, 'date'=>$event->date, 'location'=>$event->location], $t))) ?>" target="_blank" rel="noopener" style="font-size:0.72rem; color:#16a34a; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:3px; margin-top:2px;" title="Chat / Send VIP Pass on WhatsApp">
                                                <span>💬</span> <?= e($t['attendee_phone']) ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="mgmt-tier-badge"><?= e($t['ticket_tier']) ?></span>
                            </div>

                            <!-- Card Meta Grid: Code, Price, Date, Gate Status -->
                            <div class="attendee-card-meta-grid">
                                <div class="attendee-meta-cell">
                                    <span class="meta-label">Ticket Code</span>
                                    <span class="meta-value font-mono">#<?= e($t['id']) ?></span>
                                </div>
                                <div class="attendee-meta-cell">
                                    <span class="meta-label">Amount</span>
                                    <span class="meta-value highlight"><?= format_price($t['price']) ?></span>
                                </div>
                                <div class="attendee-meta-cell">
                                    <span class="meta-label">Date</span>
                                    <span class="meta-value"><?= date('M d, Y', strtotime($t['purchase_date'])) ?></span>
                                </div>
                                <div class="attendee-meta-cell">
                                    <span class="meta-label">Gate Status</span>
                                    <div class="meta-value">
                                        <?php if ($isRefunded): ?>
                                            <span class="au-status-badge au-status--suspended" id="mobile-status-badge-<?= e($t['id']) ?>">Refunded</span>
                                        <?php elseif (($t['status'] ?? '') === 'Layaway'): ?>
                                            <span class="au-status-badge" style="background:rgba(99,102,241,0.12); color:#6366f1; border:1px solid rgba(99,102,241,0.25);" id="mobile-status-badge-<?= e($t['id']) ?>">
                                                ⏳ Layaway Plan
                                            </span>
                                        <?php elseif ($isCheckedIn): ?>
                                            <span class="au-status-badge au-status--active" id="mobile-status-badge-<?= e($t['id']) ?>">
                                                ✓ In (<?= date('H:i', strtotime($t['checked_in_at'])) ?>)
                                            </span>
                                        <?php else: ?>
                                            <span class="au-status-badge au-status--attendee" id="mobile-status-badge-<?= e($t['id']) ?>">Awaiting Entry</span>
                                        <?php endif; ?>
                                        <?php if (!empty($t['is_issued'])): ?>
                                            <span class="issued-comp-pill">Issued Comp</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Actions -->
                            <div class="attendee-card-actions">
                                <button type="button" class="admin-action-btn flex-1 text-center btn-open-ticket-modal" data-ticket-id="<?= e($t['id']) ?>" data-detail-url="{{ route('host/event/ticket/' . $t['id']) }}" style="justify-content:center; padding:0.45rem 0.75rem; font-size:0.8rem; font-weight:700;">
                                    👁️ View
                                </button>

                                <?php if (!$isRefunded): ?>
                                    <?php if (($t['status'] ?? '') === 'Layaway'): ?>
                                        <button type="button" class="admin-action-btn flex-1 text-center" disabled style="justify-content:center; padding:0.45rem 0.75rem; font-size:0.8rem; background:rgba(99,102,241,0.08); color:#6366f1; border:1px solid rgba(99,102,241,0.25); opacity:0.85; cursor:not-allowed;" title="Layaway plan incomplete — full payment required before check-in">
                                            🔒 Layaway Incomplete
                                        </button>
                                    <?php elseif ($isCheckedIn): ?>
                                        <form method="POST" action="<?= route('host/event/ticket/' . $t['id'] . '/action') ?>" class="flex-1 attendee-checkin-form" data-ticket-id="<?= e($t['id']) ?>" style="margin:0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="tab" value="attendees">
                                            <input type="hidden" name="action" value="uncheck">
                                            <button type="submit" class="admin-action-btn w-full text-center" style="width:100%; justify-content:center; padding:0.45rem 0.75rem; font-size:0.8rem; background:rgba(245,158,11,0.12); color:#d97706; font-weight:700; border:1px solid rgba(245,158,11,0.25);" title="Undo check-in">
                                                ↩️ Uncheck
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="<?= route('host/event/ticket/' . $t['id'] . '/action') ?>" class="flex-1 attendee-checkin-form" data-ticket-id="<?= e($t['id']) ?>" style="margin:0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="tab" value="attendees">
                                            <input type="hidden" name="action" value="check_in">
                                            <button type="submit" class="admin-action-btn primary w-full text-center" style="width:100%; justify-content:center; padding:0.45rem 0.75rem; font-size:0.8rem; font-weight:700;" title="Check in this attendee">
                                                🎟️ Check In
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (!$isCheckedIn && !$isEventStarted && ($t['status'] ?? '') !== 'Layaway'): ?>
                                        <form method="POST" action="<?= route('host/event/ticket/' . $t['id'] . '/action') ?>" class="attendee-refund-form" data-ticket-id="<?= e($t['id']) ?>" style="margin:0;" onsubmit="return confirm('Are you sure you want to refund this ticket?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="tab" value="attendees">
                                            <input type="hidden" name="action" value="refund">
                                            <button type="submit" class="admin-action-btn danger" style="padding:0.45rem 0.75rem; font-size:0.8rem; font-weight:700;">
                                                Refund
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination" id="attendees-pagination" style="margin-top:1.25rem;">
                        <?php if ($page > 1): ?>
                            <a href="?tab=attendees&page=<?= $page - 1 ?>&search=<?= urlencode($search ?? '') ?>#tab-attendees" class="page-button" data-page="<?= $page - 1 ?>">← Prev</a>
                        <?php else: ?>
                            <button class="page-button" disabled>← Prev</button>
                        <?php endif; ?>

                        <?php foreach (pagination_range($page, $totalPages) as $pNum): ?>
                            <?php if ($pNum === '...'): ?>
                                <span class="page-dots" aria-hidden="true">&hellip;</span>
                            <?php elseif ($pNum === $page): ?>
                                <button class="page-button" aria-current="true"><?= $pNum ?></button>
                            <?php else: ?>
                                <a href="?tab=attendees&page=<?= $pNum ?>&search=<?= urlencode($search ?? '') ?>#tab-attendees" class="page-button" data-page="<?= $pNum ?>"><?= $pNum ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?tab=attendees&page=<?= $page + 1 ?>&search=<?= urlencode($search ?? '') ?>#tab-attendees" class="page-button" data-page="<?= $page + 1 ?>">Next →</a>
                        <?php else: ?>
                            <button class="page-button" disabled>Next →</button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         TAB 3: STAFF SUPPORT & ASSIGNED TEAM
         ════════════════════════════════════════════════════════════════ -->
    <div class="mgmt-tab-panel <?= $currentTab === 'staffing' ? 'active' : '' ?>" id="tab-staffing">
        <div class="mgmt-grid-2col">
            <!-- Staff Support Request Card -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem; flex-wrap:wrap; gap:0.75rem;">
                    <div>
                        <h3 style="margin:0; font-size:1.1rem; font-weight:800;">🛡️ Organization Staff Support</h3>
                        <p style="margin:0.25rem 0 0; font-size:0.82rem; color:rgb(var(--muted));">Request trained platform team members for your event</p>
                    </div>
                    <?php if (!empty($staffRequest)): ?>
                        <?php
                            $statusColors = [
                                'pending' => ['bg' => 'rgba(245, 158, 11, 0.12)', 'color' => '#f59e0b', 'label' => '⏳ Pending Review'],
                                'fulfilled' => ['bg' => 'rgba(16, 185, 129, 0.12)', 'color' => '#10b981', 'label' => '✅ Fulfilled'],
                                'partially_fulfilled' => ['bg' => 'rgba(59, 130, 246, 0.12)', 'color' => '#3b82f6', 'label' => '🔄 Partially Fulfilled'],
                                'declined' => ['bg' => 'rgba(239, 68, 68, 0.12)', 'color' => '#ef4444', 'label' => '❌ Declined'],
                                'expired' => ['bg' => 'rgba(107, 114, 128, 0.12)', 'color' => '#6b7280', 'label' => '⏰ Expired / Closed'],
                            ];
                            $st = $statusColors[$staffRequest['status']] ?? $statusColors['pending'];
                        ?>
                        <span style="background:<?= $st['bg'] ?>; padding:0.35rem 0.8rem; border-radius:10px; font-size:0.8rem; font-weight:700; color:<?= $st['color'] ?>;">
                            <?= $st['label'] ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($isCompleted): ?>
                    <p style="color:rgb(var(--muted)); font-size:0.88rem; text-align:center; padding:1.5rem 0;">Staffing requests are closed for completed events.</p>
                <?php else: ?>
                    <?php
                        $existingRoles = [];
                        if (!empty($staffRequest['roles_array'])) {
                            foreach ($staffRequest['roles_array'] as $r) {
                                $existingRoles[$r['slug']] = $r;
                            }
                        }
                        $allRoles = [
                            ['slug' => 'ticket-scanner', 'name' => 'Ticket Scanner', 'icon' => '🎫', 'desc' => 'Scan and validate attendee tickets at entry doors'],
                            ['slug' => 'organizer-staff', 'name' => 'Usher / Floor Guide', 'icon' => '🏷️', 'desc' => 'Guide attendees and manage seating/crowd flow'],
                            ['slug' => 'customer-support', 'name' => 'Customer Support Lead', 'icon' => '🎧', 'desc' => 'Resolve inquiries and help guests on-site'],
                            ['slug' => 'technical-ops', 'name' => 'Technical Operations', 'icon' => '⚙️', 'desc' => 'Manage sound, lighting, and stage equipment'],
                            ['slug' => 'finance-manager', 'name' => 'Box Office & Finance', 'icon' => '💼', 'desc' => 'Handle door cash ticket sales and reconciliation'],
                        ];
                    ?>
                    <form method="POST" action="/host/event/management/<?= $event->id ?>/request-staff">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tab" value="staffing">
                        
                        <div style="display:flex; flex-direction:column; gap:0.65rem; margin-bottom:1rem;">
                            <?php foreach ($allRoles as $role): ?>
                                <?php
                                    $fieldKey = str_replace('-', '_', $role['slug']);
                                    $isChecked = isset($existingRoles[$role['slug']]);
                                    $qty = $isChecked ? (int)($existingRoles[$role['slug']]['quantity'] ?? 1) : 1;
                                ?>
                                <label class="mgmt-role-card <?= $isChecked ? 'active' : '' ?>">
                                    <input type="checkbox" name="role_<?= $fieldKey ?>" value="1" <?= $isChecked ? 'checked' : '' ?> onchange="let p=this.closest('.mgmt-role-card'); p.classList.toggle('active', this.checked); p.querySelector('.qty-box').style.display=this.checked?'flex':'none';">
                                    <div style="flex:1; min-width:0;">
                                        <div style="display:flex; justify-content:space-between; align-items:center;">
                                            <span style="font-weight:700; font-size:0.88rem;"><?= $role['icon'] ?> <?= e($role['name']) ?></span>
                                            <div class="qty-box" style="display:<?= $isChecked ? 'flex' : 'none' ?>; align-items:center; gap:0.35rem;">
                                                <span style="font-size:0.76rem; color:rgb(var(--muted));">Qty:</span>
                                                <input type="number" name="qty_<?= $fieldKey ?>" value="<?= $qty ?>" min="1" max="20" class="mgmt-qty-input" />
                                            </div>
                                        </div>
                                        <p style="margin:0.2rem 0 0; font-size:0.76rem; color:rgb(var(--muted)); line-height:1.35;"><?= e($role['desc']) ?></p>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div style="margin-bottom:1rem;">
                            <label style="font-size:0.82rem; font-weight:700; color:rgb(var(--muted)); display:block; margin-bottom:0.35rem;">Special Instructions / Venue Notes</label>
                            <textarea name="staff_notes" rows="2" placeholder="Provide any special instructions, arrival time, or equipment for assigned staff..." class="mgmt-notes-input"><?= e($staffRequest['notes'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="admin-action-btn primary" style="width:100%; justify-content:center; padding:0.65rem 1rem;">
                            <?= !empty($staffRequest) ? '🔄 Update Staff Request' : '📨 Submit Staff Support Request' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </section>

            <!-- Assigned Team Roster Table -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem;">
                    <div>
                        <h3 style="margin:0; font-size:1.1rem; font-weight:800;">👥 Assigned Team Members</h3>
                        <p style="margin:0.25rem 0 0; font-size:0.82rem; color:rgb(var(--muted));">Active personnel deployed to your event</p>
                    </div>
                    <span class="mgmt-tab-counter"><?= count($teamMembers ?? []) ?> members</span>
                </div>

                <?php if (empty($teamMembers ?? [])): ?>
                    <div class="empty-state" style="padding:2.5rem 1rem; text-align:center; color:rgb(var(--muted));">
                        <span style="font-size:2rem; display:block; margin-bottom:0.4rem;">👥</span>
                        <p style="margin:0; font-weight:600; font-size:0.88rem;">No team members assigned yet.</p>
                        <span style="font-size:0.78rem;">Submit a staff support request on the left to get platform team members assigned.</span>
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:0.65rem;">
                        <?php foreach ($teamMembers as $tm): 
                            $isChecked = !empty($tm['checked_in']);
                        ?>
                            <div class="mgmt-team-item" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
                                <div style="display:flex; align-items:center; gap:0.65rem; flex:1; min-width:200px;">
                                    <div class="attendee-avatar" style="background:#10b981; color:#fff;">
                                        <?= strtoupper(substr($tm['staff_name'], 0, 1)) ?>
                                    </div>
                                    <div style="flex:1; min-width:0;">
                                        <strong style="font-size:0.88rem; color:rgb(var(--text)); display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= e($tm['staff_name']) ?></strong>
                                        <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= e($tm['staff_email']) ?></span>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                                    <span class="mgmt-tier-badge" style="background:rgba(99,102,241,0.12); color:#6366f1;"><?= e($tm['role_name']) ?></span>
                                    
                                    <span class="host-staff-checkin-badge" id="host-badge-checkin-<?= (int)$tm['assignment_id'] ?>" style="font-size:0.72rem; font-weight:800; padding:0.25rem 0.65rem; border-radius:8px; <?= $isChecked ? 'background:rgba(16,185,129,0.14); color:#059669; border:1px solid rgba(16,185,129,0.3);' : 'background:rgba(100,116,139,0.12); color:rgb(100,116,139);' ?>">
                                        <?= $isChecked ? '● Checked In' . (!empty($tm['checked_in_at']) ? ' (' . date('H:i', strtotime($tm['checked_in_at'])) . ')' : '') : '○ Not Checked In' ?>
                                    </span>

                                    <button type="button" class="btn-host-toggle-checkin" data-assignment-id="<?= (int)$tm['assignment_id'] ?>" data-current="<?= $isChecked ? '1' : '0' ?>" style="padding:0.35rem 0.75rem; border-radius:8px; font-size:0.75rem; font-weight:800; cursor:pointer; border:none; transition:all 0.15s ease; <?= $isChecked ? 'background:rgba(239,68,68,0.12); color:#ef4444; border:1px solid rgba(239,68,68,0.25);' : 'background:#10b981; color:#fff;' ?>">
                                        <?= $isChecked ? 'Check Out' : '✓ Check In' ?>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         TAB: MERCHANDISE & ADD-ONS BUYER LIST
         ════════════════════════════════════════════════════════════════ -->
    <?php if (!empty($eventAddons)): ?>
    <div class="mgmt-tab-panel <?= $currentTab === 'merchandise' ? 'active' : '' ?>" id="tab-merchandise">

        <!-- Summary Stats -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:1rem; margin-bottom:1.5rem;">
            <div class="form-card" style="padding:1.2rem; border-radius:16px; text-align:center; border-left:4px solid #0d9488;">
                <div style="font-size:0.75rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.05em;">Total Items Sold</div>
                <div style="font-size:1.75rem; font-weight:900; color:var(--text); margin-top:0.25rem;" id="merch-stat-total"><?= (int)$totalAddonsSold ?></div>
            </div>
            <div class="form-card" style="padding:1.2rem; border-radius:16px; text-align:center; border-left:4px solid #10b981;">
                <div style="font-size:0.75rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.05em;">Collected</div>
                <div style="font-size:1.75rem; font-weight:900; color:#10b981; margin-top:0.25rem;" id="merch-stat-collected"><?= (int)$collectedAddonsCount ?></div>
            </div>
            <div class="form-card" style="padding:1.2rem; border-radius:16px; text-align:center; border-left:4px solid #f59e0b;">
                <div style="font-size:0.75rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.05em;">Pending Collection</div>
                <div style="font-size:1.75rem; font-weight:900; color:#f59e0b; margin-top:0.25rem;" id="merch-stat-pending"><?= (int)$pendingAddonsCount ?></div>
            </div>
            <div class="form-card" style="padding:1.2rem; border-radius:16px; text-align:center; border-left:4px solid var(--brand);">
                <div style="font-size:0.75rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.05em;">Revenue</div>
                <div style="font-size:1.75rem; font-weight:900; color:var(--text); margin-top:0.25rem;"><?= format_price($totalAddonsRevenue) ?></div>
            </div>
        </div>

        <!-- Filters & Search -->
        <section class="form-card" style="padding:1.25rem; border-radius:16px; margin-bottom:1rem;">
            <div style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center; justify-content:space-between;">
                <div style="display:flex; flex-wrap:wrap; gap:0.5rem;" id="merch-filter-pills">
                    <button type="button" class="merch-filter-pill active" data-filter="all" style="padding:0.4rem 1rem; border-radius:999px; font-size:0.8rem; font-weight:700; border:1.5px solid var(--border); background:var(--brand); color:#fff; cursor:pointer; transition:all 0.15s ease;">
                        All (<?= count($purchasedAddons) ?>)
                    </button>
                    <button type="button" class="merch-filter-pill" data-filter="pending" style="padding:0.4rem 1rem; border-radius:999px; font-size:0.8rem; font-weight:700; border:1.5px solid var(--border); background:transparent; color:var(--text); cursor:pointer; transition:all 0.15s ease;">
                        ⏳ Pending
                    </button>
                    <button type="button" class="merch-filter-pill" data-filter="fulfilled" style="padding:0.4rem 1rem; border-radius:999px; font-size:0.8rem; font-weight:700; border:1.5px solid var(--border); background:transparent; color:var(--text); cursor:pointer; transition:all 0.15s ease;">
                        ✅ Collected
                    </button>
                    <button type="button" class="merch-filter-pill" data-filter="cancelled" style="padding:0.4rem 1rem; border-radius:999px; font-size:0.8rem; font-weight:700; border:1.5px solid var(--border); background:transparent; color:var(--text); cursor:pointer; transition:all 0.15s ease;">
                        ❌ Cancelled
                    </button>
                </div>
                <div style="position:relative; min-width:220px; flex:1; max-width:340px;">
                    <input type="text" id="merch-search-input" placeholder="Search buyer name or email…" style="width:100%; padding:0.55rem 0.85rem 0.55rem 2.2rem; border-radius:12px; border:1.5px solid var(--border); background:var(--card); color:var(--text); font-size:0.85rem;">
                    <span style="position:absolute; left:0.7rem; top:50%; transform:translateY(-50%); font-size:0.9rem; opacity:0.5;">🔍</span>
                </div>
            </div>
        </section>

        <!-- Buyer List -->
        <section class="form-card" style="padding:0; border-radius:16px; overflow:hidden;">
            <?php if (empty($purchasedAddons)): ?>
                <div style="padding:3rem; text-align:center; color:var(--muted);">
                    <div style="font-size:2.5rem; margin-bottom:0.75rem;">🛍️</div>
                    <div style="font-size:1rem; font-weight:700;">No Add-On Purchases Yet</div>
                    <div style="font-size:0.85rem; margin-top:0.35rem;">When attendees purchase merchandise or add-ons, they'll appear here.</div>
                </div>
            <?php else: ?>
                <!-- Desktop Table Header -->
                <div style="display:grid; grid-template-columns:50px 2fr 2fr 1fr 1fr 1fr 140px; gap:0.5rem; padding:0.85rem 1.25rem; background:var(--background); border-bottom:1.5px solid var(--border); font-size:0.72rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:0.05em;" class="merch-table-header">
                    <div>#</div>
                    <div>Buyer</div>
                    <div>Item</div>
                    <div>Qty × Price</div>
                    <div>Date</div>
                    <div>Status</div>
                    <div>Action</div>
                </div>

                <?php foreach ($purchasedAddons as $idx => $pa):
                    $paStatus = $pa['redemption_status'] ?? 'pending';
                    $statusColors = [
                        'pending'   => ['bg' => 'rgba(245,158,11,0.12)', 'color' => '#d97706', 'label' => '⏳ Pending'],
                        'fulfilled' => ['bg' => 'rgba(16,185,129,0.12)', 'color' => '#059669', 'label' => '✅ Collected'],
                        'cancelled' => ['bg' => 'rgba(239,68,68,0.12)', 'color' => '#dc2626', 'label' => '❌ Cancelled'],
                    ];
                    $sc = $statusColors[$paStatus] ?? $statusColors['pending'];
                    $addonImage = !empty($pa['addon_image']) ? e($pa['addon_image']) : '';
                ?>
                <div class="merch-buyer-row" data-status="<?= e($paStatus) ?>" data-buyer="<?= e(strtolower(($pa['buyer_name'] ?? '') . ' ' . ($pa['buyer_email'] ?? ''))) ?>" style="display:grid; grid-template-columns:50px 2fr 2fr 1fr 1fr 1fr 140px; gap:0.5rem; padding:0.85rem 1.25rem; border-bottom:1px solid var(--border); align-items:center; font-size:0.85rem; transition:background 0.15s ease;" onmouseover="this.style.background='var(--background)'" onmouseout="this.style.background='transparent'">
                    <!-- # -->
                    <div style="font-weight:700; color:var(--muted); font-size:0.8rem;"><?= $idx + 1 ?></div>

                    <!-- Buyer -->
                    <div>
                        <div style="font-weight:700; color:var(--text);"><?= e($pa['buyer_name'] ?? 'N/A') ?></div>
                        <div style="font-size:0.75rem; color:var(--muted); margin-top:0.1rem;"><?= e($pa['buyer_email'] ?? '') ?></div>
                    </div>

                    <!-- Item -->
                    <div style="display:flex; align-items:center; gap:0.6rem;">
                        <?php if ($addonImage): ?>
                            <img src="<?= $addonImage ?>" alt="" style="width:36px; height:36px; border-radius:8px; object-fit:cover; border:1px solid var(--border); flex-shrink:0;">
                        <?php else: ?>
                            <div style="width:36px; height:36px; border-radius:8px; background:rgba(13,148,136,0.1); display:flex; align-items:center; justify-content:center; font-size:1rem; flex-shrink:0;">🛍️</div>
                        <?php endif; ?>
                        <span style="font-weight:600;"><?= e($pa['addon_name'] ?? 'Unknown') ?></span>
                    </div>

                    <!-- Qty × Price -->
                    <div>
                        <span style="font-weight:700;"><?= (int)($pa['quantity'] ?? 1) ?></span> × <?= format_price($pa['unit_price'] ?? 0) ?>
                        <div style="font-size:0.72rem; color:var(--muted);">= <?= format_price($pa['total_price'] ?? 0) ?></div>
                    </div>

                    <!-- Date -->
                    <div style="font-size:0.8rem; color:var(--muted);">
                        <?= !empty($pa['created_at']) ? date('M j, Y', strtotime($pa['created_at'])) : '—' ?>
                        <div style="font-size:0.7rem;"><?= !empty($pa['created_at']) ? date('g:i A', strtotime($pa['created_at'])) : '' ?></div>
                    </div>

                    <!-- Status Badge -->
                    <div>
                        <span class="merch-status-badge" data-oa-id="<?= (int)$pa['id'] ?>" style="display:inline-block; padding:0.25rem 0.65rem; border-radius:999px; font-size:0.72rem; font-weight:800; background:<?= $sc['bg'] ?>; color:<?= $sc['color'] ?>;">
                            <?= $sc['label'] ?>
                        </span>
                        <?php if ($paStatus === 'fulfilled' && !empty($pa['redeemed_at'])): ?>
                            <div style="font-size:0.65rem; color:var(--muted); margin-top:0.2rem;"><?= date('M j, g:i A', strtotime($pa['redeemed_at'])) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Action -->
                    <div>
                        <?php if ($paStatus !== 'cancelled'): ?>
                        <button type="button"
                                class="btn-toggle-redeem"
                                data-oa-id="<?= (int)$pa['id'] ?>"
                                data-action="<?= $paStatus === 'fulfilled' ? 'unfulfill' : 'fulfill' ?>"
                                style="padding:0.35rem 0.8rem; border-radius:10px; font-size:0.75rem; font-weight:800; cursor:pointer; border:none; transition:all 0.15s ease;
                                <?= $paStatus === 'fulfilled'
                                    ? 'background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.25);'
                                    : 'background:#0d9488; color:#fff;' ?>">
                            <?= $paStatus === 'fulfilled' ? 'Undo Collection' : '✓ Mark Collected' ?>
                        </button>
                        <?php else: ?>
                        <span style="font-size:0.75rem; color:var(--muted); font-style:italic;">Cancelled</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Mobile card (shown on small screens via CSS) -->
                <div class="merch-buyer-card" data-status="<?= e($paStatus) ?>" data-buyer="<?= e(strtolower(($pa['buyer_name'] ?? '') . ' ' . ($pa['buyer_email'] ?? ''))) ?>" style="display:none; padding:1rem 1.25rem; border-bottom:1px solid var(--border);">
                    <div style="display:flex; align-items:flex-start; gap:0.75rem; margin-bottom:0.75rem;">
                        <?php if ($addonImage): ?>
                            <img src="<?= $addonImage ?>" alt="" style="width:44px; height:44px; border-radius:10px; object-fit:cover; border:1px solid var(--border); flex-shrink:0;">
                        <?php else: ?>
                            <div style="width:44px; height:44px; border-radius:10px; background:rgba(13,148,136,0.1); display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0;">🛍️</div>
                        <?php endif; ?>
                        <div style="flex:1; min-width:0;">
                            <div style="font-weight:800; font-size:0.9rem; color:var(--text);"><?= e($pa['addon_name'] ?? 'Unknown') ?></div>
                            <div style="font-size:0.8rem; color:var(--text); margin-top:0.15rem; font-weight:600;"><?= e($pa['buyer_name'] ?? 'N/A') ?></div>
                            <div style="font-size:0.72rem; color:var(--muted);"><?= e($pa['buyer_email'] ?? '') ?></div>
                        </div>
                        <span class="merch-status-badge" data-oa-id="<?= (int)$pa['id'] ?>" style="padding:0.2rem 0.55rem; border-radius:999px; font-size:0.68rem; font-weight:800; background:<?= $sc['bg'] ?>; color:<?= $sc['color'] ?>; flex-shrink:0; white-space:nowrap;">
                            <?= $sc['label'] ?>
                        </span>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:0.5rem 1.5rem; font-size:0.78rem; color:var(--muted); margin-bottom:0.6rem;">
                        <span><strong><?= (int)($pa['quantity'] ?? 1) ?></strong> × <?= format_price($pa['unit_price'] ?? 0) ?> = <strong><?= format_price($pa['total_price'] ?? 0) ?></strong></span>
                        <span><?= !empty($pa['created_at']) ? date('M j, Y g:i A', strtotime($pa['created_at'])) : '—' ?></span>
                    </div>
                    <?php if ($paStatus !== 'cancelled'): ?>
                    <button type="button"
                            class="btn-toggle-redeem"
                            data-oa-id="<?= (int)$pa['id'] ?>"
                            data-action="<?= $paStatus === 'fulfilled' ? 'unfulfill' : 'fulfill' ?>"
                            style="width:100%; padding:0.5rem; border-radius:10px; font-size:0.8rem; font-weight:800; cursor:pointer; border:none; transition:all 0.15s ease;
                            <?= $paStatus === 'fulfilled'
                                ? 'background:rgba(239,68,68,0.1); color:#ef4444; border:1px solid rgba(239,68,68,0.25);'
                                : 'background:#0d9488; color:#fff;' ?>">
                        <?= $paStatus === 'fulfilled' ? 'Undo Collection' : '✓ Mark Collected' ?>
                    </button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════════════════════════════════
         TAB 4: REVIEWS & ATTENDEE FEEDBACK
         ════════════════════════════════════════════════════════════════ -->
    <div class="mgmt-tab-panel <?= $currentTab === 'reviews' ? 'active' : '' ?>" id="tab-reviews">
        <section class="form-card" style="padding:1.5rem; border-radius:20px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem; padding-bottom:1rem; border-bottom:1px solid rgb(var(--muted) / 0.1);">
                <div>
                    <h3 style="margin:0; font-size:1.15rem; font-weight:800;">⭐ Attendee Ratings &amp; Feedback</h3>
                    <p style="margin:0.25rem 0 0; font-size:0.82rem; color:rgb(var(--muted));">Post-event feedback from verified ticket holders</p>
                </div>
                <?php if (!empty($reviews)): ?>
                    <div style="display:flex; align-items:center; gap:0.5rem; background:rgba(245,158,11,0.12); padding:0.45rem 0.95rem; border-radius:12px;">
                        <span style="font-size:1.25rem;">⭐</span>
                        <span style="font-size:1.15rem; font-weight:800; color:#d97706;"><?= number_format($avgRating ?? 0, 1) ?></span>
                        <span style="font-size:0.8rem; color:rgb(var(--muted));">/ 5.0 (<?= count($reviews) ?> reviews)</span>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($reviews)): ?>
                <div class="empty-state" style="text-align:center; padding:3rem 1.5rem; color:rgb(var(--muted));">
                    <span style="font-size:2.5rem; display:block; margin-bottom:0.5rem;">⭐</span>
                    <p style="font-weight:700; margin:0 0 0.25rem;">No reviews received yet.</p>
                    <span style="font-size:0.82rem;">
                        <?= $isCompleted ? 'Click "Request Reviews" in the top bar to email all attendees a feedback form.' : 'Once the event is marked completed, you can request ratings from attendees.' ?>
                    </span>
                </div>
            <?php else: ?>
                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:1rem;">
                    <?php foreach ($reviews as $rev): ?>
                        <div class="mgmt-review-card">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.5rem;">
                                <div>
                                    <strong style="font-size:0.92rem; color:rgb(var(--text));"><?= e($rev['attendee_name']) ?></strong>
                                    <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block;"><?= date('M d, Y', strtotime($rev['created_at'])) ?></span>
                                </div>
                                <div style="color:#f59e0b; font-size:0.95rem; letter-spacing:1px;">
                                    <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('☆', 5 - (int)$rev['rating']) ?>
                                </div>
                            </div>
                            <?php if (!empty($rev['comment'])): ?>
                                <p style="margin:0; font-size:0.85rem; color:rgb(var(--text)); line-height:1.45; font-style:italic;">
                                    "<?= e($rev['comment']) ?>"
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         TAB 5: CONTROLS & SINGLE DANGER ZONE
         ════════════════════════════════════════════════════════════════ -->
    <div class="mgmt-tab-panel <?= $currentTab === 'settings' ? 'active' : '' ?>" id="tab-settings">
        <div class="mgmt-grid-2col">
            <!-- Dedicated Flyer Page & Lifecycle Controls -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem;">
                <h3 style="margin:0 0 0.5rem; font-size:1.1rem; font-weight:800;">⚙️ Event Controls &amp; Flyer Mode</h3>
                <p style="margin:0 0 1.25rem; font-size:0.82rem; color:rgb(var(--muted));">Manage dedicated flyer ticket pages, event configuration, and links.</p>

                <div style="display:flex; flex-direction:column; gap:0.85rem;">
                    <!-- Dedicated Flyer Page Toggle Box -->
                    <div style="padding:1rem; background:<?= $isFlyerEnabled ? 'rgba(99,102,241,0.06)' : 'rgb(var(--text) / 0.02)' ?>; border-radius:14px; border:1.5px solid <?= $isFlyerEnabled ? 'rgba(99,102,241,0.3)' : 'rgb(var(--muted) / 0.12)' ?>;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; margin-bottom:0.65rem; flex-wrap:wrap;">
                            <div>
                                <div style="display:flex; align-items:center; gap:0.4rem;">
                                    <strong style="font-size:0.92rem; color:rgb(var(--text));">🎨 Dedicated Flyer Page</strong>
                                    <span style="font-size:0.72rem; font-weight:800; padding:0.15rem 0.5rem; border-radius:10px; <?= $isFlyerEnabled ? 'background:rgba(16,185,129,0.15); color:#059669;' : 'background:rgb(var(--muted) / 0.15); color:rgb(var(--muted));' ?>">
                                        <?= $isFlyerEnabled ? '● Active &amp; Live' : '○ Disabled' ?>
                                    </span>
                                </div>
                                <p style="margin:0.25rem 0 0; font-size:0.78rem; color:rgb(var(--muted)); line-height:1.4;">
                                    A cinematic artwork-background ticket booth with clean short URL, optimized for sharing directly on WhatsApp, Instagram, TikTok, and X.
                                </p>
                            </div>

                            <form method="POST" action="{{ route('host/event/management/' . $event->id . '/toggle-flyer') }}" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tab" value="settings">
                                <button type="submit" class="admin-action-btn <?= $isFlyerEnabled ? '' : 'primary' ?>" style="font-size:0.8rem; padding:0.4rem 0.85rem; border-radius:8px;">
                                    <?= $isFlyerEnabled ? 'Turn Off Flyer' : '⚡ Activate Flyer' ?>
                                </button>
                            </form>
                        </div>

                        <?php if ($isFlyerEnabled): ?>
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; background:rgba(0,0,0,0.15); padding:0.5rem 0.75rem; border-radius:10px; border:1px solid rgba(99,102,241,0.2); flex-wrap:wrap;">
                                <span style="font-size:0.8rem; font-family:monospace; color:#818cf8; word-break:break-all;">
                                    <?= e($flyerUrl) ?>
                                </span>
                                <div style="display:inline-flex; gap:0.35rem;">
                                    <a href="<?= e($flyerUrl) ?>" target="_blank" class="admin-action-btn" style="padding:0.25rem 0.6rem; font-size:0.75rem; border-radius:6px; text-decoration:none;">
                                        👁️ View
                                    </a>
                                    <button type="button" class="admin-action-btn" onclick="navigator.clipboard.writeText('<?= addslashes($flyerUrl) ?>'); showToast('📋 Dedicated flyer link copied!');" style="padding:0.25rem 0.6rem; font-size:0.75rem; border-radius:6px;">
                                        📋 Copy
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem; background:rgb(var(--text) / 0.02); border-radius:12px; border:1px solid rgb(var(--muted) / 0.1);">
                        <div>
                            <strong style="font-size:0.88rem; display:block;">Edit Event Configuration</strong>
                            <span style="font-size:0.75rem; color:rgb(var(--muted));">Update venue, tiers, pricing, and guest lineups</span>
                        </div>
                        <?php if (!$isCompleted): ?>
                            <a href="{{ route('host/event/edit/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none;">
                                ✏️ Edit
                            </a>
                        <?php else: ?>
                            <span style="font-size:0.78rem; color:rgb(var(--muted)); font-weight:700;">Locked</span>
                        <?php endif; ?>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem; background:rgb(var(--text) / 0.02); border-radius:12px; border:1px solid rgb(var(--muted) / 0.1);">
                        <div>
                            <strong style="font-size:0.88rem; display:block;">Promoter &amp; Referral Program</strong>
                            <span style="font-size:0.75rem; color:rgb(var(--muted));">Generate commission tracking links for promoters</span>
                        </div>
                        <a href="{{ route('host/event/referrals/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none;">
                            🔗 Promoters
                        </a>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem; background:rgb(var(--text) / 0.02); border-radius:12px; border:1px solid rgb(var(--muted) / 0.1);">
                        <div>
                            <strong style="font-size:0.88rem; display:block;">Activities &amp; Contests Studio</strong>
                            <span style="font-size:0.75rem; color:rgb(var(--muted));">Create polls, trivia games, and manage attendee engagement</span>
                        </div>
                        <a href="{{ route('host/event/activities/' . $event->id) }}" class="admin-action-btn" style="text-decoration:none; background:rgba(236,72,153,0.1); color:#ec4899; border-color:rgba(236,72,153,0.25);">
                            🎉 Activities
                        </a>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; padding:0.85rem; background:rgb(var(--text) / 0.02); border-radius:12px; border:1px solid rgb(var(--muted) / 0.1);">
                        <div>
                            <strong style="font-size:0.88rem; display:block;">Duplicate / Clone Event</strong>
                            <span style="font-size:0.75rem; color:rgb(var(--muted));">Create a new draft copy with all ticket tiers and guests</span>
                        </div>
                        <form method="POST" action="{{ route('host/event/duplicate/' . $event->id) }}" style="display:inline; margin:0;" onsubmit="return confirm('Duplicate this event? A new draft copy will be created with all ticket tiers and guests.');">
                            <?= csrf_field() ?>
                            <button type="submit" class="admin-action-btn" style="background:rgba(147,51,234,0.1); color:#9333ea; border-color:rgba(147,51,234,0.25); font-weight:700;">
                                📋 Clone Event
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- SINGLE DANGER ZONE (THE ONLY DELETE BUTTON ON THIS PAGE) -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem; border:1.5px solid rgba(239,68,68,0.25); background:linear-gradient(135deg, rgba(239,68,68,0.02) 0%, rgb(var(--card) / 1) 100%);">
                <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.5rem;">
                    <span style="font-size:1.2rem;">⚠️</span>
                    <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:#ef4444;">Danger Zone</h3>
                </div>
                <p style="margin:0 0 1rem; font-size:0.82rem; color:rgb(var(--muted)); line-height:1.45;">
                    Permanent actions for this event. Event deletion is only available when no paid ticket orders have been placed and the event is not completed.
                </p>

                <?php if ($canDelete): ?>
                    <div style="padding:1rem; background:rgba(239,68,68,0.06); border-radius:12px; border:1px dashed rgba(239,68,68,0.3);">
                        <strong style="font-size:0.88rem; color:#dc2626; display:block; margin-bottom:0.25rem;">Delete Event</strong>
                        <p style="margin:0 0 0.75rem; font-size:0.78rem; color:rgb(var(--muted));">Once deleted, event details, custom URLs, and draft tiers will be permanently removed.</p>
                        
                        <div style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center;">
                            <form method="POST" action="{{ route('host/event/delete/' . $event->id) }}" onsubmit="return confirm('⚠️ ARE YOU ABSOLUTELY SURE?\n\nThis will permanently delete this occurrence (<?= addslashes($event->name) ?>). This action cannot be undone.');">
                                <?= csrf_field() ?>
                                <button type="submit" class="admin-action-btn danger" style="padding:0.6rem 1.25rem; font-weight:800; border-radius:10px; cursor:pointer;">
                                    🗑️ Delete This Occurrence Only
                                </button>
                            </form>

                            <?php if (!empty($event->is_recurring) && !empty($event->recurrence_group_id)): ?>
                            <form method="POST" action="{{ route('host/event/delete/' . $event->id) }}" onsubmit="return confirm('⚠️ DANGER: DELETE ENTIRE SERIES?\n\nThis will permanently delete ALL occurrences in this recurring series. This action cannot be undone.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_series" value="1">
                                <button type="submit" class="admin-action-btn danger" style="background:#7f1d1d; border-color:#991b1b; padding:0.6rem 1.25rem; font-weight:800; border-radius:10px; cursor:pointer;" title="Delete all occurrences in this recurring series">
                                    💥 Delete Entire Recurring Series
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="padding:0.85rem 1rem; background:rgb(var(--muted) / 0.06); border-radius:12px; font-size:0.82rem; color:rgb(var(--muted)); line-height:1.45;">
                        🔒 <strong>Event Deletion Protected:</strong> This event cannot be deleted because 
                        <?= $isCompleted ? 'it has already been marked as completed.' : 'tickets have already been sold to registered attendees.' ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <?php if ($isDomainFeatureEnabled || $isAdmin): ?>
    <!-- ════════════════════════════════════════════════════════════════
         TAB 6: CUSTOM DOMAIN & API INTEGRATION (HEADLESS TICKETING)
         ════════════════════════════════════════════════════════════════ -->
    <div class="mgmt-tab-panel <?= $currentTab === 'api-embed' ? 'active' : '' ?>" id="tab-api-embed">

    <?php if (!$isDomainFeatureEnabled && $isAdmin): ?>
        <div style="background:rgba(239, 68, 68, 0.08); border:1px solid rgba(239,68,68,0.25); border-radius:14px; padding:0.95rem 1.25rem; margin-bottom:1.5rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
            <div style="display:flex; align-items:center; gap:0.6rem;">
                <span style="font-size:1.35rem;">🔒</span>
                <div>
                    <strong style="color:rgb(var(--text)); font-size:0.9rem; display:block;">Admin Preview Mode — Feature Currently Disabled for Hosts</strong>
                    <span style="color:rgb(var(--muted)); font-size:0.82rem;">Regular event hosts cannot see this tab or submit domain connection requests until enabled in Admin Settings.</span>
                </div>
            </div>
            <a href="{{ route('admin/settings') }}" class="admin-action-btn primary" style="background:#ef4444; border-color:#ef4444; text-decoration:none; padding:0.45rem 1rem; font-size:0.82rem; font-weight:700; border-radius:10px;">
                Manage in Settings →
            </a>
        </div>
    <?php endif; ?>

    <?php if ($isDomainActive): ?>
        <!-- ═══════════════════════════════════════════════════════════
             STATE A: ACTIVE & APPROVED INTEGRATION
             ═══════════════════════════════════════════════════════════ -->
        <div class="form-card" style="margin-bottom:1.5rem; padding:1.5rem; border-left:4px solid #10b981; background:linear-gradient(135deg, rgba(16,185,129,0.03) 0%, rgb(var(--card) / 1) 100%);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem;">
                <div>
                    <div style="display:inline-flex; align-items:center; gap:0.4rem; background:rgba(16,185,129,0.12); color:#059669; font-weight:800; font-size:0.75rem; padding:0.25rem 0.65rem; border-radius:999px; margin-bottom:0.5rem;">
                        <span>●</span> ACTIVE &amp; VERIFIED
                    </div>
                    <h3 style="margin:0 0 0.4rem; font-size:1.15rem; font-weight:800; display:flex; align-items:center; gap:0.5rem;">
                        <span>🌐</span> Custom Domain &amp; API Integration Active
                    </h3>
                    <p style="margin:0; font-size:0.85rem; color:rgb(var(--muted)); max-width:680px; line-height:1.5;">
                        Your integration is approved and live. Your custom domain <strong><?= e($domainRequest['requested_domain']) ?></strong> is active. You can use the drop-in embed widget or full headless REST API below.
                    </p>
                    <?php if (!empty($domainRequest['dns_cname_target'])): ?>
                        <div style="margin-top:0.6rem; font-size:0.78rem; color:rgb(var(--muted));">
                            DNS CNAME Target: <code style="background:rgb(var(--text) / 0.05); padding:0.15rem 0.4rem; border-radius:4px; font-weight:700;"><?= e($domainRequest['dns_cname_target']) ?></code>
                        </div>
                    <?php endif; ?>
                </div>
                <a href="<?= e($embedUrl) ?>" target="_blank" class="admin-action-btn primary" style="font-weight:700; padding:0.6rem 1.1rem;">
                    <span>↗️</span> Test Live Widget
                </a>
            </div>
        </div>

        <!-- 2-Column Integration Quick Setup -->
        <div class="mgmt-grid-2col" style="margin-bottom:1.5rem;">
            <!-- Option 1: Drop-In Embed Widget (Iframe) -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem;">
                <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.75rem;">
                    <span style="font-size:1.25rem;">📦</span>
                    <div>
                        <h4 style="margin:0; font-size:1rem; font-weight:800;">Option 1: Drop-In Embed Widget</h4>
                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Zero coding required • WordPress, Webflow, Wix, Squarespace</span>
                    </div>
                </div>
                <p style="font-size:0.82rem; color:rgb(var(--muted)); margin-bottom:1rem; line-height:1.45;">
                    Paste this snippet into any page on your website to display the complete responsive ticket checkout widget.
                </p>

                <div style="position:relative; margin-bottom:1rem;">
                    <pre style="background:rgb(var(--text) / 0.04); border:1px solid rgb(var(--muted) / 0.15); border-radius:10px; padding:0.85rem 1rem; font-size:0.78rem; overflow-x:auto; font-family:monospace; color:rgb(var(--text));"><code id="code-embed-iframe">&lt;iframe src="<?= e($embedUrl) ?>" width="100%" height="680" frameborder="0" style="border-radius:14px; max-width:520px; box-shadow:0 10px 30px rgba(0,0,0,0.08);" allow="payment"&gt;&lt;/iframe&gt;</code></pre>
                    <button type="button" class="admin-action-btn" onclick="copySnippet('code-embed-iframe', this)" style="position:absolute; top:0.5rem; right:0.5rem; padding:0.35rem 0.65rem; font-size:0.75rem;">
                        📋 Copy Code
                    </button>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.78rem; color:rgb(var(--muted));">
                    <span>Direct widget link:</span>
                    <a href="<?= e($embedUrl) ?>" target="_blank" style="color:rgb(var(--brand)); font-weight:700; text-decoration:none;">
                        <?= e($embedUrl) ?> ↗
                    </a>
                </div>
            </section>

            <!-- Option 2: Direct Purchase Link -->
            <section class="form-card" style="margin-bottom:0; padding:1.5rem;">
                <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.75rem;">
                    <span style="font-size:1.25rem;">🔗</span>
                    <div>
                        <h4 style="margin:0; font-size:1rem; font-weight:800;">Option 2: Direct Purchase Link</h4>
                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Use for social bios, landing page CTA buttons, or newsletter emails</span>
                    </div>
                </div>
                <p style="font-size:0.82rem; color:rgb(var(--muted)); margin-bottom:1rem; line-height:1.45;">
                    Add this link directly to your "Buy Tickets" button on your external domain.
                </p>

                <div style="position:relative; margin-bottom:1rem;">
                    <pre style="background:rgb(var(--text) / 0.04); border:1px solid rgb(var(--muted) / 0.15); border-radius:10px; padding:0.85rem 1rem; font-size:0.78rem; overflow-x:auto; font-family:monospace; color:rgb(var(--text));"><code id="code-direct-link"><?= e($webCheckoutUrl) ?></code></pre>
                    <button type="button" class="admin-action-btn" onclick="copySnippet('code-direct-link', this)" style="position:absolute; top:0.5rem; right:0.5rem; padding:0.35rem 0.65rem; font-size:0.75rem;">
                        📋 Copy Link
                    </button>
                </div>

                <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                    <a href="<?= e($webCheckoutUrl) ?>" target="_blank" class="admin-action-btn" style="font-size:0.8rem;">
                        👁️ Preview Checkout Page
                    </a>
                    <a href="<?= e($flyerUrl) ?>" target="_blank" class="admin-action-btn" style="font-size:0.8rem;">
                        🎨 Dedicated Flyer Page
                    </a>
                </div>
            </section>
        </div>

        <!-- Option 3: Full RESTful JSON API Reference -->
        <section class="form-card" style="padding:1.5rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem; flex-wrap:wrap; gap:0.5rem;">
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    <span style="font-size:1.25rem;">⚡</span>
                    <div>
                        <h4 style="margin:0; font-size:1rem; font-weight:800;">Option 3: Headless REST API (Custom Website Checkout)</h4>
                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Build your own custom checkout flow on your external domain • CORS Enabled</span>
                    </div>
                </div>
                <span class="mgmt-status-pill mgmt-pill--live" style="font-size:0.75rem;">CORS Allowed: *</span>
            </div>

            <!-- API Endpoints Table -->
            <div style="display:flex; flex-direction:column; gap:0.75rem; margin-bottom:1.5rem;">
                <!-- 1. GET Event Details -->
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1rem; background:rgb(var(--text) / 0.02); border:1px solid rgb(var(--muted) / 0.12); border-radius:10px; flex-wrap:wrap; gap:0.5rem;">
                    <div style="display:flex; align-items:center; gap:0.6rem;">
                        <span style="background:#0284c7; color:#fff; font-size:0.68rem; font-weight:800; padding:0.2rem 0.5rem; border-radius:6px;">GET</span>
                        <code style="font-size:0.82rem; font-weight:700; color:rgb(var(--text));"><?= e($apiEventUrl) ?></code>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Fetch event info &amp; ticket tiers</span>
                        <button type="button" class="admin-action-btn" onclick="navigator.clipboard.writeText('<?= addslashes($apiEventUrl) ?>'); alert('Copied GET endpoint URL!');" style="padding:0.25rem 0.55rem; font-size:0.72rem;">
                            Copy
                        </button>
                    </div>
                </div>

                <!-- 2. POST Checkout -->
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1rem; background:rgb(var(--text) / 0.02); border:1px solid rgb(var(--muted) / 0.12); border-radius:10px; flex-wrap:wrap; gap:0.5rem;">
                    <div style="display:flex; align-items:center; gap:0.6rem;">
                        <span style="background:#10b981; color:#fff; font-size:0.68rem; font-weight:800; padding:0.2rem 0.5rem; border-radius:6px;">POST</span>
                        <code style="font-size:0.82rem; font-weight:700; color:rgb(var(--text));"><?= e($apiCheckoutUrl) ?></code>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Initiate purchase (Free or Paystack)</span>
                        <button type="button" class="admin-action-btn" onclick="navigator.clipboard.writeText('<?= addslashes($apiCheckoutUrl) ?>'); alert('Copied POST checkout endpoint URL!');" style="padding:0.25rem 0.55rem; font-size:0.72rem;">
                            Copy
                        </button>
                    </div>
                </div>

                <!-- 3. POST Validate Promo -->
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1rem; background:rgb(var(--text) / 0.02); border:1px solid rgb(var(--muted) / 0.12); border-radius:10px; flex-wrap:wrap; gap:0.5rem;">
                    <div style="display:flex; align-items:center; gap:0.6rem;">
                        <span style="background:#8b5cf6; color:#fff; font-size:0.68rem; font-weight:800; padding:0.2rem 0.5rem; border-radius:6px;">POST</span>
                        <code style="font-size:0.82rem; font-weight:700; color:rgb(var(--text));"><?= e(url('api/v1/checkout/validate-promo')) ?></code>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Validate discount coupon</span>
                        <button type="button" class="admin-action-btn" onclick="navigator.clipboard.writeText('<?= addslashes(url('api/v1/checkout/validate-promo')) ?>'); alert('Copied promo endpoint URL!');" style="padding:0.25rem 0.55rem; font-size:0.72rem;">
                            Copy
                        </button>
                    </div>
                </div>

                <!-- 4. GET Verify Order -->
                <div style="display:flex; justify-content:space-between; align-items:center; padding:0.75rem 1rem; background:rgb(var(--text) / 0.02); border:1px solid rgb(var(--muted) / 0.12); border-radius:10px; flex-wrap:wrap; gap:0.5rem;">
                    <div style="display:flex; align-items:center; gap:0.6rem;">
                        <span style="background:#f59e0b; color:#fff; font-size:0.68rem; font-weight:800; padding:0.2rem 0.5rem; border-radius:6px;">GET</span>
                        <code style="font-size:0.82rem; font-weight:700; color:rgb(var(--text));"><?= e(url('api/v1/checkout/verify/{reference}')) ?></code>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Verify transaction &amp; retrieve ticket codes</span>
                        <button type="button" class="admin-action-btn" onclick="navigator.clipboard.writeText('<?= addslashes(url('api/v1/checkout/verify/{reference}')) ?>'); alert('Copied verify endpoint URL!');" style="padding:0.25rem 0.55rem; font-size:0.72rem;">
                            Copy
                        </button>
                    </div>
                </div>
            </div>

            <!-- Ready-to-Paste JavaScript Snippet -->
            <h5 style="margin:0 0 0.5rem; font-size:0.88rem; font-weight:800;">Copy-Paste JavaScript Snippet for Your External Website</h5>
            <p style="font-size:0.78rem; color:rgb(var(--muted)); margin-bottom:0.75rem;">
                Run this code in your external frontend to fetch available tickets and purchase with automatic redirect back to your domain:
            </p>

            <div style="position:relative;">
                <pre style="background:#0f172a; color:#f8fafc; border-radius:12px; padding:1.25rem; font-size:0.75rem; overflow-x:auto; line-height:1.55; font-family:monospace;"><code id="code-js-example">// 1. Fetch available tickets from your external website
const eventData = await fetch('<?= e($apiEventUrl) ?>').then(r =&gt; r.json());
console.log('Available tiers:', eventData.tickets);

// 2. Buy tickets from your website (e.g. 2 tickets of first tier)
const tierId = eventData.tickets[0].id;
const response = await fetch('<?= e($apiCheckoutUrl) ?>', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    name: 'Attendee Name',
    email: 'attendee@example.com',
    tickets: { [tierId]: 2 },
    // Where customer returns on YOUR domain after payment:
    callback_url: window.location.origin + '/tickets/thank-you'
  })
});

const result = await response.json();
if (result.success &amp;&amp; result.authorization_url) {
  // Redirect customer to secure payment:
  window.location.href = result.authorization_url;
} else if (result.success &amp;&amp; result.is_free) {
  alert('Free tickets issued! Reference: ' + result.reference);
}</code></pre>
                <button type="button" class="admin-action-btn primary" onclick="copySnippet('code-js-example', this)" style="position:absolute; top:0.75rem; right:0.75rem; padding:0.4rem 0.8rem; font-size:0.75rem; font-weight:700;">
                    📋 Copy JS Code
                </button>
            </div>
        </section>

    <?php elseif ($isDomainPending): ?>
        <!-- ═══════════════════════════════════════════════════════════
             STATE B: PENDING ADMIN APPROVAL & SETUP
             ═══════════════════════════════════════════════════════════ -->
        <div class="form-card" style="margin-bottom:1.5rem; padding:2rem; text-align:center;">
            <div style="width:64px; height:64px; background:rgba(245,158,11,0.12); color:#d97706; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:2rem; margin-bottom:1rem;">
                ⏳
            </div>
            <h3 style="margin:0 0 0.5rem; font-size:1.25rem; font-weight:800;">
                Custom Domain Request Under Review
            </h3>
            <p style="margin:0 auto 1.5rem; font-size:0.88rem; color:rgb(var(--muted)); max-width:560px; line-height:1.55;">
                Your request to connect <strong><?= e($domainRequest['requested_domain']) ?></strong> has been received. Our engineering and administration team is verifying DNS availability and provisioning your integration.
            </p>

            <?php if ($domainRequest['payment_status'] !== 'paid'): ?>
                <!-- Unpaid Fee Payment Action Card -->
                <div style="max-width:540px; margin:0 auto 1.5rem; background:linear-gradient(135deg, rgba(245,158,11,0.08) 0%, rgb(var(--card) / 1) 100%); border:1.5px solid rgba(245,158,11,0.35); border-radius:14px; padding:1.5rem; text-align:center;">
                    <div style="display:inline-flex; align-items:center; gap:0.4rem; background:rgba(245,158,11,0.15); color:#d97706; font-size:0.75rem; font-weight:800; padding:0.25rem 0.65rem; border-radius:999px; margin-bottom:0.6rem;">
                        💳 PAYMENT PENDING
                    </div>
                    <h4 style="margin:0 0 0.4rem; font-size:1.05rem; font-weight:800; color:rgb(var(--text));">
                        Pay Activation Fee to Expedite Review
                    </h4>
                    <p style="margin:0 0 1.25rem; font-size:0.84rem; color:rgb(var(--muted)); line-height:1.45;">
                        Complete the one-time activation fee of <strong><?= get_currency_symbol() . number_format((float)$domainRequest['fee_amount'], 2) ?></strong> via Paystack to speed up your DNS provisioning and approval.
                    </p>
                    <form method="POST" action="{{ route('host/event/domain-request/' . $domainRequest['id'] . '/pay') }}">
                        <?= csrf_field() ?>
                        <button type="submit" class="admin-action-btn primary" style="padding:0.8rem 2rem; font-weight:800; font-size:1rem; border-radius:12px; box-shadow:0 6px 20px rgba(16,138,85,0.25); display:inline-flex; align-items:center; gap:0.5rem; cursor:pointer;">
                            <span>🔒</span> Pay <?= get_currency_symbol() . number_format((float)$domainRequest['fee_amount'], 2) ?> with Paystack
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <div style="max-width:540px; margin:0 auto 1.5rem; background:rgb(var(--text) / 0.02); border:1px solid rgb(var(--muted) / 0.14); border-radius:14px; padding:1.25rem; text-align:left;">
                <div style="display:flex; justify-content:space-between; padding:0.4rem 0; font-size:0.84rem; border-bottom:1px solid rgb(var(--muted) / 0.08);">
                    <span style="color:rgb(var(--muted));">Requested Domain:</span>
                    <strong style="color:rgb(var(--text)); font-family:monospace;"><?= e($domainRequest['requested_domain']) ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; padding:0.4rem 0; font-size:0.84rem; border-bottom:1px solid rgb(var(--muted) / 0.08);">
                    <span style="color:rgb(var(--muted));">Integration Mode:</span>
                    <span style="text-transform:capitalize; font-weight:600;"><?= e(str_replace('_', ' ', $domainRequest['integration_type'])) ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; padding:0.4rem 0; font-size:0.84rem; border-bottom:1px solid rgb(var(--muted) / 0.08);">
                    <span style="color:rgb(var(--muted));">Setup Fee:</span>
                    <strong><?= get_currency_symbol() . number_format((float)$domainRequest['fee_amount'], 2) ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; padding:0.4rem 0; font-size:0.84rem; border-bottom:1px solid rgb(var(--muted) / 0.08);">
                    <span style="color:rgb(var(--muted));">Payment Status:</span>
                    <span style="font-weight:700; color:<?= $domainRequest['payment_status'] === 'paid' ? '#10b981' : '#f59e0b' ?>;">
                        <?= $domainRequest['payment_status'] === 'paid' ? '✓ Paid & Confirmed' : '⏳ Awaiting Payment' ?>
                    </span>
                </div>
                <div style="display:flex; justify-content:space-between; padding:0.4rem 0; font-size:0.84rem;">
                    <span style="color:rgb(var(--muted));">Submitted:</span>
                    <span><?= date('M d, Y • g:i A', strtotime($domainRequest['created_at'])) ?></span>
                </div>
            </div>

            <div style="max-width:540px; margin:0 auto; padding:1rem; background:rgba(2,132,199,0.06); border:1px solid rgba(2,132,199,0.2); border-radius:12px; font-size:0.82rem; color:rgb(var(--text)); text-align:left; line-height:1.5;">
                💡 <strong>DNS Pointing Guide:</strong>
                <ul style="margin:0.5rem 0 0 1.25rem; padding:0; font-size:0.8rem; color:rgb(var(--muted));">
                    <li><strong>For Subdomain (e.g. <code>tickets.mainland.com</code>):</strong> Add a <code>CNAME</code> record in your DNS manager pointing <code>tickets</code> to <code>cname.eventlyy.com</code> (or <code><?= e($_SERVER['HTTP_HOST'] ?? 'eventlyy.test') ?></code>).</li>
                    <li><strong>For Root/Apex Domain (e.g. <code>mainland.com</code> or <code>www.mainland.com</code>):</strong> Point an <code>A</code> record to our server IP or point <code>www</code> via <code>CNAME</code>.</li>
                </ul>
            </div>
        </div>

    <?php else: ?>
        <!-- ═══════════════════════════════════════════════════════════
             STATE C: UPGRADE / REQUEST CUSTOM DOMAIN & API ACCESS
             ═══════════════════════════════════════════════════════════ -->
        <?php if ($isDomainRejected): ?>
            <div style="padding:1rem 1.25rem; background:rgba(239,68,68,0.08); border:1.5px solid rgba(239,68,68,0.25); border-radius:12px; margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.75rem;">
                <span style="font-size:1.4rem;">⚠️</span>
                <div>
                    <strong style="color:#ef4444; font-size:0.92rem; display:block; margin-bottom:0.2rem;">Previous Request Declined</strong>
                    <p style="margin:0; font-size:0.82rem; color:rgb(var(--muted)); line-height:1.45;">
                        Your previous request for <code><?= e($domainRequest['requested_domain'] ?? '') ?></code> was declined. 
                        <?php if (!empty($domainRequest['admin_notes'])): ?>
                            Reason: <em>"<?= e($domainRequest['admin_notes']) ?>"</em>.
                        <?php endif; ?>
                        You may review your details and submit a new request below.
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Feature Presentation Banner -->
        <div class="form-card" style="margin-bottom:1.5rem; padding:2rem; border-left:4px solid rgb(var(--brand)); background:linear-gradient(135deg, rgb(var(--brand) / 0.03) 0%, rgb(var(--card) / 1) 100%);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1.25rem;">
                <div style="flex:1; min-width:280px;">
                    <div style="display:inline-flex; align-items:center; gap:0.4rem; background:rgb(var(--brand) / 0.12); color:rgb(var(--brand)); font-weight:800; font-size:0.75rem; padding:0.25rem 0.65rem; border-radius:999px; margin-bottom:0.6rem;">
                        ⭐ PREMIUM HOST ADD-ON
                    </div>
                    <h3 style="margin:0 0 0.5rem; font-size:1.3rem; font-weight:800;">
                        Sell Tickets Under Your Own Domain &amp; Headless API
                    </h3>
                    <p style="margin:0; font-size:0.88rem; color:rgb(var(--muted)); line-height:1.55; max-width:640px;">
                        Connect your custom domain (e.g. <code>mainland.com</code>, <code>www.mainland.com</code>, or <code>tickets.mainland.com</code>) or external website (WordPress, Webflow, React, Vue, Next.js). Provide a 100% white-label ticket experience with automatic Paystack checkout and return redirects back to your domain.
                    </p>
                </div>
                <div style="text-align:right; min-width:180px;">
                    <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block; text-transform:uppercase; font-weight:700;">One-Time Activation Fee</span>
                    <div style="font-size:1.6rem; font-weight:900; color:rgb(var(--brand)); line-height:1.2;">
                        <?= get_currency_symbol() . number_format($domainFee, 2) ?>
                    </div>
                    <span style="font-size:0.75rem; color:rgb(var(--muted));">Per event domain setup</span>
                </div>
            </div>

            <!-- Value Proposition Highlights -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem; margin-top:1.5rem; padding-top:1.5rem; border-top:1px solid rgb(var(--muted) / 0.12);">
                <div style="display:flex; gap:0.65rem; align-items:flex-start;">
                    <span style="font-size:1.25rem;">🌐</span>
                    <div>
                        <strong style="font-size:0.86rem; display:block; color:rgb(var(--text));">Root Domain or Subdomain</strong>
                        <span style="font-size:0.78rem; color:rgb(var(--muted));">Use <code>mainland.com</code>, <code>www.mainland.com</code>, or <code>tickets.mainland.com</code></span>
                    </div>
                </div>
                <div style="display:flex; gap:0.65rem; align-items:flex-start;">
                    <span style="font-size:1.25rem;">📦</span>
                    <div>
                        <strong style="font-size:0.86rem; display:block; color:rgb(var(--text));">Drop-In Embed Widget</strong>
                        <span style="font-size:0.78rem; color:rgb(var(--muted));">1-line iframe checkout for WordPress, Webflow, and Squarespace</span>
                    </div>
                </div>
                <div style="display:flex; gap:0.65rem; align-items:flex-start;">
                    <span style="font-size:1.25rem;">⚡</span>
                    <div>
                        <strong style="font-size:0.86rem; display:block; color:rgb(var(--text));">Headless REST API</strong>
                        <span style="font-size:0.78rem; color:rgb(var(--muted));">Full JSON API endpoints with CORS enabled for custom apps</span>
                    </div>
                </div>
                <div style="display:flex; gap:0.65rem; align-items:flex-start;">
                    <span style="font-size:1.25rem;">🔄</span>
                    <div>
                        <strong style="font-size:0.86rem; display:block; color:rgb(var(--text));">White-Label Redirects</strong>
                        <span style="font-size:0.78rem; color:rgb(var(--muted));">Buyers return to your own custom thank-you page after payment</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Request Submission Form -->
        <section class="form-card" style="padding:1.75rem;">
            <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1.25rem;">
                <span style="font-size:1.3rem;">📝</span>
                <div>
                    <h4 style="margin:0; font-size:1.05rem; font-weight:800;">Request Custom Domain &amp; API Activation</h4>
                    <span style="font-size:0.78rem; color:rgb(var(--muted));">Submit your website details. Both root domains and subdomains are supported.</span>
                </div>
            </div>

            <form method="POST" action="{{ route('host/event/management/' . $event->id . '/request-domain') }}">
                <?= csrf_field() ?>

                <div class="mgmt-grid-2col" style="margin-bottom:1.25rem;">
                    <div>
                        <label for="req-domain" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:0.4rem; color:rgb(var(--text));">
                            Your Website Domain or Subdomain *
                        </label>
                        <input type="text" id="req-domain" name="requested_domain" required placeholder="e.g. tickets.mainland.com or www.mainland.com or mainland.com" 
                               style="width:100%; padding:0.75rem 1rem; border:1.5px solid rgb(var(--muted) / 0.25); border-radius:10px; font-size:0.9rem; background:rgb(var(--card)); color:rgb(var(--text)); outline:none;" />
                        <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block; margin-top:0.35rem;">
                            Supports both root domains (<code>mainland.com</code> / <code>www.mainland.com</code>) and subdomains (<code>tickets.mainland.com</code>).
                        </span>
                    </div>

                    <div>
                        <label for="req-type" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:0.4rem; color:rgb(var(--text));">
                            Integration Mode
                        </label>
                        <select id="req-type" name="integration_type" 
                                style="width:100%; padding:0.75rem 2.6rem 0.75rem 1rem; border:1.5px solid rgb(var(--muted) / 0.25); border-radius:10px; font-size:0.9rem; background-color:rgb(var(--card)); color:rgb(var(--text)); outline:none;">
                            <option value="both">Both: Custom Domain + Headless REST API (Recommended)</option>
                            <option value="custom_domain">Custom Domain / Embed Widget Only</option>
                            <option value="api_access">Headless REST API Only</option>
                        </select>
                        <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block; margin-top:0.35rem;">
                            Select the tools you or your developer will use.
                        </span>
                    </div>
                </div>

                <div style="margin-bottom:1.25rem;">
                    <label for="req-notes" style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:0.4rem; color:rgb(var(--text));">
                        Additional Notes or Developer Details (Optional)
                    </label>
                    <textarea id="req-notes" name="host_notes" rows="3" placeholder="e.g. We are building our frontend on Next.js / WordPress / Webflow. Host contact details..." 
                              style="width:100%; padding:0.75rem 1rem; border:1.5px solid rgb(var(--muted) / 0.25); border-radius:10px; font-size:0.88rem; background:rgb(var(--card)); color:rgb(var(--text)); outline:none; resize:vertical; font-family:inherit;"></textarea>
                </div>

                <!-- Immediate Paystack Payment Option -->
                <div style="margin-bottom:1.5rem; padding:1rem; background:rgb(var(--brand) / 0.05); border:1px solid rgb(var(--brand) / 0.2); border-radius:10px;">
                    <label style="display:flex; align-items:center; gap:0.65rem; cursor:pointer; font-size:0.88rem; font-weight:700; color:rgb(var(--text)); margin:0;">
                        <input type="checkbox" name="pay_now" value="1" checked style="width:18px; height:18px; accent-color:rgb(var(--brand)); cursor:pointer;" />
                        <span>🔒 Pay <?= get_currency_symbol() . number_format($domainFee, 2) ?> activation fee now with Paystack</span>
                    </label>
                    <span style="font-size:0.75rem; color:rgb(var(--muted)); display:block; margin-left:2rem; margin-top:0.25rem;">
                        You will be securely redirected to Paystack. If unchecked, you can submit the request first and pay later.
                    </span>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding-top:1rem; border-top:1px solid rgb(var(--muted) / 0.12);">
                    <div style="font-size:0.82rem; color:rgb(var(--muted));">
                        <span>Setup Fee: <strong><?= get_currency_symbol() . number_format($domainFee, 2) ?></strong></span>
                    </div>
                    <button type="submit" class="admin-action-btn primary" style="padding:0.75rem 1.75rem; font-weight:800; font-size:0.95rem; border-radius:10px; box-shadow:0 4px 15px rgba(16,138,85,0.25);">
                        🚀 Submit &amp; Continue
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    </div>
    <?php endif; ?>

</div>

<!-- ════════════════════════════════════════════════════════════════
     5. MODAL (USED FOR MANUAL TICKET ISSUANCE & CONFIRMATIONS)
     ════════════════════════════════════════════════════════════════ -->
<div id="modal-backdrop" class="modal-backdrop hidden" aria-hidden="true">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="modal-title">Modal Title</h3>
            <button type="button" id="modal-close" class="btn-link" aria-label="Close modal" style="font-size:1.4rem;line-height:1;padding:0;">✕</button>
        </div>
        <div class="modal-body" id="modal-body"></div>
        <div class="modal-actions">
            <button type="button" id="modal-cancel" class="admin-action-btn">Cancel</button>
            <button type="button" id="modal-confirm" class="admin-action-btn primary">Confirm</button>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════════
     6. EXECUTIVE HOST TICKET DETAIL MODAL (BOARDING PASS ARCHITECTURE)
     ════════════════════════════════════════════════════════════════ -->
<div id="host-ticket-modal-overlay" class="htd-modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="htm-ticket-id">
    <div class="htd-modal-container">
        
        <!-- Modal Top Bar -->
        <div class="htd-m-head">
            <div class="htd-m-head-left">
                <span class="htd-pill htd-pill--brand">🎟️ Attendee Pass</span>
                <span id="htm-status-pill" class="htd-pill htd-pill--success">✓ Gate Admitted</span>
                <span id="htm-comp-pill" class="htd-pill htd-pill--indigo hidden">🏷️ Comped</span>
            </div>
            <div class="htd-m-head-right">
                <a id="htm-external-link" href="#" target="_blank" class="htd-btn htd-btn--subtle" title="Open full pass in new tab">
                    <span>↗</span> Full Page
                </a>
                <button type="button" id="htm-close-btn" class="htd-m-close-btn" aria-label="Close ticket modal">&times;</button>
            </div>
        </div>

        <!-- Loading spinner -->
        <div id="htm-loading" class="htd-m-loading">
            <div class="htd-spinner"></div>
            <span>Fetching ticket pass details...</span>
        </div>

        <!-- Loaded Content: Boarding Pass Architecture -->
        <div id="htm-content" class="htd-m-content hidden">
            
            <div class="htd-m-pass">
                
                <!-- Left: Ticket Voucher -->
                <div class="htd-m-voucher">
                    
                    <div class="htd-m-event-header">
                        <span class="htd-kicker">Event &amp; Venue</span>
                        <h3 id="htm-event-name" class="htd-m-event-title">-</h3>
                        <p id="htm-event-meta" class="htd-m-event-meta">-</p>
                    </div>

                    <!-- Attendee Profile Block -->
                    <div class="htd-m-attendee">
                        <div id="htm-avatar" class="htd-avatar">A</div>
                        <div class="htd-m-attendee-info">
                            <span class="htd-kicker">Attendee Details</span>
                            <h4 id="htm-attendee-name" class="htd-m-attendee-name">-</h4>
                            <div class="htd-contact-links">
                                <a id="htm-attendee-email" href="#" class="htd-link">-</a>
                                <span class="htd-bullet">&bull;</span>
                                <span id="htm-user-tier" class="htd-user-tier">Guest Attendee</span>
                            </div>
                        </div>
                    </div>

                    <!-- 4-Tile Bento Grid -->
                    <div class="htd-metrics-bento">
                        <div class="htd-metric-box">
                            <span class="htd-metric-lbl">Ticket Tier</span>
                            <div id="htm-tier" class="htd-metric-val">-</div>
                            <span class="htd-metric-sub">Admit 1 Guest</span>
                        </div>
                        <div class="htd-metric-box">
                            <span class="htd-metric-lbl">Price Paid</span>
                            <div id="htm-price" class="htd-metric-val htd-text-success">-</div>
                            <span id="htm-price-sub" class="htd-metric-sub">Verified Payment</span>
                        </div>
                        <div class="htd-metric-box">
                            <span class="htd-metric-lbl">Ticket Code</span>
                            <div class="htd-metric-val htd-mono htd-copy-val" id="htm-copy-code" title="Click to copy code">
                                <span id="htm-code-val">-</span>
                                <button type="button" class="htd-copy-icon">📋</button>
                            </div>
                            <span id="htm-copy-feedback" class="htd-metric-sub">1-click copy code</span>
                        </div>
                        <div class="htd-metric-box">
                            <span class="htd-metric-lbl">Order Date</span>
                            <div id="htm-order-date" class="htd-metric-val" style="font-size:0.95rem;">-</div>
                            <span id="htm-order-time" class="htd-metric-sub">-</span>
                        </div>
                    </div>

                    <!-- Gate Status Strip -->
                    <div id="htm-gate-strip" class="htd-security-bar">
                        <div class="htd-sec-item">
                            <span id="htm-gate-icon">🚪</span>
                            <div>
                                <strong id="htm-gate-title">Gate Admission:</strong>
                                <span id="htm-gate-desc">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Merchandise & Add-ons Strip (shown if attendee bought addons) -->
                    <div id="htm-addons-strip" class="htd-security-bar" style="display:none; margin-top:0.75rem; border-color:rgba(13,148,136,0.3); background:rgba(13,148,136,0.06);">
                        <div class="htd-sec-item" style="width:100%;">
                            <span style="font-size:1.2rem;">🛍️</span>
                            <div style="flex:1;">
                                <strong style="color:#0d9488;">Purchased Merchandise &amp; Add-Ons:</strong>
                                <div id="htm-addons-list" style="margin-top:4px; font-size:0.82rem; color:rgb(var(--text));"></div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Perforation Divider -->
                <div class="htd-perforation" aria-hidden="true">
                    <div class="htd-scallop top"></div>
                    <div class="htd-perf-line"></div>
                    <div class="htd-scallop bottom"></div>
                </div>

                <!-- Right: Tear-off Stub & Action Controls -->
                <div class="htd-m-stub">
                    <div class="htd-stub-head">
                        <span class="htd-stub-badge">Pass QR Code</span>
                        <span id="htm-stub-tag" class="htd-stub-tag">PASS</span>
                    </div>

                    <div class="htd-qr-container">
                        <div class="htd-qr-box" id="htm-qr-box">
                            <img id="htm-qr-img" src="" alt="QR Pass" width="135" height="135" />
                        </div>
                        <div id="htm-qr-locked-box" style="display:none; width:135px; height:135px; background:rgba(99,102,241,0.06); border:2px dashed rgba(99,102,241,0.3); border-radius:12px; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:0.5rem; box-sizing:border-box;">
                            <span style="font-size:1.8rem; line-height:1; margin-bottom:0.25rem;">🔒</span>
                            <strong style="color:#6366f1; font-size:0.75rem; line-height:1.2;">Pass Locked</strong>
                            <small style="color:rgb(var(--muted)); font-size:0.65rem; margin-top:2px;">Incomplete Plan</small>
                        </div>
                        <span class="htd-qr-note" id="htm-qr-note">Scan with Scanner</span>
                    </div>

                    <!-- Actions Stack -->
                    <div class="htd-controls-stack">
                        <button type="button" id="htm-btn-toggle-checkin" class="htd-action-btn htd-btn--primary">
                            <span>🎟️</span> Check In Attendee
                        </button>
                        <a id="htm-btn-send-whatsapp" href="#" target="_blank" rel="noopener" class="htd-action-btn" style="background:#25D366; color:#ffffff; font-weight:700; text-decoration:none; display:none; align-items:center; justify-content:center; gap:0.45rem;">
                            <span>💬</span> Deliver Pass to WhatsApp
                        </a>
                        <button type="button" id="htm-btn-resend-email" class="htd-action-btn htd-btn--indigo">
                            <span>✉️</span> Resend Ticket Email
                        </button>
                        <button type="button" id="htm-btn-refund" class="htd-action-btn htd-btn--danger">
                            <span>💸</span> Refund Ticket
                        </button>
                    </div>

                    <div class="htd-stub-foot">
                        <span id="htm-stub-footer-id" class="htd-mono">ID: -</span>
                    </div>
                </div>

            </div>

        </div>

    </div>
</div>

<!-- Template: Issue Ticket Form -->
<template id="manual-ticket-modal-template">
    <form id="manual-ticket-form" method="POST" action="{{ route('host/event/management/' . ($event->id ?? '')) }}">
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="attendees">
        <p style="font-size:0.82rem; color:#64748b; margin:0 0 1rem; padding:0.65rem 0.85rem; background:rgba(16, 185, 129, 0.08); border:1px solid rgba(16, 185, 129, 0.2); border-radius:10px; line-height:1.45;">
            🏷️ This ticket will be marked as <strong style="color:#10b981;">Issued by Host</strong> and will provide instant door QR admission.
        </p>
        <label style="display:block; margin-bottom:0.75rem; font-size:0.85rem; font-weight:700;">Attendee Full Name
            <input type="text" name="attendee_name" required placeholder="Jane Doe" autocomplete="name" style="width:100%; padding:0.55rem 0.75rem; border:1px solid rgb(var(--muted) / 0.2); border-radius:8px; margin-top:0.25rem; box-sizing:border-box;">
        </label>
        <label style="display:block; margin-bottom:0.75rem; font-size:0.85rem; font-weight:700;">Attendee Email Address
            <input type="email" name="attendee_email" required placeholder="attendee@example.com" autocomplete="email" style="width:100%; padding:0.55rem 0.75rem; border:1px solid rgb(var(--muted) / 0.2); border-radius:8px; margin-top:0.25rem; box-sizing:border-box;">
        </label>
        <label style="display:block; margin-bottom:0.75rem; font-size:0.85rem; font-weight:700;">Select Ticket Tier
            <select name="ticket_type" required style="width:100%; padding:0.55rem 2.6rem 0.55rem 0.75rem; border:1px solid rgb(var(--muted) / 0.2); border-radius:8px; margin-top:0.25rem; box-sizing:border-box; background-color:rgb(var(--card)); color:rgb(var(--text));">
                <option value="">Select tier…</option>
                <?php foreach($ticketTypes as $tt): 
                    $optPrice = ((float)$tt['price'] > 0) ? format_price($tt['price']) : 'Free';
                ?>
                    <option value="<?= e($tt['name']) ?>"><?= e($tt['name']) ?> (<?= $optPrice ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label style="display:block; margin-bottom:0.5rem; font-size:0.85rem; font-weight:700;">Issuance Type
            <select name="payment_status" style="width:100%; padding:0.55rem 2.6rem 0.55rem 0.75rem; border:1px solid rgb(var(--muted) / 0.2); border-radius:8px; margin-top:0.25rem; box-sizing:border-box; background-color:rgb(var(--card)); color:rgb(var(--text));">
                <option value="Comped">Complimentary (Free Admission)</option>
                <option value="Paid">Offline Cash Payment (Mark Paid)</option>
            </select>
        </label>
    </form>
</template>

<!-- ════════════════════════════════════════════════════════════════
     7. EVENT DAY ALERT & GATE BROADCAST MODAL
     ════════════════════════════════════════════════════════════════ -->
<div id="eda-modal-overlay" class="htd-modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="eda-modal-title">
    <div class="htd-modal-container" style="max-width: 600px; padding: 1.75rem; border-radius: 20px; background:rgb(var(--card)); box-shadow:0 25px 60px -10px rgba(0,0,0,0.4);">
        
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1.25rem;">
            <div>
                <div style="display:inline-flex; align-items:center; gap:0.4rem; padding:0.25rem 0.65rem; border-radius:999px; background:rgba(37,211,102,0.12); color:#16a34a; font-size:0.75rem; font-weight:700; margin-bottom:0.45rem;">
                    <span>📢</span> Live Attendee Broadcast
                </div>
                <h3 id="eda-modal-title" style="margin:0; font-size:1.25rem; font-weight:800; color:rgb(var(--text));">Event Day Alert &amp; Pass Delivery</h3>
                <p style="margin:0.25rem 0 0; font-size:0.83rem; color:rgb(var(--muted));">Send real-time gate instructions, schedule reminders, and mobile passes directly to attendees.</p>
            </div>
            <button type="button" id="eda-close-btn" style="background:transparent; border:none; font-size:1.6rem; color:rgb(var(--muted)); cursor:pointer; line-height:1; padding:0.2rem 0.4rem;" aria-label="Close modal">&times;</button>
        </div>

        <form id="eda-broadcast-form" method="POST" action="{{ route('host/event/management/' . $event->id . '/send-event-day-alert') }}">
            <?= csrf_field() ?>

            <!-- Alert Preset -->
            <div style="margin-bottom:1rem;">
                <label for="eda-alert-type" style="display:block; font-size:0.84rem; font-weight:700; color:rgb(var(--text)); margin-bottom:0.35rem;">
                    Select Alert Template
                </label>
                <select name="alert_type" id="eda-alert-type" style="width:100%; padding:0.65rem 0.85rem; border:1px solid rgb(var(--muted) / 0.25); border-radius:10px; background-color:rgb(var(--card)); color:rgb(var(--text)); font-size:0.88rem; font-weight:600; cursor:pointer;">
                    <option value="gates_open">🚪 Gates Open Now (Entry Check-in Active)</option>
                    <option value="reminder_2h">⏳ 2 Hours to Kickoff / Doors Open</option>
                    <option value="parking">🚗 Parking, Directions &amp; Arrival Advisory</option>
                    <option value="schedule">📍 Schedule, Timetable &amp; Stage Updates</option>
                    <option value="custom">📢 Custom Announcement (Host Message)</option>
                </select>
            </div>

            <!-- Custom Message -->
            <div style="margin-bottom:1rem;">
                <label for="eda-custom-msg" style="display:flex; justify-content:space-between; align-items:center; font-size:0.84rem; font-weight:700; color:rgb(var(--text)); margin-bottom:0.35rem;">
                    <span>Message Notes / Instructions</span>
                    <span style="font-size:0.75rem; color:rgb(var(--muted)); font-weight:500;">(Appended to alert)</span>
                </label>
                <textarea name="custom_message" id="eda-custom-msg" rows="3" placeholder="e.g. Please use Gate B on North Entrance. Parking lot is 80% full, follow security signs..." style="width:100%; padding:0.65rem 0.85rem; border:1px solid rgb(var(--muted) / 0.25); border-radius:10px; background-color:rgb(var(--card)); color:rgb(var(--text)); font-size:0.85rem; line-height:1.45; box-sizing:border-box; font-family:inherit;"></textarea>
            </div>

            <!-- Live Message Preview Box -->
            <div style="margin-bottom:1.15rem; background:rgba(37,211,102,0.06); border:1px solid rgba(37,211,102,0.22); border-radius:12px; padding:0.85rem 1rem;">
                <div style="display:flex; align-items:center; gap:0.4rem; font-size:0.75rem; font-weight:800; color:#16a34a; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.4rem;">
                    <span>💬</span> WhatsApp &amp; Email Preview
                </div>
                <div id="eda-preview-text" style="font-size:0.82rem; color:rgb(var(--text)); line-height:1.5; white-space:pre-wrap; word-break:break-word;">
                </div>
            </div>

            <!-- Channels -->
            <div style="margin-bottom:1.25rem;">
                <label style="display:block; font-size:0.84rem; font-weight:700; color:rgb(var(--text)); margin-bottom:0.5rem;">
                    Delivery Channels
                </label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                    <label style="display:flex; align-items:center; gap:0.55rem; padding:0.6rem 0.8rem; border:1px solid rgba(37,211,102,0.3); background:rgba(37,211,102,0.06); border-radius:10px; cursor:pointer; font-size:0.84rem; font-weight:700; color:rgb(var(--text));">
                        <input type="checkbox" name="channels[]" value="whatsapp" checked style="accent-color:#25d366; width:17px; height:17px;">
                        <span>💬 WhatsApp Pass</span>
                    </label>
                    <label style="display:flex; align-items:center; gap:0.55rem; padding:0.6rem 0.8rem; border:1px solid rgba(99,102,241,0.3); background:rgba(99,102,241,0.06); border-radius:10px; cursor:pointer; font-size:0.84rem; font-weight:700; color:rgb(var(--text));">
                        <input type="checkbox" name="channels[]" value="email" checked style="accent-color:#6366f1; width:17px; height:17px;">
                        <span>✉️ Email Queue</span>
                    </label>
                </div>
                <p style="margin:0.45rem 0 0; font-size:0.74rem; color:rgb(var(--muted));">
                    Attendees receive a scannable mobile pass link (<code style="background:rgb(var(--muted) / 0.12); padding:2px 4px; border-radius:4px;">/pass/{code}</code>) for 1-second gate entry.
                </p>
            </div>

            <!-- Actions -->
            <div style="display:flex; gap:0.65rem; justify-content:flex-end; align-items:center; border-top:1px solid rgb(var(--muted) / 0.15); padding-top:1rem;">
                <button type="button" id="eda-cancel-btn" class="admin-action-btn" style="padding:0.55rem 1rem; border-radius:10px;">
                    Cancel
                </button>
                <button type="submit" id="eda-submit-btn" class="admin-action-btn" style="background:#25d366; color:#ffffff; border:none; padding:0.55rem 1.25rem; border-radius:10px; font-weight:700; display:inline-flex; align-items:center; gap:0.45rem;">
                    <span>🚀</span> Broadcast Alert Now
                </button>
            </div>
        </form>

    </div>
</div>

<div id="toast-container" aria-live="polite" aria-atomic="true"></div>

<!-- ════════════════════════════════════════════════════════════════
     6. CSS STYLES FOR THE EVENT MANAGEMENT OVERHAUL
     ════════════════════════════════════════════════════════════════ -->
<style>
/* ════════════════════════════════════════════════════════════════
   COMPREHENSIVE RESPONSIVE & MOBILE-CENTERING ARCHITECTURE
   ════════════════════════════════════════════════════════════════ */

/* ─── Desktop Button Width Fix ───
   The global style.css sets .admin-action-btn { width: 100% } which is
   intended for full-width standalone buttons. Inside the event management
   page's table rows, topbar, hero actions, and inline contexts the buttons
   must be compact (width: auto). These overrides scope the fix. */
.event-mgmt-wrapper .admin-action-btn {
    width: auto;
}
.mgmt-desktop-table .admin-action-btn {
    width: auto;
    padding: 0.3rem 0.65rem;
    font-size: 0.76rem;
    border-radius: 6px;
}
.mgmt-topbar-actions .admin-action-btn {
    width: auto;
    padding: 0.45rem 0.85rem;
    font-size: 0.82rem;
    border-radius: 10px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.mgmt-action-buttons .admin-action-btn {
    width: auto;
}
.attendee-card-actions .admin-action-btn {
    width: auto;
}

/* Prevent horizontal overflow within the wrapper only.
   html/body already have overflow-x:clip in the global stylesheet. */

main.container:has(.event-mgmt-wrapper) {
    max-width: 100% !important;
    width: 100% !important;
    padding: clamp(16px, 2.2vw, 32px) clamp(16px, 2.8vw, 40px) 4.5rem !important;
    box-sizing: border-box;
}

.event-mgmt-wrapper {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
    overflow-x: hidden;
    margin-left: auto;
    margin-right: auto;
}

.event-mgmt-wrapper * {
    box-sizing: border-box;
    min-width: 0;
}

/* ─── Admin Impersonation Notice & Layaway Banner ─── */
.mgmt-admin-notice > span:first-child {
    flex: 0 0 auto;
    line-height: 1;
}
.mgmt-admin-notice > div {
    flex: 1 1 220px;
    min-width: 0;
    overflow-wrap: anywhere;
}

.mgmt-layaway-banner {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    width: 100%;
    max-width: 100%;
    padding: 0.85rem 1.15rem;
    border-radius: var(--vn-radius-md, 0.5rem);
    background: rgba(251, 191, 36, 0.08);
    border: 1px solid rgba(251, 191, 36, 0.25);
}
.mgmt-layaway-icon {
    flex: 0 0 auto;
    font-size: 1.3rem;
    line-height: 1;
}
.mgmt-layaway-body {
    flex: 1 1 240px;
    min-width: 0;
}
.mgmt-layaway-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: #b45309;
    overflow-wrap: anywhere;
}
.mgmt-layaway-count {
    font-size: 0.76rem;
    color: rgb(var(--muted));
    margin-left: 0.35rem;
    overflow-wrap: anywhere;
}
.mgmt-layaway-note {
    flex: 1 1 220px;
    min-width: 0;
    max-width: 100%;
    font-size: 0.74rem;
    color: rgb(var(--muted));
    text-align: right;
    overflow-wrap: anywhere;
}

/* ─── Hero Card Styling ─── */
.mgmt-hero-card {
    background: rgb(var(--card));
    border: 1px solid rgb(var(--muted) / 0.12);
    border-radius: 20px;
    padding: 1.5rem 1.75rem;
    position: relative;
    overflow: hidden;
    width: 100%;
    max-width: 100%;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.mgmt-hero-grid {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
    width: 100%;
}

.mgmt-hero-media {
    position: relative;
    width: 104px;
    height: 88px;
    border-radius: 14px;
    overflow: hidden;
    flex-shrink: 0;
    box-shadow: 0 6px 16px rgba(0,0,0,0.1);
    border: 1px solid rgb(var(--muted) / 0.15);
}

.mgmt-hero-thumb {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.mgmt-live-chip {
    position: absolute;
    top: 6px;
    right: 6px;
    background: #ef4444;
    color: #fff;
    font-size: 0.65rem;
    font-weight: 800;
    padding: 2px 6px;
    border-radius: 4px;
    letter-spacing: 0.04em;
}

.mgmt-hero-details {
    flex: 1 1 300px;
    min-width: 0;
    width: 100%;
}

.mgmt-badges-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-bottom: 0.4rem;
}

.mgmt-status-pill {
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.25rem 0.65rem;
    border-radius: 20px;
    white-space: nowrap;
}

.mgmt-pill--upcoming {
    background: rgba(16, 185, 129, 0.15);
    color: #059669;
}

.mgmt-pill--live {
    background: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.mgmt-pill--completed {
    background: rgba(100, 116, 139, 0.15);
    color: #64748b;
}

.mgmt-category-pill {
    background: rgba(99, 102, 241, 0.12);
    color: #6366f1;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.25rem 0.65rem;
    border-radius: 20px;
    white-space: nowrap;
}

.mgmt-countdown-pill {
    background: rgb(var(--muted) / 0.08);
    color: rgb(var(--muted));
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.25rem 0.65rem;
    border-radius: 20px;
    white-space: nowrap;
}

.mgmt-event-title {
    margin: 0.15rem 0 0.4rem;
    font-size: 1.6rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    word-break: break-word;
    line-height: 1.25;
}

.mgmt-meta-items {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    flex-wrap: wrap;
    font-size: 0.85rem;
    color: rgb(var(--muted));
    margin-bottom: 1rem;
    word-break: break-word;
}

.mgmt-action-buttons {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    width: 100%;
}

/* ─── Topbar Actions ─── */
.mgmt-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1rem;
    width: 100%;
}

.mgmt-topbar-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

/* ─── KPI Strip ─── */
.mgmt-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    width: 100%;
    margin-bottom: 1.75rem;
}

.mgmt-kpi-card {
    background: rgb(var(--card));
    border: 1px solid rgb(var(--muted) / 0.12);
    border-radius: 16px;
    padding: 1.15rem 1.35rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    min-width: 0;
    width: 100%;
}

.mgmt-kpi-label {
    font-size: 0.74rem;
    font-weight: 700;
    color: rgb(var(--muted));
    text-transform: uppercase;
    letter-spacing: 0.04em;
    display: block;
    margin-bottom: 0.25rem;
}

.mgmt-kpi-val {
    font-size: 1.45rem;
    font-weight: 800;
    color: rgb(var(--text));
    line-height: 1.2;
    word-break: break-word;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.mgmt-kpi-sub {
    font-size: 0.74rem;
    color: rgb(var(--muted));
    display: block;
    margin-top: 0.25rem;
    word-break: break-word;
}

.mgmt-kpi-progress {
    height: 5px;
    background: rgb(var(--muted) / 0.15);
    border-radius: 4px;
    overflow: hidden;
    margin-top: 0.4rem;
}

.mgmt-kpi-progress-fill {
    height: 100%;
    background: #8b5cf6;
    border-radius: 4px;
}

/* ─── Tab Navigation ─── */
.mgmt-tab-nav {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    border-bottom: 2px solid rgb(var(--muted) / 0.1);
    overflow-x: auto;
    padding: 0.2rem 0.2rem 0.5rem 0.2rem;
    margin-bottom: 1.5rem;
    scrollbar-width: none;
    width: 100%;
    max-width: 100%;
    -webkit-overflow-scrolling: touch;
}

.mgmt-tab-nav::-webkit-scrollbar {
    display: none;
}

.mgmt-tab-btn {
    padding: 0.65rem 1rem;
    font-size: 0.86rem;
    font-weight: 700;
    border: none;
    background: transparent;
    color: rgb(var(--muted));
    border-bottom: 3px solid transparent;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    white-space: nowrap;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.mgmt-tab-btn > span {
    flex: 0 0 auto;
    white-space: nowrap;
}

.mgmt-tab-btn:hover {
    color: rgb(var(--text));
}

.mgmt-tab-btn.active {
    color: rgb(var(--brand));
    border-bottom-color: rgb(var(--brand));
}

.mgmt-tab-counter {
    background: rgb(var(--muted) / 0.12);
    font-size: 0.72rem;
    font-weight: 800;
    padding: 0.15rem 0.45rem;
    border-radius: 12px;
}

.mgmt-tab-panel {
    display: none;
    width: 100%;
}

.mgmt-tab-panel.active {
    display: block;
}

/* ─── 2 Column Layout ─── */
.mgmt-grid-2col {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 360px), 1fr));
    gap: 1.25rem;
    width: 100%;
}

.mgmt-stat-mini-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.82rem;
    flex-wrap: wrap;
    gap: 0.35rem;
}

.mgmt-tier-item {
    background: rgb(var(--muted) / 0.04);
    border: 1px solid rgb(var(--muted) / 0.1);
    border-radius: 12px;
    padding: 0.85rem 1rem;
    width: 100%;
}

.mgmt-tier-bar {
    height: 6px;
    background: rgb(var(--muted) / 0.12);
    border-radius: 4px;
    overflow: hidden;
}

.mgmt-tier-fill {
    height: 100%;
    background: rgb(var(--brand));
    border-radius: 4px;
}

/* ─── Attendee Table & Mobile Cards ─── */
.mgmt-desktop-table {
    display: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.mgmt-mobile-cards {
    display: none;
    width: 100%;
}

.attendee-card {
    background: rgb(var(--card));
    border: 1px solid rgb(var(--muted) / 0.14);
    border-radius: 14px;
    padding: 1rem;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    transition: all 0.2s ease;
    width: 100%;
    max-width: 100%;
    overflow: hidden;
}

.attendee-card,
.attendee-card-header,
.attendee-card-user,
.attendee-user-info,
.attendee-card-meta-grid,
.attendee-meta-cell,
.attendee-card-actions {
    min-width: 0;
    box-sizing: border-box;
}

.attendee-card .au-status-badge,
.attendee-card .admin-action-btn,
.attendee-card-header > .mgmt-tier-badge {
    max-width: 100%;
    min-width: 0;
    white-space: normal;
    overflow-wrap: anywhere;
}

.attendee-card:hover {
    border-color: rgb(var(--brand) / 0.35);
}

.attendee-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    width: 100%;
}

.attendee-card-user {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex: 1 1 180px;
    min-width: 0;
}

.attendee-user-info {
    min-width: 0;
    flex: 1;
}

.attendee-user-name {
    font-size: 0.92rem;
    color: rgb(var(--text));
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.attendee-user-email {
    font-size: 0.76rem;
    color: rgb(var(--muted));
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.attendee-card-meta-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.5rem 0.75rem;
    background: rgb(var(--muted) / 0.04);
    padding: 0.75rem;
    border-radius: 10px;
    border: 1px solid rgb(var(--muted) / 0.08);
    width: 100%;
}

.attendee-meta-cell {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    min-width: 0;
}

.meta-label {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    color: rgb(var(--muted));
    letter-spacing: 0.03em;
}

.meta-value {
    font-size: 0.82rem;
    color: rgb(var(--text));
    font-weight: 600;
    word-break: break-word;
}

.meta-value.font-mono {
    font-family: Consolas, Monaco, monospace;
    font-size: 0.78rem;
    word-break: break-all;
}

.meta-value.highlight {
    font-weight: 800;
    color: rgb(var(--brand));
}

.issued-comp-pill {
    font-size: 0.65rem;
    font-weight: 800;
    color: #6366f1;
    background: rgba(99, 102, 241, 0.12);
    padding: 1px 5px;
    border-radius: 4px;
    display: inline-block;
    margin-top: 2px;
}

.attendee-card-actions {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
    padding-top: 0.35rem;
    border-top: 1px solid rgb(var(--muted) / 0.08);
    width: 100%;
}

.flex-1 {
    flex: 1 1 auto;
}

.w-full {
    width: 100%;
}

/* ─── Attendee Filters & Inputs ─── */
.mgmt-search-input {
    width: 100%;
    padding: 0.55rem 0.85rem;
    border: 1.5px solid rgb(var(--muted) / 0.2);
    border-radius: 10px;
    font-size: 0.84rem;
    background: rgb(var(--card));
    color: rgb(var(--text));
    box-sizing: border-box;
}

.mgmt-status-filter-pills {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: wrap;
    width: 100%;
}

.status-pill-btn {
    padding: 0.35rem 0.75rem;
    border-radius: 20px;
    font-size: 0.78rem;
    font-weight: 700;
    border: 1px solid rgb(var(--muted) / 0.2);
    background: transparent;
    color: rgb(var(--muted));
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.status-pill-btn.active {
    background: rgb(var(--brand));
    color: #fff;
    border-color: rgb(var(--brand));
}

.attendee-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6366f1, #a855f7);
    color: #fff;
    font-weight: 800;
    font-size: 0.78rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.mgmt-tier-badge {
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    background: rgb(var(--muted) / 0.1);
    color: rgb(var(--text));
    white-space: nowrap;
}

/* ─── Staffing & Roles ─── */
.mgmt-role-card {
    display: flex;
    gap: 0.75rem;
    padding: 0.75rem;
    border: 1.5px solid rgb(var(--muted) / 0.12);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s ease;
    width: 100%;
}

.mgmt-role-card.active {
    border-color: #6366f1;
    background: rgba(99, 102, 241, 0.04);
}

.mgmt-qty-input {
    width: 55px;
    padding: 0.25rem 0.4rem;
    border: 1px solid rgb(var(--muted) / 0.2);
    border-radius: 6px;
    font-size: 0.8rem;
    text-align: center;
}

.mgmt-notes-input {
    width: 100%;
    padding: 0.6rem 0.8rem;
    border: 1.5px solid rgb(var(--muted) / 0.15);
    border-radius: 10px;
    font-size: 0.85rem;
    resize: vertical;
    font-family: inherit;
    background: rgb(var(--card));
    color: rgb(var(--text));
    box-sizing: border-box;
}

.mgmt-team-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0.9rem;
    border-radius: 12px;
    background: rgb(var(--muted) / 0.04);
    border: 1px solid rgb(var(--muted) / 0.08);
    width: 100%;
}

/* ─── Reviews ─── */
.mgmt-review-card {
    background: rgb(var(--muted) / 0.03);
    border: 1px solid rgb(var(--muted) / 0.12);
    border-radius: 14px;
    padding: 1.1rem;
    width: 100%;
}

/* ─── Pulse Dot Animation ─── */
.pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #ef4444;
    display: inline-block;
    animation: pulseDot 1.5s infinite;
}

@keyframes pulseDot {
    0% { transform: scale(0.9); opacity: 0.8; }
    50% { transform: scale(1.4); opacity: 1; }
    100% { transform: scale(0.9); opacity: 0.8; }
}

/* ════════════════════════════════════════════════════════════════
   TABLET & iPAD RESPONSIVE RULES (≤ 900px)
   ════════════════════════════════════════════════════════════════ */
@media (max-width: 900px) {
    .mgmt-desktop-table {
        display: none !important;
    }
    .mgmt-mobile-cards {
        display: flex !important;
        flex-direction: column;
        gap: 0.75rem;
    }
    .mgmt-kpi-grid {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.75rem;
    }
    .mgmt-grid-2col {
        grid-template-columns: 1fr !important;
    }
}

/* ════════════════════════════════════════════════════════════════
   MOBILE RESPONSIVE & CENTERING OVERHAUL (≤ 768px & ≤ 640px)
   ════════════════════════════════════════════════════════════════ */
@media (max-width: 768px) {
    /* Form Cards Padding and Width Constraint */
    .mgmt-hero-card,
    .form-card {
        padding: 1.15rem 1rem !important;
        border-radius: 16px !important;
        width: 100% !important;
        max-width: 100% !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    .mgmt-admin-notice {
        align-items: flex-start !important;
        padding: 0.65rem 0.85rem !important;
    }
    .mgmt-layaway-banner {
        align-items: flex-start;
        padding: 0.75rem 0.85rem;
    }
    .mgmt-layaway-note {
        flex-basis: 100%;
        text-align: left;
    }

    /* Topbar Stacking & Action Buttons */
    .mgmt-topbar {
        flex-direction: column;
        align-items: stretch !important;
        gap: 0.65rem;
        width: 100% !important;
    }
    .mgmt-topbar-actions {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        width: 100% !important;
        gap: 0.45rem !important;
    }
    .mgmt-topbar-actions .admin-action-btn {
        width: 100% !important;
        justify-content: center !important;
        padding: 0.45rem 0.5rem !important;
        font-size: 0.78rem !important;
        text-align: center;
    }

    /* Hero Section Stacking & Compact Media */
    .mgmt-hero-grid {
        flex-direction: column;
        align-items: stretch !important;
        gap: 1rem !important;
        width: 100% !important;
    }
    .mgmt-hero-media {
        width: 100% !important;
        max-width: 240px !important;
        height: 112px !important;
        border-radius: 14px !important;
    }
    .mgmt-hero-details {
        width: 100% !important;
        min-width: 0 !important;
    }
    .mgmt-event-title {
        font-size: 1.35rem !important;
    }
    .mgmt-meta-items {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 0.35rem !important;
        font-size: 0.82rem !important;
    }
    
    /* Action Buttons 2-Column Grid on Mobile */
    .mgmt-action-buttons {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        width: 100% !important;
        gap: 0.45rem !important;
    }
    .mgmt-action-buttons .admin-action-btn,
    .mgmt-action-buttons form {
        width: 100% !important;
        margin: 0 !important;
    }
    .mgmt-action-buttons .admin-action-btn,
    .mgmt-action-buttons form button {
        width: 100% !important;
        justify-content: center !important;
        padding: 0.5rem 0.6rem !important;
        font-size: 0.78rem !important;
        text-align: center;
    }

    /* Tab Navigation Smooth Touch Scroll */
    .mgmt-tab-nav {
        padding-bottom: 4px;
        gap: 0.35rem;
    }
    .mgmt-tab-btn {
        padding: 0.55rem 0.85rem;
        font-size: 0.82rem;
    }

    /* Occupancy Chart Grid Centering */
    .occupancy-chart-grid {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 1.25rem !important;
        width: 100% !important;
    }
    .occupancy-chart-grid > div:last-child {
        width: 100% !important;
        min-width: 0 !important;
    }

    /* Filter Row Stacking */
    .mgmt-filter-row {
        flex-direction: column;
        align-items: stretch !important;
        gap: 0.65rem !important;
        width: 100% !important;
    }
    .mgmt-filter-row > div {
        max-width: 100% !important;
        width: 100% !important;
    }
    .mgmt-status-filter-pills {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 4px;
        flex-wrap: nowrap;
        scrollbar-width: none;
        width: 100% !important;
    }
    .mgmt-status-filter-pills::-webkit-scrollbar {
        display: none;
    }
    .status-pill-btn {
        flex-shrink: 0;
    }

    /* Pending Transactions Box Responsive Stacking */
    .mgmt-pending-item {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 0.5rem !important;
    }
    .mgmt-pending-form,
    .mgmt-pending-form button {
        width: 100% !important;
        justify-content: center !important;
    }

    /* Staff Roster Stacking */
    .mgmt-team-item {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 0.65rem !important;
    }
    .mgmt-team-item > div:first-child {
        width: 100%;
    }
    .mgmt-team-item > div:last-child {
        width: 100%;
        justify-content: space-between;
    }

    /* Attendee Mobile Card Actions Grid */
    .attendee-card-actions {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.45rem !important;
        width: 100% !important;
    }
    .attendee-card-actions .admin-action-btn,
    .attendee-card-actions form,
    .attendee-card-actions form button {
        width: 100% !important;
        justify-content: center !important;
        text-align: center;
    }

    /* Pagination */
    .pagination {
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.35rem;
        width: 100%;
    }
    .page-dots {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 38px;
        padding: 0 0.35rem;
        color: rgb(var(--muted));
        font-weight: 700;
        font-size: 0.95rem;
        user-select: none;
    }
}

/* ════════════════════════════════════════════════════════════════
   EXTRA-SMALL MOBILE SCREENS (≤ 420px)
   ════════════════════════════════════════════════════════════════ */
@media (max-width: 420px) {
    .mgmt-topbar-actions {
        grid-template-columns: 1fr !important;
    }
    .mgmt-action-buttons {
        grid-template-columns: 1fr !important;
    }
    .mgmt-kpi-grid {
        grid-template-columns: 1fr !important;
        gap: 0.6rem;
    }
    .attendee-card-meta-grid {
        grid-template-columns: 1fr !important;
    }
    .attendee-card-actions {
        grid-template-columns: 1fr !important;
    }
}

/* ════════════════════════════════════════════════════════════════
   EXECUTIVE HOST TICKET DETAIL MODAL (BOARDING PASS ARCHITECTURE)
   ════════════════════════════════════════════════════════════════ */
.htd-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.72);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
    z-index: 10000;
    opacity: 1;
    transition: opacity 0.2s ease;
}
.htd-modal-overlay.hidden {
    display: none !important;
}

.htd-modal-container {
    background: rgb(var(--card, 255 255 255));
    border: 1px solid rgb(var(--muted) / 0.22);
    border-radius: 22px;
    max-width: 880px;
    width: 100%;
    max-height: 92vh;
    overflow-y: auto;
    box-shadow: 0 25px 60px -10px rgba(0, 0, 0, 0.35);
    display: flex;
    flex-direction: column;
    animation: htdModalPop 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes htdModalPop {
    from {
        opacity: 0;
        transform: scale(0.96) translateY(8px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

:root[data-theme='dark'] .htd-modal-container,
[data-theme='dark'] .htd-modal-container {
    background: rgb(var(--card, 18 21 27));
    border-color: rgba(255, 255, 255, 0.12);
}

/* Modal Head */
.htd-m-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid rgb(var(--muted) / 0.15);
    background: rgb(var(--muted) / 0.03);
    border-top-left-radius: 22px;
    border-top-right-radius: 22px;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.htd-m-head-left {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    min-width: 0;
}
.htd-pill {
    max-width: 100%;
    white-space: normal;
    overflow-wrap: anywhere;
    line-height: 1.35;
}
#htm-gate-desc {
    display: block;
    min-width: 0;
    overflow-wrap: anywhere;
}
.htd-m-head-right {
    display: flex;
    align-items: center;
    gap: 0.65rem;
}
.htd-m-close-btn {
    background: transparent;
    border: none;
    font-size: 1.6rem;
    line-height: 1;
    color: rgb(var(--muted, 100 116 139));
    cursor: pointer;
    padding: 0.2rem 0.4rem;
    border-radius: 8px;
    transition: all 0.15s ease;
}
.htd-m-close-btn:hover {
    color: rgb(var(--text, 15 23 42));
    background: rgb(var(--muted) / 0.12);
}

/* Modal Loading */
.htd-m-loading {
    padding: 4rem 2rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    color: rgb(var(--muted, 100 116 139));
    font-size: 0.95rem;
    font-weight: 600;
}
.htd-spinner {
    width: 38px;
    height: 38px;
    border: 3px solid rgb(var(--primary-rgb) / 0.15);
    border-top-color: var(--primary, #108a55);
    border-radius: 50%;
    animation: htdSpin 0.75s linear infinite;
}
@keyframes htdSpin {
    to { transform: rotate(360deg); }
}

/* Modal Content */
.htd-m-content {
    padding: 1.5rem;
}
.htd-m-content.hidden {
    display: none !important;
}

/* Boarding Pass Shell */
.htd-m-pass {
    display: flex;
    background: rgb(var(--muted) / 0.03);
    border: 1px solid rgb(var(--muted) / 0.18);
    border-radius: 18px;
    overflow: hidden;
    position: relative;
}

/* Left Voucher */
.htd-m-voucher {
    flex: 1 1 auto;
    padding: 1.75rem;
    display: flex;
    flex-direction: column;
    gap: 1.35rem;
    min-width: 0;
}

.htd-m-event-header {
    border-bottom: 1px solid rgb(var(--muted) / 0.14);
    padding-bottom: 1rem;
}
.htd-m-event-title {
    font-size: 1.35rem;
    font-weight: 800;
    color: rgb(var(--text, 15 23 42));
    margin: 0.2rem 0;
    line-height: 1.3;
}
.htd-m-event-meta {
    font-size: 0.85rem;
    color: rgb(var(--muted, 100 116 139));
    margin: 0;
}

/* Attendee */
.htd-m-attendee {
    display: flex;
    align-items: center;
    gap: 1rem;
}
.htd-avatar {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--primary, #108a55), var(--primary-hover, #0284c7));
    color: #fff;
    font-weight: 800;
    font-size: 1.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 14px rgb(var(--primary-rgb) / 0.25);
    flex-shrink: 0;
}
.htd-m-attendee-name {
    font-size: 1.15rem;
    font-weight: 800;
    margin: 0.1rem 0;
    color: rgb(var(--text, 15 23 42));
}
.htd-contact-links {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.82rem;
    flex-wrap: wrap;
}
.htd-link {
    color: var(--primary, #108a55);
    text-decoration: none;
    font-weight: 600;
}
.htd-link:hover { text-decoration: underline; }
.htd-bullet { color: rgb(var(--muted, 100 116 139)); }
.htd-user-tier { color: rgb(var(--muted, 100 116 139)); }

/* Bento 4-tile */
.htd-metrics-bento {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.75rem;
}
.htd-metric-box {
    background: rgb(var(--card, 255 255 255));
    border: 1px solid rgb(var(--muted) / 0.18);
    border-radius: 12px;
    padding: 0.8rem 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}
:root[data-theme='dark'] .htd-metric-box,
[data-theme='dark'] .htd-metric-box {
    background: rgba(255, 255, 255, 0.04);
    border-color: rgba(255, 255, 255, 0.1);
}
.htd-metric-lbl {
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgb(var(--muted, 100 116 139));
}
.htd-metric-val {
    font-size: 1.05rem;
    font-weight: 800;
    color: rgb(var(--text, 15 23 42));
    word-break: break-all;
}
.htd-metric-sub {
    font-size: 0.72rem;
    color: rgb(var(--muted, 100 116 139));
}
.htd-text-success { color: #10b981 !important; }
.htd-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
.htd-copy-val {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
}
.htd-copy-icon {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 0.82rem;
    opacity: 0.6;
    padding: 0;
}
.htd-copy-val:hover .htd-copy-icon { opacity: 1; }

/* Gate Status Strip */
.htd-security-bar {
    background: rgb(var(--primary-rgb) / 0.05);
    border: 1px solid rgb(var(--primary-rgb) / 0.2);
    border-radius: 12px;
    padding: 0.75rem 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.84rem;
}
.htd-sec-item {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    color: rgb(var(--text, 15 23 42));
}
.htd-sec-item span { color: rgb(var(--muted, 100 116 139)); }

/* Perforation Divider */
.htd-perforation {
    width: 24px;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
    pointer-events: none;
    flex-shrink: 0;
}
.htd-perf-line {
    position: absolute;
    top: 14px;
    bottom: 14px;
    left: 50%;
    transform: translateX(-50%);
    border-left: 2px dashed rgb(var(--muted) / 0.35);
}
.htd-scallop {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: rgb(var(--card, 255 255 255));
    border: 1px solid rgb(var(--muted) / 0.25);
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    z-index: 5;
}
:root[data-theme='dark'] .htd-scallop,
[data-theme='dark'] .htd-scallop {
    background: rgb(var(--card, 18 21 27));
}
.htd-scallop.top { top: -12px; }
.htd-scallop.bottom { bottom: -12px; }

/* Right Stub */
.htd-m-stub {
    width: 270px;
    background: rgb(var(--muted) / 0.05);
    padding: 1.5rem 1.25rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-shrink: 0;
}
.htd-stub-head {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.htd-stub-badge {
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgb(var(--muted, 100 116 139));
}
.htd-stub-tag {
    font-size: 0.65rem;
    font-weight: 800;
    padding: 0.15rem 0.45rem;
    border-radius: 6px;
    background: rgb(var(--primary-rgb) / 0.15);
    color: var(--primary, #108a55);
}
.htd-qr-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.4rem;
}
.htd-qr-box {
    background: #ffffff;
    padding: 0.5rem;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    border: 1px solid rgba(0, 0, 0, 0.08);
}
.htd-qr-box img {
    display: block;
    border-radius: 4px;
}
.htd-qr-note {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgb(var(--muted, 100 116 139));
}

/* Controls Stack */
.htd-controls-stack {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
}
.htd-action-btn {
    width: 100%;
    min-height: 38px;
    padding: 0.5rem 0.75rem;
    border-radius: 10px;
    font-size: 0.8rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.15s ease;
}
.htd-btn--primary {
    background: var(--primary, #108a55);
    color: #ffffff;
}
.htd-btn--primary:hover {
    background: var(--primary-hover, #0284c7);
    transform: translateY(-1px);
}
.htd-btn--warning {
    background: rgba(245, 158, 11, 0.12);
    color: #d97706;
    border-color: rgba(245, 158, 11, 0.28);
}
.htd-btn--warning:hover {
    background: rgba(245, 158, 11, 0.22);
}
.htd-btn--indigo {
    background: rgba(99, 102, 241, 0.1);
    color: #4f46e5;
    border-color: rgba(99, 102, 241, 0.25);
}
.htd-btn--indigo:hover {
    background: rgba(99, 102, 241, 0.18);
}
.htd-btn--danger {
    background: rgba(239, 68, 68, 0.1);
    color: #dc2626;
    border-color: rgba(239, 68, 68, 0.25);
}
.htd-btn--danger:hover {
    background: rgba(239, 68, 68, 0.18);
}
.htd-btn--disabled {
    background: rgb(var(--muted) / 0.08);
    color: rgb(var(--muted, 100 116 139));
    border-color: rgb(var(--muted) / 0.15);
    cursor: not-allowed;
    opacity: 0.75;
}
.htd-stub-foot {
    font-size: 0.7rem;
    color: rgb(var(--muted, 100 116 139));
}

/* Responsive Modal Behavior */
@media (max-width: 860px) {
    .htd-m-pass {
        flex-direction: column;
    }
    .htd-perforation {
        width: 100%;
        height: 24px;
        flex-direction: row;
    }
    .htd-perf-line {
        top: 50%;
        bottom: auto;
        left: 16px;
        right: 16px;
        width: auto;
        height: 2px;
        transform: translateY(-50%);
        border-left: none;
        border-top: 2px dashed rgb(var(--muted) / 0.35);
    }
    .htd-scallop.top {
        left: -12px;
        top: 50%;
        transform: translateY(-50%);
    }
    .htd-scallop.bottom {
        right: -12px;
        left: auto;
        bottom: auto;
        top: 50%;
        transform: translateY(-50%);
    }
    .htd-m-stub {
        width: 100%;
        padding: 1.5rem;
    }
    .htd-controls-stack {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 0.5rem;
    }
}

@media (max-width: 600px) {
    .htd-m-voucher {
        padding: 1.25rem;
    }
    .htd-metrics-bento {
        grid-template-columns: 1fr;
    }
    .htd-controls-stack {
        grid-template-columns: 1fr;
    }
}
}

/* ═══════ Merchandise Tab - Responsive ═══════ */
@media (max-width: 768px) {
    .merch-table-header { display: none !important; }
    .merch-buyer-row { display: none !important; }
    .merch-buyer-card { display: block !important; }
}
@media (min-width: 769px) {
    .merch-buyer-card { display: none !important; }
}
</style>

<!-- ════════════════════════════════════════════════════════════════
     7. JAVASCRIPT: TAB SWITCHING, COPY LINK & ATTENDEE FILTER
     ════════════════════════════════════════════════════════════════ -->
<script>
// ─── Global HTML Escape Helper ───
function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
var escapeHTML = escapeHtml;
window.escapeHtml = escapeHtml;
window.escapeHTML = escapeHtml;

document.addEventListener('DOMContentLoaded', function() {
    const eventId = "<?= (int)($event->id ?? 0) ?>";
    const csrfToken = "<?= csrf_token() ?>";

    // ─── 0. Toast Notification Helper ───
    function triggerToast(message, type) {
        type = type || 'info';
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
            return;
        }
        var container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:0.5rem;';
            document.body.appendChild(container);
        }
        var toast = document.createElement('div');
        toast.className = 'toast ' + type;
        toast.style.cssText = 'padding:0.75rem 1.25rem;border-radius:10px;color:#fff;font-weight:600;font-size:0.88rem;box-shadow:0 8px 24px rgba(0,0,0,0.2);';
        if (type === 'success') toast.style.background = '#059669';
        else if (type === 'error') toast.style.background = '#dc2626';
        else if (type === 'warning') toast.style.background = '#d97706';
        else toast.style.background = '#2563eb';
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s ease';
            setTimeout(function() { toast.remove(); }, 300);
        }, 3000);
    }

    // ─── 1. Tab Navigation & State Persistence ───
    const tabBtns = document.querySelectorAll('.mgmt-tab-btn');
    const tabPanels = document.querySelectorAll('.mgmt-tab-panel');

    function activateTab(tabName, updateHistory, scrollIntoView) {
        if (!tabName) return;
        const targetBtn = document.querySelector(`.mgmt-tab-btn[data-tab="${tabName}"]`);
        const targetPanel = document.getElementById('tab-' + tabName);
        if (!targetPanel) return;

        tabBtns.forEach(b => b.classList.remove('active'));
        tabPanels.forEach(p => p.classList.remove('active'));

        if (targetBtn) targetBtn.classList.add('active');
        targetPanel.classList.add('active');

        try {
            sessionStorage.setItem('eventlyy_mgmt_tab_' + eventId, tabName);
        } catch (e) {}

        if (updateHistory) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabName);
            url.hash = 'tab-' + tabName;
            window.history.replaceState(null, '', url.toString());
        }

        if (scrollIntoView) {
            const nav = document.querySelector('.mgmt-tab-nav');
            if (nav) {
                nav.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const tabName = this.getAttribute('data-tab');
            activateTab(tabName, true, false);
        });
    });

    // Detect initial tab on load (URL param > Hash > SessionStorage > PHP active)
    const urlParams = new URLSearchParams(window.location.search);
    const hashTab = (window.location.hash || '').replace('#tab-', '').replace('#', '');
    let initialTab = urlParams.get('tab') || hashTab;

    if (!initialTab) {
        try {
            initialTab = sessionStorage.getItem('eventlyy_mgmt_tab_' + eventId);
        } catch (e) {}
    }

    if (initialTab && document.getElementById('tab-' + initialTab)) {
        activateTab(initialTab, false, false);
        // If navigating specifically to attendees tab, scroll to it smoothly
        if (initialTab === 'attendees' && (urlParams.get('tab') || hashTab || urlParams.get('page') || urlParams.get('search'))) {
            setTimeout(() => {
                const attendeesTab = document.getElementById('tab-attendees');
                if (attendeesTab) {
                    attendeesTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }, 100);
        }
    }

    // ─── 2. Copy Public & Flyer Links ───
    const copyBtn = document.getElementById('copy-event-link-btn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            const url = this.getAttribute('data-url');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(() => {
                    triggerToast('Public link copied to clipboard! 📋', 'success');
                }).catch(() => {
                    fallbackCopy(url, 'Public link copied to clipboard! 📋');
                });
            } else {
                fallbackCopy(url, 'Public link copied to clipboard! 📋');
            }
        });
    }

    const copyFlyerBtn = document.getElementById('copy-flyer-link-btn');
    if (copyFlyerBtn) {
        copyFlyerBtn.addEventListener('click', function() {
            const url = this.getAttribute('data-url');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(() => {
                    triggerToast('Dedicated flyer ticket link copied! 📋', 'success');
                }).catch(() => {
                    fallbackCopy(url, 'Dedicated flyer ticket link copied! 📋');
                });
            } else {
                fallbackCopy(url, 'Dedicated flyer ticket link copied! 📋');
            }
        });
    }

    function fallbackCopy(text, msg) {
        const temp = document.createElement('input');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        triggerToast(msg || 'Copied to clipboard! 📋', 'success');
    }

    // ─── 3. AJAX Check-In / Uncheck Action (No Page Reload) ───
    function bindAttendeeCheckins() {
        const checkinForms = document.querySelectorAll('.attendee-checkin-form');
        checkinForms.forEach(form => {
            if (form.dataset.ajaxBound === 'true') return;
            form.dataset.ajaxBound = 'true';

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const ticketId = this.getAttribute('data-ticket-id');
                const actionInput = this.querySelector('input[name="action"]');
                const currentAction = actionInput ? actionInput.value : 'check_in';
                const submitBtn = this.querySelector('button[type="submit"]');

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.dataset.origHtml = submitBtn.innerHTML;
                    submitBtn.innerHTML = '⏳ Updating...';
                }

                const targetUrl = this.getAttribute('action') || (typeof this.action === 'string' ? this.action : '');
                const formData = new FormData(this);

                fetch(targetUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                })
                .then(async res => {
                    const contentType = res.headers.get('content-type') || '';
                    let data = null;
                    if (contentType.includes('application/json')) {
                        try {
                            data = await res.json();
                        } catch (e) {
                            console.error('Failed to parse JSON response:', e);
                        }
                    }

                    if (!res.ok) {
                        const errMsg = (data && data.message) ? data.message : ('Server returned status ' + res.status);
                        throw new Error(errMsg);
                    }

                    if (!data) {
                        throw new Error('Server returned an invalid response format.');
                    }

                    return data;
                })
                .then(data => {
                    if (data.success) {
                        const isChecked = data.checked_in == 1;
                        const formattedTime = data.formatted_time || (data.checked_in_at ? data.checked_in_at.substring(11, 16) : 'Now');

                        // 1. Update status badge in desktop table
                        const desktopBadge = document.getElementById('attendee-status-badge-' + ticketId);
                        if (desktopBadge) {
                            desktopBadge.className = 'au-status-badge ' + (isChecked ? 'au-status--active' : 'au-status--attendee');
                            desktopBadge.textContent = isChecked ? `✓ In (${formattedTime})` : 'Awaiting Entry';
                        }

                        // 2. Update status badge in mobile card
                        const mobileBadge = document.getElementById('mobile-status-badge-' + ticketId);
                        if (mobileBadge) {
                            mobileBadge.className = 'au-status-badge ' + (isChecked ? 'au-status--active' : 'au-status--attendee');
                            mobileBadge.textContent = isChecked ? `✓ In (${formattedTime})` : 'Awaiting Entry';
                        }

                        // 3. Update data-status on all row elements (desktop & mobile)
                        document.querySelectorAll(`.attendee-row[data-ticket-id="${ticketId}"]`).forEach(el => {
                            el.setAttribute('data-status', isChecked ? 'checked' : 'awaiting');
                        });

                        // 4. Update all check-in forms for this ticket (desktop and mobile)
                        document.querySelectorAll(`.attendee-checkin-form[data-ticket-id="${ticketId}"]`).forEach(f => {
                            const actInp = f.querySelector('input[name="action"]');
                            const btn = f.querySelector('button[type="submit"]');
                            if (btn) btn.disabled = false;

                            if (isChecked) {
                                if (actInp) actInp.value = 'uncheck';
                                if (btn) {
                                    const isMobile = btn.classList.contains('w-full') || f.classList.contains('flex-1');
                                    btn.className = isMobile ? 'admin-action-btn w-full text-center' : 'admin-action-btn';
                                    btn.style.padding = isMobile ? '0.45rem 0.75rem' : '0.3rem 0.65rem';
                                    btn.style.fontSize = isMobile ? '0.8rem' : '0.76rem';
                                    btn.style.borderRadius = '6px';
                                    btn.style.background = 'rgba(245,158,11,0.12)';
                                    btn.style.color = '#d97706';
                                    btn.style.fontWeight = '700';
                                    btn.style.border = '1px solid rgba(245,158,11,0.25)';
                                    btn.title = 'Undo check-in';
                                    btn.innerHTML = '↩️ Uncheck';
                                }
                            } else {
                                if (actInp) actInp.value = 'check_in';
                                if (btn) {
                                    const isMobile = btn.classList.contains('w-full') || f.classList.contains('flex-1');
                                    btn.className = isMobile ? 'admin-action-btn primary w-full text-center' : 'admin-action-btn primary';
                                    btn.style.padding = isMobile ? '0.45rem 0.75rem' : '0.3rem 0.65rem';
                                    btn.style.fontSize = isMobile ? '0.8rem' : '0.76rem';
                                    btn.style.borderRadius = '6px';
                                    btn.style.background = '';
                                    btn.style.color = '';
                                    btn.style.fontWeight = '700';
                                    btn.style.border = '';
                                    btn.title = 'Check in this attendee';
                                    btn.innerHTML = '🎟️ Check In';
                                }
                            }
                        });

                        // 5. Toggle visibility of refund buttons (checked-in tickets cannot be refunded)
                        document.querySelectorAll(`.attendee-refund-form[data-ticket-id="${ticketId}"]`).forEach(rf => {
                            rf.style.display = isChecked ? 'none' : 'inline';
                        });

                        // 6. Refresh active pill filtering
                        applyCurrentFilter();

                        triggerToast(data.message || (isChecked ? 'Attendee checked in!' : 'Check-in reverted.'), isChecked ? 'success' : 'info');
                    } else {
                        throw new Error(data.message || 'Operation failed.');
                    }
                })
                .catch(err => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = submitBtn.dataset.origHtml || (currentAction === 'uncheck' ? '↩️ Uncheck' : '🎟️ Check In');
                    }
                    triggerToast(err.message || 'An error occurred while updating check-in.', 'error');
                });
            });
        });
    }

    // ─── 4. Attendee Status Filter & Search ───
    function applyCurrentFilter() {
        const activePill = document.querySelector('#attendee-status-pills .status-pill-btn.active');
        const filter = activePill ? activePill.getAttribute('data-filter') : 'all';
        const searchInput = document.getElementById('search-tickets');
        const q = searchInput ? searchInput.value.toLowerCase().trim() : '';

        const attendeeRows = document.querySelectorAll('.attendee-row');
        attendeeRows.forEach(row => {
            const status = row.getAttribute('data-status');
            const statusMatches = (filter === 'all' || status === filter);
            const textMatches = !q || row.textContent.toLowerCase().includes(q);

            row.style.display = (statusMatches && textMatches) ? '' : 'none';
        });
    }

    const filterPills = document.querySelectorAll('#attendee-status-pills .status-pill-btn');
    filterPills.forEach(pill => {
        pill.addEventListener('click', function() {
            filterPills.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            applyCurrentFilter();
        });
    });

    const searchInput = document.getElementById('search-tickets');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            applyCurrentFilter();
        });
    }

    // ─── 5. AJAX Smooth Pagination for Attendees ───
    function bindPagination() {
        const paginationLinks = document.querySelectorAll('.mgmt-attendees-container .pagination a.page-button');
        paginationLinks.forEach(link => {
            if (link.dataset.ajaxBound === 'true') return;
            link.dataset.ajaxBound = 'true';

            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetUrl = this.getAttribute('href');
                if (!targetUrl) return;

                const container = document.querySelector('.mgmt-attendees-container');
                if (container) {
                    container.style.opacity = '0.4';
                    container.style.pointerEvents = 'none';
                    container.style.transition = 'opacity 0.2s ease';
                }

                fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(res => {
                    if (!res.ok) throw new Error('Failed to load page');
                    return res.text();
                })
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContainer = doc.querySelector('.mgmt-attendees-container');

                    if (newContainer && container) {
                        container.innerHTML = newContainer.innerHTML;
                        window.history.pushState(null, '', targetUrl);
                        activateTab('attendees', false, false);
                        
                        // Re-bind check-in forms & pagination on new DOM elements
                        bindAttendeeCheckins();
                        bindTicketDetailModal();
                        bindPagination();
                        applyCurrentFilter();

                        // Smoothly scroll back to the top of the attendees container
                        const attendeesTab = document.getElementById('tab-attendees');
                        if (attendeesTab) {
                            attendeesTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    } else {
                        window.location.href = targetUrl;
                    }
                })
                .catch(() => {
                    window.location.href = targetUrl;
                })
                .finally(() => {
                    if (container) {
                        container.style.opacity = '1';
                        container.style.pointerEvents = 'auto';
                    }
                });
            });
        });
    }

    // Listen for browser forward/backward navigation
    window.addEventListener('popstate', function() {
        const params = new URLSearchParams(window.location.search);
        const tab = params.get('tab') || 'overview';
        activateTab(tab, false, false);
    });

    // ─── 6. Host Staff Check-In Toggle ───
    const hostCheckinBtns = document.querySelectorAll('.btn-host-toggle-checkin');
    hostCheckinBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const asgId = this.getAttribute('data-assignment-id');
            const cur = this.getAttribute('data-current');
            this.disabled = true;
            this.textContent = 'Updating...';

            fetch(`<?= route('/host/event/management/' . ($event->id ?? 0) . '/toggle-staff-checkin') ?>`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ 
                    assignment_id: asgId,
                    csrf_token: csrfToken 
                })
            })
            .then(r => r.json())
            .then(data => {
                this.disabled = false;
                if (data.success) {
                    const isChecked = data.checked_in == 1;
                    this.setAttribute('data-current', isChecked ? '1' : '0');
                    this.textContent = isChecked ? 'Check Out' : '✓ Check In';
                    this.style.background = isChecked ? 'rgba(239,68,68,0.12)' : '#10b981';
                    this.style.color = isChecked ? '#ef4444' : '#fff';
                    this.style.border = isChecked ? '1px solid rgba(239,68,68,0.25)' : 'none';

                    const badge = document.getElementById('host-badge-checkin-' + asgId);
                    if (badge) {
                        badge.textContent = isChecked ? ('● Checked In' + (data.checked_in_at ? ' (' + data.checked_in_at + ')' : '')) : '○ Not Checked In';
                        badge.style.background = isChecked ? 'rgba(16,185,129,0.14)' : 'rgba(100,116,139,0.12)';
                        badge.style.color = isChecked ? '#059669' : 'rgb(100,116,139)';
                        badge.style.border = isChecked ? '1px solid rgba(16,185,129,0.3)' : 'none';
                    }
                    triggerToast(data.message, 'success');
                } else {
                    alert(data.message || 'Error updating staff check-in.');
                    this.textContent = cur == '1' ? 'Check Out' : '✓ Check In';
                }
            })
            .catch(() => {
                this.disabled = false;
                this.textContent = cur == '1' ? 'Check Out' : '✓ Check In';
                alert('Connection error.');
            });
        });
    });

    // ─── 7. Merchandise / Add-Ons Filter, Search & Redeem Toggle ───
    (function() {
        const filterPills = document.querySelectorAll('.merch-filter-pill');
        const searchInput = document.getElementById('merch-search-input');
        let activeFilter = 'all';

        function getAllMerchItems() {
            return document.querySelectorAll('.merch-buyer-row, .merch-buyer-card');
        }

        function applyFilters() {
            const searchVal = (searchInput ? searchInput.value : '').toLowerCase().trim();
            getAllMerchItems().forEach(row => {
                const status = row.getAttribute('data-status') || '';
                const buyer = row.getAttribute('data-buyer') || '';
                const matchFilter = (activeFilter === 'all' || status === activeFilter);
                const matchSearch = (!searchVal || buyer.includes(searchVal));

                // Respect responsive visibility
                const isRow = row.classList.contains('merch-buyer-row');
                const isCard = row.classList.contains('merch-buyer-card');
                const isMobile = window.innerWidth <= 768;

                if (matchFilter && matchSearch) {
                    if (isRow && !isMobile) row.style.display = 'grid';
                    else if (isCard && isMobile) row.style.display = 'block';
                    else if (isRow && isMobile) row.style.display = 'none';
                    else if (isCard && !isMobile) row.style.display = 'none';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Filter pills
        filterPills.forEach(pill => {
            pill.addEventListener('click', function() {
                filterPills.forEach(p => {
                    p.style.background = 'transparent';
                    p.style.color = 'var(--text)';
                    p.classList.remove('active');
                });
                this.style.background = 'var(--brand)';
                this.style.color = '#fff';
                this.classList.add('active');
                activeFilter = this.getAttribute('data-filter');
                applyFilters();
            });
        });

        // Search
        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        // Toggle redemption status (AJAX)
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-toggle-redeem');
            if (!btn) return;

            const oaId = btn.getAttribute('data-oa-id');
            const action = btn.getAttribute('data-action');
            btn.disabled = true;
            const origText = btn.textContent;
            btn.textContent = 'Updating…';

            fetch(`<?= route('/host/event/management/' . ($event->id ?? 0) . '/addon-redeem') ?>`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    order_addon_id: oaId,
                    action: action,
                    csrf_token: csrfToken
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                if (data.success) {
                    const newStatus = data.new_status;
                    const isFulfilled = newStatus === 'fulfilled';

                    // Update ALL matching buttons and badges (desktop row + mobile card share same oa-id)
                    document.querySelectorAll(`.btn-toggle-redeem[data-oa-id="${oaId}"]`).forEach(b => {
                        b.setAttribute('data-action', isFulfilled ? 'unfulfill' : 'fulfill');
                        b.textContent = isFulfilled ? 'Undo Collection' : '✓ Mark Collected';
                        b.style.background = isFulfilled ? 'rgba(239,68,68,0.1)' : '#0d9488';
                        b.style.color = isFulfilled ? '#ef4444' : '#fff';
                        b.style.border = isFulfilled ? '1px solid rgba(239,68,68,0.25)' : 'none';
                    });

                    document.querySelectorAll(`.merch-status-badge[data-oa-id="${oaId}"]`).forEach(badge => {
                        badge.textContent = isFulfilled ? '✅ Collected' : '⏳ Pending';
                        badge.style.background = isFulfilled ? 'rgba(16,185,129,0.12)' : 'rgba(245,158,11,0.12)';
                        badge.style.color = isFulfilled ? '#059669' : '#d97706';
                    });

                    // Update parent row/card data-status
                    document.querySelectorAll(`.merch-buyer-row, .merch-buyer-card`).forEach(el => {
                        const rowBadge = el.querySelector(`.merch-status-badge[data-oa-id="${oaId}"]`);
                        if (rowBadge) {
                            el.setAttribute('data-status', newStatus);
                        }
                    });

                    // Update counters
                    const collectedEl = document.getElementById('merch-stat-collected');
                    const pendingEl = document.getElementById('merch-stat-pending');
                    if (collectedEl && pendingEl) {
                        let c = parseInt(collectedEl.textContent) || 0;
                        let p = parseInt(pendingEl.textContent) || 0;
                        if (isFulfilled) { c++; p = Math.max(0, p - 1); }
                        else { c = Math.max(0, c - 1); p++; }
                        collectedEl.textContent = c;
                        pendingEl.textContent = p;
                    }

                    triggerToast(data.message, 'success');
                    applyFilters();
                } else {
                    btn.textContent = origText;
                    triggerToast(data.message || 'Error updating status.', 'error');
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.textContent = origText;
                triggerToast('Connection error. Please try again.', 'error');
            });
        });
    })();

    // ─── Snippet Copy Helper for API & Custom Domain Tab ───
    window.copySnippet = function(elementId, btn) {
        const el = document.getElementById(elementId);
        if (!el) return;
        const text = el.innerText || el.textContent;
        navigator.clipboard.writeText(text).then(() => {
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = '✓ Copied!';
                setTimeout(() => { btn.innerHTML = orig; }, 2000);
            }
            triggerToast('Copied to clipboard!', 'success');
        }).catch(() => {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = '✓ Copied!';
                setTimeout(() => { btn.innerHTML = orig; }, 2000);
            }
            triggerToast('Copied to clipboard!', 'success');
        });
    };

    // ─── 6. Host Ticket Detail Modal (Executive Boarding Pass) ───
    let currentModalTicket = null;
    let currentModalEvent = null;

    function renderTicketModalState(ticket, event) {
        if (!ticket) return;

        const statusPill = document.getElementById('htm-status-pill');
        const compPill = document.getElementById('htm-comp-pill');
        const gateIcon = document.getElementById('htm-gate-icon');
        const gateTitle = document.getElementById('htm-gate-title');
        const gateDesc = document.getElementById('htm-gate-desc');
        const btnToggle = document.getElementById('htm-btn-toggle-checkin');
        const btnRefund = document.getElementById('htm-btn-refund');

        // Comped pill
        if (compPill) {
            if (ticket.is_issued || ticket.status === 'Comped') {
                compPill.classList.remove('hidden');
            } else {
                compPill.classList.add('hidden');
            }
        }

        // Gate & Admission Status
        if (ticket.is_refunded || ticket.status === 'Cancelled' || ticket.status === 'Refunded') {
            if (statusPill) {
                statusPill.className = 'htd-pill htd-pill--danger';
                statusPill.textContent = 'Void / Refunded';
            }
            if (gateIcon) gateIcon.textContent = '❌';
            if (gateTitle) gateTitle.textContent = 'Ticket Cancelled:';
            if (gateDesc) gateDesc.textContent = 'Refunded & Void';

            if (btnToggle) btnToggle.style.display = 'none';
            if (btnRefund) {
                btnRefund.disabled = true;
                btnRefund.className = 'htd-action-btn htd-btn--disabled';
                btnRefund.innerHTML = '<span>✓</span> Ticket Refunded';
            }
        } else if (ticket.is_layaway || ticket.status === 'Layaway') {
            if (statusPill) {
                statusPill.className = 'htd-pill';
                statusPill.style.background = 'rgba(99,102,241,0.15)';
                statusPill.style.color = '#6366f1';
                statusPill.textContent = '⏳ Layaway Plan (Incomplete)';
            }
            if (gateIcon) gateIcon.textContent = '🔒';
            if (gateTitle) gateTitle.textContent = 'Admission Locked:';
            let progText = 'Payment incomplete. Admission pass inactive.';
            if (ticket.layaway_progress) {
                progText = `${ticket.layaway_progress.total_paid_formatted} paid (${ticket.layaway_progress.percentage}%). Needs ${ticket.layaway_progress.remaining_formatted}.`;
            }
            if (gateDesc) gateDesc.textContent = progText;

            if (btnToggle) {
                btnToggle.style.display = 'none'; // Cannot check in!
            }
            if (btnRefund) {
                btnRefund.disabled = true;
                btnRefund.className = 'htd-action-btn htd-btn--disabled';
                btnRefund.title = 'Layaway installments are protected and converted to credit on expiry';
                btnRefund.innerHTML = '<span>🔒</span> Layaway Active';
            }
        } else if (ticket.checked_in) {
            if (statusPill) {
                statusPill.className = 'htd-pill htd-pill--success';
                statusPill.textContent = '✓ Gate Admitted';
            }
            if (gateIcon) gateIcon.textContent = '✓';
            if (gateTitle) gateTitle.textContent = 'Gate Admitted:';
            if (gateDesc) gateDesc.textContent = 'Admitted ' + (ticket.checked_in_time || 'at Door');

            if (btnToggle) {
                btnToggle.style.display = '';
                btnToggle.disabled = false;
                btnToggle.className = 'htd-action-btn htd-btn--warning';
                btnToggle.innerHTML = '<span>↩️</span> Undo Check-In';
                btnToggle.dataset.action = 'uncheck';
            }
            if (btnRefund) {
                btnRefund.disabled = true;
                btnRefund.className = 'htd-action-btn htd-btn--disabled';
                btnRefund.title = 'Uncheck ticket first to allow refund';
                btnRefund.innerHTML = '<span>🔒</span> Checked In (No Refund)';
            }
        } else {
            if (statusPill) {
                statusPill.className = 'htd-pill htd-pill--warning';
                statusPill.textContent = '⏳ Awaiting Entry';
            }
            if (gateIcon) gateIcon.textContent = '🚪';
            if (gateTitle) gateTitle.textContent = 'Gate Admission:';
            if (gateDesc) gateDesc.textContent = 'Awaiting door scanner verification';

            if (btnToggle) {
                btnToggle.style.display = '';
                btnToggle.disabled = false;
                btnToggle.className = 'htd-action-btn htd-btn--primary';
                btnToggle.innerHTML = '<span>🎟️</span> Check In Attendee';
                btnToggle.dataset.action = 'check_in';
            }
            if (btnRefund) {
                if (ticket.is_event_started) {
                    btnRefund.disabled = true;
                    btnRefund.className = 'htd-action-btn htd-btn--disabled';
                    btnRefund.title = 'Event has already started';
                    btnRefund.innerHTML = '<span>⏳</span> Event Started';
                } else {
                    btnRefund.disabled = false;
                    btnRefund.className = 'htd-action-btn htd-btn--danger';
                    btnRefund.title = '';
                    btnRefund.innerHTML = '<span>💸</span> Refund Ticket';
                }
            }
        }

        const btnWa = document.getElementById('htm-btn-send-whatsapp');
        if (btnWa) {
            if (ticket.whatsapp_url) {
                btnWa.href = ticket.whatsapp_url;
                btnWa.style.display = 'inline-flex';
                if (ticket.is_layaway || ticket.status === 'Layaway') {
                    btnWa.innerHTML = '<span>💬</span> Send Layaway Reminder (WhatsApp)';
                    btnWa.title = 'Send layaway payment reminder and payment link via WhatsApp';
                } else {
                    btnWa.innerHTML = '<span>💬</span> Deliver Pass to WhatsApp';
                    btnWa.title = 'Deliver scannable pass to WhatsApp';
                }
            } else {
                btnWa.style.display = 'none';
            }
        }

        const btnResend = document.getElementById('htm-btn-resend-email');
        if (btnResend) {
            if (ticket.is_layaway || ticket.status === 'Layaway') {
                btnResend.innerHTML = '<span>✉️</span> Resend Layaway Reminder';
                btnResend.title = 'Resend layaway plan status and payment reminder email';
            } else {
                btnResend.innerHTML = '<span>✉️</span> Resend Ticket Email';
                btnResend.title = 'Resend ticket confirmation and admission pass email';
            }
        }
    }

    function syncAttendeeRowInDashboard(ticketId, isChecked, timeStr, isRefunded) {
        // Desktop and Mobile status badge
        const desktopBadge = document.getElementById('attendee-status-badge-' + ticketId);
        if (desktopBadge) {
            if (isRefunded) {
                desktopBadge.className = 'au-status-badge au-status--inactive';
                desktopBadge.textContent = 'Refunded';
            } else {
                desktopBadge.className = 'au-status-badge ' + (isChecked ? 'au-status--active' : 'au-status--attendee');
                desktopBadge.textContent = isChecked ? `✓ In (${timeStr || 'Now'})` : 'Awaiting Entry';
            }
        }
        const mobileBadge = document.getElementById('mobile-status-badge-' + ticketId);
        if (mobileBadge) {
            if (isRefunded) {
                mobileBadge.className = 'au-status-badge au-status--inactive';
                mobileBadge.textContent = 'Refunded';
            } else {
                mobileBadge.className = 'au-status-badge ' + (isChecked ? 'au-status--active' : 'au-status--attendee');
                mobileBadge.textContent = isChecked ? `✓ In (${timeStr || 'Now'})` : 'Awaiting Entry';
            }
        }

        // Row data-status
        document.querySelectorAll(`.attendee-row[data-ticket-id="${ticketId}"]`).forEach(el => {
            el.setAttribute('data-status', isRefunded ? 'cancelled' : (isChecked ? 'checked' : 'awaiting'));
        });

        // Form buttons
        document.querySelectorAll(`.attendee-checkin-form[data-ticket-id="${ticketId}"]`).forEach(f => {
            const actInp = f.querySelector('input[name="action"]');
            const btn = f.querySelector('button[type="submit"]');
            if (btn) btn.disabled = false;

            if (isRefunded) {
                if (btn) {
                    btn.disabled = true;
                    btn.style.opacity = '0.5';
                    btn.innerHTML = 'Refunded';
                }
            } else if (isChecked) {
                if (actInp) actInp.value = 'uncheck';
                if (btn) {
                    btn.innerHTML = '↩️ Uncheck';
                    btn.style.background = 'rgba(245,158,11,0.12)';
                    btn.style.color = '#d97706';
                    btn.style.border = '1px solid rgba(245,158,11,0.25)';
                }
            } else {
                if (actInp) actInp.value = 'check_in';
                if (btn) {
                    btn.innerHTML = '🎟️ Check In';
                    btn.style.background = '';
                    btn.style.color = '';
                    btn.style.border = '';
                }
            }
        });
    }

    function initTicketDetailModalGlobalEvents() {
        const modalOverlay = document.getElementById('host-ticket-modal-overlay');
        if (!modalOverlay || modalOverlay.dataset.initGlobal === 'true') return;
        modalOverlay.dataset.initGlobal = 'true';

        const closeBtn = document.getElementById('htm-close-btn');
        function closeModal() {
            modalOverlay.classList.add('hidden');
        }

        if (closeBtn) closeBtn.addEventListener('click', closeModal);

        modalOverlay.addEventListener('click', function(e) {
            if (e.target === modalOverlay) closeModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modalOverlay.classList.contains('hidden')) {
                closeModal();
            }
        });

        // 1-Click Code Copy
        const copyValBox = document.getElementById('htm-copy-code');
        if (copyValBox) {
            copyValBox.addEventListener('click', function() {
                const codeVal = document.getElementById('htm-code-val')?.textContent?.trim();
                if (!codeVal) return;
                navigator.clipboard.writeText(codeVal).then(() => {
                    const fb = document.getElementById('htm-copy-feedback');
                    if (fb) fb.textContent = '✓ Copied to clipboard!';
                    triggerToast('Ticket code copied to clipboard!', 'info');
                    setTimeout(() => {
                        if (fb) fb.textContent = '1-click copy code';
                    }, 2200);
                }).catch(() => {
                    triggerToast('Failed to copy to clipboard', 'error');
                });
            });
        }

        // Modal Action: Toggle Check-in
        const btnToggleCheckin = document.getElementById('htm-btn-toggle-checkin');
        if (btnToggleCheckin) {
            btnToggleCheckin.addEventListener('click', function() {
                if (!currentModalTicket || !currentModalTicket.action_url) return;
                const btn = this;
                const action = btn.dataset.action;
                const origHtml = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<span>⏳</span> Processing...';

                const formData = new FormData();
                formData.append('csrf_token', csrfToken);
                formData.append('_token', csrfToken);
                formData.append('action', action);

                fetch(currentModalTicket.action_url, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    if (data.success) {
                        const nowChecked = (action === 'check_in');
                        currentModalTicket.checked_in = nowChecked;
                        currentModalTicket.checked_in_time = nowChecked ? (new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })) : null;

                        renderTicketModalState(currentModalTicket, currentModalEvent);
                        syncAttendeeRowInDashboard(currentModalTicket.id, nowChecked, currentModalTicket.checked_in_time, false);
                        triggerToast(data.message || (nowChecked ? 'Attendee admitted!' : 'Check-in reverted.'), 'success');
                    } else {
                        btn.innerHTML = origHtml;
                        triggerToast(data.message || 'Error updating status', 'error');
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    triggerToast('Network connection error', 'error');
                });
            });
        }

        // Modal Action: Resend Email
        const btnResendEmail = document.getElementById('htm-btn-resend-email');
        if (btnResendEmail) {
            btnResendEmail.addEventListener('click', function() {
                if (!currentModalTicket || !currentModalTicket.action_url) return;
                const btn = this;
                const origHtml = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<span>⏳</span> Sending...';

                const formData = new FormData();
                formData.append('csrf_token', csrfToken);
                formData.append('_token', csrfToken);
                formData.append('action', 'resend');

                fetch(currentModalTicket.action_url, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    if (data.success) {
                        triggerToast(data.message || 'Ticket email resent successfully!', 'success');
                    } else {
                        triggerToast(data.message || 'Failed to resend ticket email.', 'error');
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    triggerToast('Network error while sending email.', 'error');
                });
            });
        }

        // Modal Action: Refund
        const btnRefund = document.getElementById('htm-btn-refund');
        if (btnRefund) {
            btnRefund.addEventListener('click', function() {
                if (!currentModalTicket || !currentModalTicket.action_url) return;
                if (!confirm(`Are you sure you want to refund Ticket #${currentModalTicket.id}? This action voids gate admission and cannot be undone.`)) {
                    return;
                }
                const btn = this;
                const origHtml = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<span>⏳</span> Refunding...';

                const formData = new FormData();
                formData.append('csrf_token', csrfToken);
                formData.append('_token', csrfToken);
                formData.append('action', 'refund');

                fetch(currentModalTicket.action_url, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    if (data.success) {
                        currentModalTicket.is_refunded = true;
                        currentModalTicket.status = 'Refunded';
                        currentModalTicket.checked_in = false;

                        renderTicketModalState(currentModalTicket, currentModalEvent);
                        syncAttendeeRowInDashboard(currentModalTicket.id, false, null, true);
                        triggerToast(data.message || 'Ticket refunded successfully.', 'success');
                    } else {
                        btn.innerHTML = origHtml;
                        triggerToast(data.message || 'Failed to refund ticket.', 'error');
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                    triggerToast('Network error during refund.', 'error');
                });
            });
        }
    }

    function bindTicketDetailModal() {
        initTicketDetailModalGlobalEvents();

        const modalOverlay = document.getElementById('host-ticket-modal-overlay');
        const loadingEl = document.getElementById('htm-loading');
        const contentEl = document.getElementById('htm-content');

        const triggerButtons = document.querySelectorAll('.btn-open-ticket-modal');
        triggerButtons.forEach(btn => {
            if (btn.dataset.modalBound === 'true') return;
            btn.dataset.modalBound = 'true';

            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const ticketId = this.dataset.ticketId;
                const detailUrl = this.dataset.detailUrl || (`/host/event/ticket/${ticketId}`);

                if (!modalOverlay) return;

                // Open overlay and show spinner
                modalOverlay.classList.remove('hidden');
                if (loadingEl) loadingEl.classList.remove('hidden');
                if (contentEl) contentEl.classList.add('hidden');

                fetch(detailUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(res => {
                    if (!res.ok) throw new Error('Failed to load ticket details.');
                    return res.json();
                })
                .then(data => {
                    if (!data.success || !data.ticket) {
                        throw new Error(data.error || 'Invalid ticket data.');
                    }

                    const t = data.ticket;
                    const ev = data.event || {};
                    currentModalTicket = t;
                    currentModalEvent = ev;

                    // External link
                    const extLink = document.getElementById('htm-external-link');
                    if (extLink) extLink.href = t.detail_url || detailUrl;

                    // Event Details
                    const evName = document.getElementById('htm-event-name');
                    if (evName) evName.textContent = ev.name || 'Event Pass';

                    const evMeta = document.getElementById('htm-event-meta');
                    if (evMeta) {
                        const parts = [];
                        if (ev.date_formatted) parts.push('📅 ' + ev.date_formatted);
                        if (ev.location) parts.push('📍 ' + ev.location);
                        evMeta.textContent = parts.join(' • ') || 'General Event';
                    }

                    // Attendee Details
                    const attName = document.getElementById('htm-attendee-name');
                    if (attName) attName.textContent = t.attendee_name || 'Guest Attendee';

                    const attEmail = document.getElementById('htm-attendee-email');
                    if (attEmail) {
                        attEmail.textContent = t.attendee_email || 'No email registered';
                        attEmail.href = t.attendee_email ? `mailto:${t.attendee_email}` : '#';
                    }

                    const avatarEl = document.getElementById('htm-avatar');
                    if (avatarEl) {
                        avatarEl.textContent = (t.attendee_name ? t.attendee_name.trim().charAt(0).toUpperCase() : 'A') || 'A';
                    }

                    const tierUserEl = document.getElementById('htm-user-tier');
                    if (tierUserEl) {
                        tierUserEl.textContent = t.is_user ? 'Verified Platform Member' : 'Guest Attendee';
                    }

                    // 4-Tile Bento
                    const tierEl = document.getElementById('htm-tier');
                    if (tierEl) tierEl.textContent = t.ticket_type || 'Standard Pass';

                    const priceEl = document.getElementById('htm-price');
                    if (priceEl) priceEl.textContent = t.price_formatted || '$0.00';

                    const priceSubEl = document.getElementById('htm-price-sub');
                    if (priceSubEl) priceSubEl.textContent = t.is_issued ? 'Host Manual Gateway' : 'Verified Payment';

                    const codeValEl = document.getElementById('htm-code-val');
                    if (codeValEl) codeValEl.textContent = t.id || '-';

                    const orderDateEl = document.getElementById('htm-order-date');
                    const orderTimeEl = document.getElementById('htm-order-time');
                    if (t.purchase_date_formatted && t.purchase_date_formatted !== 'N/A') {
                        const dateParts = t.purchase_date_formatted.split(' at ');
                        if (orderDateEl) orderDateEl.textContent = dateParts[0] || t.purchase_date_formatted;
                        if (orderTimeEl) orderTimeEl.textContent = dateParts[1] || '';
                    } else {
                        if (orderDateEl) orderDateEl.textContent = 'Complimentary';
                        if (orderTimeEl) orderTimeEl.textContent = '';
                    }

                    // QR and Stub
                    const stubTagEl = document.getElementById('htm-stub-tag');
                    if (stubTagEl) stubTagEl.textContent = (t.ticket_type || 'PASS').substring(0, 10).toUpperCase();

                    const qrImgEl = document.getElementById('htm-qr-img');
                    const qrBoxEl = document.getElementById('htm-qr-box');
                    const qrLockedEl = document.getElementById('htm-qr-locked-box');
                    const qrNoteEl = document.getElementById('htm-qr-note');

                    if (t.is_layaway || t.status === 'Layaway' || !t.qr_url) {
                        if (qrBoxEl) qrBoxEl.style.display = 'none';
                        if (qrLockedEl) qrLockedEl.style.display = 'flex';
                        if (qrNoteEl) qrNoteEl.textContent = '🔒 Payment Required';
                    } else {
                        if (qrBoxEl) qrBoxEl.style.display = 'flex';
                        if (qrLockedEl) qrLockedEl.style.display = 'none';
                        if (qrNoteEl) qrNoteEl.textContent = 'Scan with Scanner';
                        if (qrImgEl) qrImgEl.src = t.qr_url;
                    }

                    const stubFootEl = document.getElementById('htm-stub-footer-id');
                    if (stubFootEl) stubFootEl.textContent = 'ID: ' + String(t.id).substring(0, 14);

                    // Render purchased merchandise add-ons if any
                    const addonsStrip = document.getElementById('htm-addons-strip');
                    const addonsList = document.getElementById('htm-addons-list');
                    if (addonsStrip && addonsList) {
                        const addons = data.addons || [];
                        if (addons.length > 0) {
                            addonsStrip.style.display = 'flex';
                            addonsList.innerHTML = addons.map(a => `
                                <div style="display:flex; justify-content:space-between; align-items:center; padding:4px 0; border-bottom:1px dashed rgba(13,148,136,0.2);">
                                    <div style="display:flex; align-items:center; gap:6px;">
                                        ${a.addon_image || a.image ? `<img src="${escapeHtml(a.addon_image || a.image)}" style="width:26px; height:26px; border-radius:5px; object-fit:cover; border:1px solid rgba(13,148,136,0.3);" />` : `<span style="font-size:1rem;">🛍️</span>`}
                                        <span><strong style="color:#0d9488;">${a.quantity}x</strong> ${escapeHtml(a.addon_name || 'Item')}</span>
                                    </div>
                                    <strong style="color:#0d9488;">${Number(a.total_price) > 0 ? (typeof formatMoney === 'function' ? formatMoney(a.total_price) : ('₦' + Number(a.total_price).toLocaleString())) : 'Included'}</strong>
                                </div>
                            `).join('');
                        } else {
                            addonsStrip.style.display = 'none';
                            addonsList.innerHTML = '';
                        }
                    }

                    // Render gate state and action buttons
                    renderTicketModalState(t, ev);

                    // Reveal content
                    if (loadingEl) loadingEl.classList.add('hidden');
                    if (contentEl) contentEl.classList.remove('hidden');
                })
                .catch(err => {
                    if (loadingEl) loadingEl.innerHTML = `<span style="color:#ef4444;">⚠️ ${err.message || 'Failed to load ticket details.'}</span>`;
                    triggerToast(err.message || 'Error loading ticket.', 'error');
                });
            });
        });
    }

    // ══════════════════════════════════════════════════════════════
    // EVENT DAY ALERT & BROADCAST MODAL
    // ══════════════════════════════════════════════════════════════
    function bindEventDayAlertModal() {
        const btnOpen = document.getElementById('btn-open-event-day-alert');
        const overlay = document.getElementById('eda-modal-overlay');
        const btnClose = document.getElementById('eda-close-btn');
        const btnCancel = document.getElementById('eda-cancel-btn');
        const alertTypeSelect = document.getElementById('eda-alert-type');
        const customMsgInput = document.getElementById('eda-custom-msg');
        const previewEl = document.getElementById('eda-preview-text');
        const form = document.getElementById('eda-broadcast-form');
        const submitBtn = document.getElementById('eda-submit-btn');

        if (!btnOpen || !overlay) return;

        const eventName = <?= json_encode($event->name ?? 'Event') ?>;
        const eventLocation = <?= json_encode($event->location ?? 'Venue') ?>;

        function updatePreview() {
            if (!previewEl || !alertTypeSelect) return;
            const type = alertTypeSelect.value;
            const customNotes = customMsgInput ? customMsgInput.value.trim() : '';

            let text = '';
            if (type === 'gates_open') {
                text = `🚪 *GATES ARE NOW OPEN!*\n\nGet ready for ${eventName}! Gates are officially open. Have your QR pass ready on your phone for lightning-fast gate scanning.`;
            } else if (type === 'reminder_2h') {
                text = `⏳ *2 HOURS TO KICKOFF!*\n\n${eventName} kicks off in 2 hours. Travel safely and ensure your scannable pass is ready.`;
            } else if (type === 'parking') {
                text = `🚗 *VENUE & PARKING ADVISORY*\n\nHeaded to ${eventName}? Venue: ${eventLocation}. Please follow parking signs and present your mobile QR pass at the entrance.`;
            } else if (type === 'schedule') {
                text = `📍 *SCHEDULE & PROGRAM UPDATE*\n\nHere is an important update for ${eventName}. Please check the event schedule and have your VIP pass ready.`;
            } else {
                text = `📢 *EVENT UPDATE: ${eventName}*`;
            }

            if (customNotes) {
                text += `\n\n📌 *Host Notice:*\n${customNotes}`;
            }

            text += `\n\n🎟️ *Your Digital Ticket Pass:*\nhttps://example.com/pass/ABC123XYZ`;
            previewEl.textContent = text;
        }

        btnOpen.addEventListener('click', () => {
            overlay.classList.remove('hidden');
            updatePreview();
        });

        function closeModal() {
            overlay.classList.add('hidden');
        }

        if (btnClose) btnClose.addEventListener('click', closeModal);
        if (btnCancel) btnCancel.addEventListener('click', closeModal);

        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeModal();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !overlay.classList.contains('hidden')) {
                closeModal();
            }
        });

        if (alertTypeSelect) alertTypeSelect.addEventListener('change', updatePreview);
        if (customMsgInput) customMsgInput.addEventListener('input', updatePreview);

        if (form && submitBtn) {
            form.addEventListener('submit', () => {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `<span>⏳</span> Queuing Broadcast...`;
            });
        }
    }

    // Initial binding
    bindAttendeeCheckins();
    bindTicketDetailModal();
    bindEventDayAlertModal();
    bindPagination();
});
</script>
@endsection