<?php

/**
 * Home / Welcome Page — Vintage Broadsheet Edition (Comprehensive & Enhanced)
 *
 * Immersive vintage editorial broadsheet design featuring antique parchment tones,
 * authentic ticket-stub cards, letterpress typography ('Instrument Serif'),
 * tactile brass search console, comprehensive platform education, interactive FAQ,
 * city exploration guides, host superpowers, and responsive touch-first navigation.
 *
 * @package Eventlyy
 * @subpackage Views/Home
 * @author Celio Natti
 * @version 5.0.0
 */

$siteTitle = site_setting('site_title', 'Eventlyy');
?>

@extends('layouts/main')

@section('title')
<?= e($title ?? ($siteTitle . ' — The Curated Journal of Live Experiences, Concerts & Admissions')) ?>
@endsection

@section('style')
<?php $homeStyleVer = asset_version('assets/css/home.css'); ?>
<link rel="stylesheet" href="{{ route('assets/css/home.css') }}?v=<?= $homeStyleVer ?>">
@endsection

@section('content')
<div class="vn-wrapper">

    <div class="ed-masthead" aria-hidden="true">
        <span>Vol. 01 &middot; The Eventlyy Journal</span>
        <span>Live Culture &amp; Admissions</span>
        <span><?= date('l, F j, Y') ?></span>
    </div>

    <!-- ═══ 1. Split Editorial Hero ═══ -->
    <?php
        $hasActiveFilters = !empty($search) || !empty($location) || (!empty($category) && strtolower($category) !== 'all');
        $featuredList = view_array($featuredEvents ?? []);
        $rosterPreview = view_array($events ?? []);
        $spotlight = $featuredList[0] ?? ($rosterPreview[0] ?? null);
    ?>
    <header class="vn-hero">
        <div class="vn-hero-split">
            <div class="vn-hero-left">
                <span class="vn-hero-eyebrow">Find your next plan</span>

                <h1 class="vn-hero-title">
                    Find your next <em>great night out.</em>
                </h1>

                <p class="vn-hero-subtitle">
                    Live music, pop-ups, workshops and more. Find your people, book in a few taps, and keep your ticket on your phone.
                </p>

                <!-- Search Bar Trigger -->
                <div class="vn-search-trigger-box">
                    <button type="button" class="vn-search-trigger" id="vn-open-search-modal" aria-haspopup="dialog" aria-controls="vn-search-modal" aria-label="Open search and filter modal">
                        <div class="vn-trigger-left">
                            <span class="vn-trigger-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                            </span>
                            <div class="vn-trigger-text">
                                <?php if ($hasActiveFilters): ?>
                                    <span class="vn-trigger-active-summary">
                                        <?= !empty($search) ? '“' . e($search) . '”' : 'Filtered' ?>
                                        <?= !empty($location) ? ' &middot; ' . e($location) : '' ?>
                                        <?= (!empty($category) && strtolower($category) !== 'all') ? ' &middot; ' . e($category) : '' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="vn-trigger-placeholder">Search events, artists, venues, or cities...</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="vn-trigger-right">
                            <span class="vn-trigger-loc-tag" title="Region filter">
                                <span class="vn-loc-dot"></span>
                                <span><?= !empty($location) ? e($location) : 'All Cities' ?></span>
                            </span>
                            <div class="vn-trigger-filter-cta">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="4" y1="21" x2="4" y2="14"></line>
                                    <line x1="4" y1="10" x2="4" y2="3"></line>
                                    <line x1="12" y1="21" x2="12" y2="12"></line>
                                    <line x1="12" y1="8" x2="12" y2="3"></line>
                                    <line x1="20" y1="21" x2="20" y2="16"></line>
                                    <line x1="20" y1="12" x2="20" y2="3"></line>
                                    <line x1="1" y1="14" x2="7" y2="14"></line>
                                    <line x1="9" y1="8" x2="15" y2="8"></line>
                                    <line x1="17" y1="16" x2="23" y2="16"></line>
                                </svg>
                                <span>Filter</span>
                                <kbd class="vn-kbd-hint" aria-hidden="true">⌘K</kbd>
                            </div>
                        </div>
                    </button>

                    <?php if ($hasActiveFilters): ?>
                        <a href="{{ route('/') }}" class="vn-trigger-reset-pill" title="Reset all active search filters" aria-label="Clear active filters">
                            <span>✕</span>
                            <span>Reset</span>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Active Filter Badges Bar -->
                <?php if ($hasActiveFilters): ?>
                    <div class="vn-active-filters-bar" role="region" aria-label="Active filters summary">
                        <span class="vn-active-filters-label">Active:</span>
                        <div class="vn-active-pills">
                            <?php if (!empty($search)): ?>
                                <?php $clearSearchUrl = route('/') . '?' . http_build_query(array_filter(['location' => $location ?? null, 'category' => $category ?? null])); ?>
                                <a href="<?= $clearSearchUrl ?>" class="vn-active-pill" title="Remove query filter">
                                    <span>“<strong><?= e($search) ?></strong>”</span>
                                    <span class="vn-pill-x">✕</span>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($location)): ?>
                                <?php $clearLocUrl = route('/') . '?' . http_build_query(array_filter(['q' => $search ?? null, 'category' => $category ?? null])); ?>
                                <a href="<?= $clearLocUrl ?>" class="vn-active-pill" title="Remove location filter">
                                    <span><strong><?= e($location) ?></strong></span>
                                    <span class="vn-pill-x">✕</span>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($category) && strtolower($category) !== 'all'): ?>
                                <?php $clearCatUrl = route('/') . '?' . http_build_query(array_filter(['q' => $search ?? null, 'location' => $location ?? null])); ?>
                                <a href="<?= $clearCatUrl ?>" class="vn-active-pill" title="Remove category filter">
                                    <span><strong><?= e($category) ?></strong></span>
                                    <span class="vn-pill-x">✕</span>
                                </a>
                            <?php endif; ?>
                            <a href="{{ route('/') }}" class="vn-active-pill vn-active-pill--clear" title="Clear all filters">
                                <span>Clear All</span>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="vn-hero-actions">
                    <a href="#events-section" class="vn-btn-primary">Browse Events</a>
                    <a href="<?= isset($authUser) && $authUser ? route('host/event/create') : route('register') ?>" class="vn-btn-secondary">Host an Event</a>
                </div>
            </div>

            <div class="vn-hero-right">
                <?php if ($spotlight):
                    $spotUrl = event_url($spotlight);
                    $spotImg = !empty($spotlight['image']) ? $spotlight['image'] : 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=1200&q=80&auto=format&fit=crop';
                    $spotDate = !empty($spotlight['date']) ? date('D, M d • g:i A', strtotime($spotlight['date'])) : 'Upcoming Event';
                    $spotPrice = isset($spotlight['min_price']) && $spotlight['min_price'] !== null ? 'From ' . format_price($spotlight['min_price']) : 'Free Entry';
                    $spotTag = !empty($spotlight['is_featured']) ? 'Spotlight' : ($spotlight['category'] ?? 'Upcoming');
                ?>
                    <a href="<?= e($spotUrl) ?>" class="vn-hero-spotlight" aria-label="Featured event: <?= e($spotlight['name']) ?>">
                        <div class="vn-hero-spotlight-media">
                            <img src="<?= e($spotImg) ?>" alt="<?= e($spotlight['name']) ?>" loading="eager" fetchpriority="high" decoding="async">
                            <span class="vn-hero-spotlight-pill"><?= e($spotTag) ?></span>
                        </div>
                        <div class="vn-hero-spotlight-body">
                            <span class="vn-hero-spotlight-date"><?= e($spotDate) ?></span>
                            <h2 class="vn-hero-spotlight-title"><?= e($spotlight['name']) ?></h2>
                            <span class="vn-hero-spotlight-loc"><?= e($spotlight['location'] ?? 'Venue TBA') ?></span>
                            <div class="vn-hero-spotlight-foot">
                                <span><?= $spotPrice ?></span>
                                <span class="vn-hero-spotlight-cta">Get Tickets →</span>
                            </div>
                        </div>
                    </a>
                <?php else: ?>
                    <a href="<?= isset($authUser) && $authUser ? route('host/event/create') : route('register') ?>" class="vn-hero-spotlight">
                        <div class="vn-hero-spotlight-media">
                            <img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=1200&q=80&auto=format&fit=crop" alt="Launch your event on Eventlyy" loading="eager" decoding="async">
                            <span class="vn-hero-spotlight-pill">Host Studio</span>
                        </div>
                        <div class="vn-hero-spotlight-body">
                            <span class="vn-hero-spotlight-date">Go live in minutes</span>
                            <h2 class="vn-hero-spotlight-title">Sell tickets with instant QR check-in</h2>
                            <span class="vn-hero-spotlight-loc">Flexible layaway &amp; direct bank payouts</span>
                            <div class="vn-hero-spotlight-foot">
                                <span>Zero upfront fees</span>
                                <span class="vn-hero-spotlight-cta">Create Event →</span>
                            </div>
                        </div>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- ═══ Continuous Partners & Sponsorship Tape ═══ -->
    @include('partials/sponsors-tape')

    <!-- ═══ 2. Categories Navigation ═══ -->
    <section class="vn-categories-section">
        <div class="vn-section-head">
            <div class="vn-heading-wrap">
                <h2 class="vn-section-title">Browse by category</h2>
            </div>
        </div>

        <div class="vn-chips-scroll-wrap">
            <nav class="vn-chips-row" id="vn-chips-row" aria-label="Event categories">
            <?php 
            foreach ($categories ?? [] as $cat):
                $isCatActive = (empty($category) && $cat === 'All') || (strtolower($category ?? '') === strtolower($cat));
                $catUrl = route('/') . '?category=' . urlencode($cat);
                if (!empty($search)) $catUrl .= '&q=' . urlencode($search);
                if (!empty($location)) $catUrl .= '&location=' . urlencode($location);
            ?>
                <a href="<?= $catUrl ?>" class="vn-chip <?= $isCatActive ? 'active' : '' ?>">
                    <span><?= e($cat) ?></span>
                </a>
            <?php endforeach; ?>
            </nav>
        </div>
    </section>

    <!-- ═══ 3. Featured Highlights Carousel ═══ -->
    <?php 
        $isFiltered = !empty($search) || !empty($location) || (!empty($category) && strtolower($category) !== 'all') || ($page ?? 1) > 1;
        $hasFeatured = count($featuredList) >= 1;
        $multiFeatured = count($featuredList) > 1;
    ?>
    <?php if ($hasFeatured && !$isFiltered): ?>
        <section class="vn-featured-section">
            <div class="vn-section-head">
                <div class="vn-heading-wrap">
                    <h2 class="vn-section-title">Featured events</h2>
                </div>
                <div class="vn-section-sub">Highlighted picks this week</div>
            </div>

            <div class="vn-carousel-wrap" id="vn-carousel-wrap">
                <?php if ($multiFeatured): ?>
                    <button type="button" class="vn-carousel-btn vn-carousel-btn--prev" id="vn-carousel-prev" aria-label="Previous Highlight">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    </button>
                <?php endif; ?>

                <div class="vn-carousel-track" id="vn-carousel-track">
                    <?php foreach ($featuredList as $idx => $fe):
                        $feUrl = event_url($fe);
                        $feImg = !empty($fe['image']) ? $fe['image'] : 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=1200&q=80&auto=format&fit=crop';
                        $feDate = date('M d, Y', strtotime($fe['date']));
                        $feMinPrice = isset($fe['min_price']) && $fe['min_price'] !== null ? format_price($fe['min_price']) : 'Free Entry';
                        $isAdminFeatured = !empty($fe['is_featured']);
                        $ticketsSold = (int)($fe['tickets_sold'] ?? 0);
                        $feTagLabel = $isAdminFeatured ? 'Featured' : ($ticketsSold >= 5 ? 'Popular' : 'Trending');
                        $feTagClass = $isAdminFeatured ? 'vn-tag--featured' : ($ticketsSold >= 5 ? 'vn-tag--popular' : 'vn-tag--brass');
                        $feStubClass = 'vn-featured-stub' . ($isAdminFeatured ? ' vn-featured-stub--admin' : '');
                    ?>
                        <a href="<?= $feUrl ?>" class="<?= $feStubClass ?>" data-card-idx="<?= $idx ?>">
                            <div class="vn-featured-img-box">
                                <img src="<?= e($feImg) ?>" alt="<?= e($fe['name']) ?>" class="vn-featured-img" loading="lazy" decoding="async">
                                <?php if ($isAdminFeatured): ?>
                                    <span class="vn-featured-ribbon">Featured</span>
                                <?php endif; ?>
                            </div>
                            <div class="vn-featured-details">
                                <div>
                                    <div class="vn-stub-tag-row">
                                        <span class="vn-tag <?= $feTagClass ?>"><?= $feTagLabel ?></span>
                                        <span class="vn-tag"><?= e($fe['category'] ?? 'Event') ?></span>
                                    </div>
                                    <h3 class="vn-featured-title"><?= e($fe['name']) ?></h3>
                                    <div class="vn-meta-list">
                                        <div class="vn-meta-item">
                                            <strong><?= $feDate ?></strong>
                                        </div>
                                        <div class="vn-meta-item">
                                            <span><?= e($fe['location']) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="vn-stub-footer">
                                    <div class="vn-price-stamp">
                                        <span class="vn-price-lbl">From</span>
                                        <span class="vn-price-val"><?= $feMinPrice ?></span>
                                    </div>
                                    <span class="vn-action-badge">
                                        <span>Get Tickets</span>
                                        <span class="vn-action-badge-arrow" aria-hidden="true">→</span>
                                    </span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if ($multiFeatured): ?>
                    <button type="button" class="vn-carousel-btn vn-carousel-btn--next" id="vn-carousel-next" aria-label="Next Highlight">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($multiFeatured): ?>
                <div class="vn-carousel-dots" id="vn-carousel-dots" role="tablist" aria-label="Featured highlight indicators">
                    <?php foreach ($featuredList as $idx => $fe): ?>
                        <button type="button" class="vn-carousel-dot <?= $idx === 0 ? 'active' : '' ?>" data-index="<?= $idx ?>" aria-label="Slide <?= $idx + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- ═══ 4. All Events Admission Roster ═══ -->
    <?php
        $events = view_array($events ?? []);
        $total = $total ?? count($events);
        $page = isset($page) ? max(1, (int) $page) : 1;
        $totalPages = isset($totalPages) ? max(1, (int) $totalPages) : 1;

        $headingTitle = 'Upcoming events';
        $headingNote = 'Book your tickets directly from verified hosts';

        if (!empty($search) && !empty($location)) {
            $headingTitle = 'Results for “' . e($search) . '” in ' . e($location);
        } elseif (!empty($search)) {
            $headingTitle = 'Results for “' . e($search) . '”';
        } elseif (!empty($location)) {
            $headingTitle = 'Events in ' . e($location);
        } elseif (!empty($category) && strtolower($category) !== 'all') {
            $headingTitle = e($category);
        }
    ?>
    <section class="vn-roster-section" id="events-section">
        <div class="vn-section-head vn-roster-head">
            <div class="vn-heading-wrap">
                <h2 class="vn-section-title"><?= $headingTitle ?></h2>
                <div class="vn-section-sub"><?= $headingNote ?></div>
            </div>

            <div class="vn-event-count">
                <?= count($events) ?> of <?= $total ?> event<?= $total !== 1 ? 's' : '' ?>
                <?= $totalPages > 1 ? " &middot; Page {$page} of {$totalPages}" : '' ?>
            </div>
        </div>

        <div class="vn-events-grid">
            <?php if (empty($events)): ?>
                <div class="vn-empty-card">
                    <span class="vn-empty-stamp">👀</span>
                    <h3 class="vn-empty-title">Nothing on the feed yet</h3>
                    <p class="vn-empty-text">
                        No upcoming drops matching those exact filters rn. Switch up your search or check out the full lineup.
                    </p>
                    <a href="{{ route('/') }}" class="vn-btn-primary">
                        Show Me Everything →
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($events as $ev):
                    $evUrl = event_url($ev);
                    $evImg = !empty($ev['image']) ? $ev['image'] : 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?w=1200&q=80&auto=format&fit=crop';
                    $minPrice = isset($ev['min_price']) && $ev['min_price'] !== null ? format_price($ev['min_price']) : 'Free Entry';
                    $evDate = date('M d, Y • g:i A', strtotime($ev['date']));
                    $passId = 'PASS-' . strtoupper(substr(md5($ev['id'] . ($ev['date'] ?? '')), 0, 6));
                    $evIsFeatured = !empty($ev['is_featured']);
                    $evTicketsSold = (int)($ev['tickets_sold'] ?? 0);
                    $evIsPopular = $evTicketsSold >= 5;
                    $evCardClass = 'vn-ticket-card' . ($evIsFeatured ? ' vn-ticket-card--featured' : ($evIsPopular ? ' vn-ticket-card--popular' : ''));
                ?>
                    <!-- Ticket Stub Card -->
                    <article class="<?= $evCardClass ?>">
                        <div class="vn-card-thumb-wrap">
                            <img src="<?= e($evImg) ?>" alt="<?= e($ev['name']) ?>" class="vn-card-thumb" loading="lazy" decoding="async">
                            <div class="vn-card-top-tags">
                                <span class="vn-card-tag"><?= e($ev['category'] ?? 'Event') ?></span>
                                <span class="vn-card-price-pill"><?= $minPrice ?></span>
                            </div>
                            <?php if ($evIsFeatured): ?>
                                <span class="vn-card-status-badge vn-card-status-badge--featured">Featured</span>
                            <?php elseif ($evIsPopular): ?>
                                <span class="vn-card-status-badge vn-card-status-badge--popular">Popular</span>
                            <?php endif; ?>
                        </div>

                        <div class="vn-card-body">
                            <div class="vn-card-content">
                                <div class="vn-card-date-stamp">
                                    <span><?= $evDate ?></span>
                                </div>
                                <h3 class="vn-card-title" title="<?= e($ev['name']) ?>">
                                    <a href="<?= $evUrl ?>" class="vn-card-link">
                                        <?= e($ev['name']) ?>
                                    </a>
                                </h3>
                                <div class="vn-card-location" title="<?= e($ev['location']) ?>">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <span><?= e($ev['location']) ?></span>
                                </div>
                            </div>

                            <div class="vn-card-footer">
                                <span class="vn-card-pass-id"><?= $passId ?></span>
                                <a href="<?= $evUrl ?>" class="vn-card-cta-btn">
                                    <span>Get Tickets</span>
                                    <span>→</span>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- ═══ 5. Vintage Windowed Pagination ═══ -->
        <?php if ($totalPages > 1): ?>
            <?php
                $queryParams = [];
                if (!empty($search)) $queryParams['q'] = $search;
                if (!empty($location)) $queryParams['location'] = $location;
                if (!empty($category)) $queryParams['category'] = $category;

                $buildPageUrl = function($p) use ($queryParams) {
                    $queryParams['page'] = $p;
                    return route('/') . '?' . http_build_query($queryParams);
                };

                $range = pagination_range($page, $totalPages);
            ?>
            <nav class="vn-pagination" aria-label="Event results pages">
                <span class="vn-pagination-summary">Page <strong><?= $page ?></strong> of <?= $totalPages ?></span>
                <div class="vn-pagination-controls">
                <?php if ($page > 1): ?>
                    <a href="<?= $buildPageUrl($page - 1) ?>" class="vn-page-btn vn-page-btn--direction" aria-label="Previous page" rel="prev">
                        <span aria-hidden="true">&larr;</span><span>Previous</span>
                    </a>
                <?php else: ?>
                    <span class="vn-page-btn vn-page-btn--direction disabled" aria-disabled="true" aria-label="Previous page">
                        <span aria-hidden="true">&larr;</span><span>Previous</span>
                    </span>
                <?php endif; ?>

                <?php foreach ($range as $r): ?>
                    <?php if ($r === '...'): ?>
                        <span class="vn-page-dots" aria-hidden="true">&hellip;</span>
                    <?php elseif ($r == $page): ?>
                        <span class="vn-page-btn active" aria-current="page" aria-label="Page <?= $r ?>"><?= $r ?></span>
                    <?php else: ?>
                        <a href="<?= $buildPageUrl($r) ?>" class="vn-page-btn" aria-label="Page <?= $r ?>"><?= $r ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= $buildPageUrl($page + 1) ?>" class="vn-page-btn vn-page-btn--direction" aria-label="Next page" rel="next">
                        <span>Next</span><span aria-hidden="true">&rarr;</span>
                    </a>
                <?php else: ?>
                    <span class="vn-page-btn vn-page-btn--direction disabled" aria-disabled="true" aria-label="Next page">
                        <span>Next</span><span aria-hidden="true">&rarr;</span>
                    </span>
                <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    </section>

    <!-- ═══ 6. How Eventlyy Works ═══ -->
    <section class="vn-guide-section" id="how-it-works">
        <div class="vn-section-head">
            <h2 class="vn-section-title">How it works</h2>
            <p class="vn-section-sub">Simple ticket booking from discovery to door check-in.</p>
        </div>

        <div class="vn-steps-grid">
            <article class="vn-step-card">
                <div class="vn-step-header">
                    <span class="vn-step-number">01</span>
                </div>
                <h3 class="vn-step-title">Find your event</h3>
                <p class="vn-step-desc">
                    Browse concerts, conferences, workshops, and nightlife with transparent pricing and verified host profiles.
                </p>
            </article>

            <article class="vn-step-card highlight">
                <div class="vn-step-header">
                    <span class="vn-step-number">02</span>
                </div>
                <h3 class="vn-step-title">Pay in full or with layaway</h3>
                <p class="vn-step-desc">
                    Check out with card or bank transfer. On supported events, reserve your spot with a deposit and pay the rest before showtime.
                </p>
            </article>

            <article class="vn-step-card">
                <div class="vn-step-header">
                    <span class="vn-step-number">03</span>
                </div>
                <h3 class="vn-step-title">Walk right in</h3>
                <p class="vn-step-desc">
                    Your QR pass arrives instantly via email and your account—ready to scan at the gate in under a second.
                </p>
            </article>
        </div>
    </section>

    <!-- ═══ 7. Host on Eventlyy ═══ -->
    <section class="vn-creator-studio-section" id="host-studio">
        <div class="vn-studio-card">
            <div class="vn-studio-content">
                <h2 class="vn-studio-title">Built for event organizers</h2>
                <p class="vn-studio-desc">
                    Launch ticket sales in minutes—from intimate acoustic nights to multi-thousand-person festivals—with real-time analytics and direct bank payouts.
                </p>

                <div class="vn-studio-feature-list">
                    <div class="vn-s-feature-item">
                        <div>
                            <strong>Dedicated Flyer Pages</strong>
                            <p>Shareable, mobile-first event links built for Instagram, TikTok, and WhatsApp.</p>
                        </div>
                    </div>

                    <div class="vn-s-feature-item">
                        <div>
                            <strong>Transparent Escrow &amp; Payouts</strong>
                            <p>Track gross sales, fees, and request direct bank settlements from your dashboard.</p>
                        </div>
                    </div>

                    <div class="vn-s-feature-item">
                        <div>
                            <strong>Staff Gate Check-in</strong>
                            <p>Assign door scanners using any smartphone camera without exposing financial data.</p>
                        </div>
                    </div>

                    <div class="vn-s-feature-item">
                        <div>
                            <strong>Flexible Tiers &amp; Add-ons</strong>
                            <p>Sell Early Bird, VIP tables, group passes, and merchandise in one checkout flow.</p>
                        </div>
                    </div>
                </div>

                <div class="vn-studio-cta-row">
                    <?php if (app()->user && app()->user->isHost()): ?>
                        <a href="{{ route('host/event/create') }}" class="vn-btn-primary">
                            Create an Event →
                        </a>
                        <a href="{{ route('host/dashboard') }}" class="vn-btn-outline">
                            Host Dashboard
                        </a>
                    <?php else: ?>
                        <a href="{{ route('register') }}" class="vn-btn-primary">
                            Start Hosting →
                        </a>
                        <a href="{{ route('about') }}" class="vn-btn-outline">
                            Learn More
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Studio Stat Sidebox -->
            <div class="vn-studio-stat-box">
                <div class="vn-s-stat-card">
                    <span class="vn-s-stat-num">0%</span>
                    <span class="vn-s-stat-label">Monthly Fees</span>
                    <small>Pay only when you sell</small>
                </div>
                <div class="vn-s-stat-card">
                    <span class="vn-s-stat-num">&lt; 3m</span>
                    <span class="vn-s-stat-label">Setup Time</span>
                    <small>Publish in minutes</small>
                </div>
                <div class="vn-s-stat-card">
                    <span class="vn-s-stat-num">100%</span>
                    <span class="vn-s-stat-label">Mobile Check-in</span>
                    <small>No extra hardware</small>
                </div>
                <div class="vn-s-stat-card">
                    <span class="vn-s-stat-num">24/7</span>
                    <span class="vn-s-stat-label">Instant Delivery</span>
                    <small>Email &amp; QR passes</small>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══ 8. Frequently Asked Questions ═══ -->
    <section class="vn-faq-section" id="faqs-section">
        <div class="vn-section-head">
            <h2 class="vn-section-title">Frequently asked questions</h2>
            <p class="vn-section-sub">Quick answers about tickets, payments, transfers, and host payouts.</p>
        </div>

        <div class="vn-faq-accordion" role="region" aria-label="Frequently Asked Questions list">
            <details class="vn-faq-item" name="home-faq">
                <summary>How do I receive and access my ticket after booking?</summary>
                <div class="vn-faq-body">
                    Your digital ticket is generated instantaneously once payment is confirmed. You'll receive a confirmation email with a scannable high-contrast QR pass, plus instant WhatsApp/SMS delivery if selected at checkout. You can also view and download all your passes anytime by logging into your Eventlyy dashboard under "My Tickets". Offline saving is fully supported!
                </div>
            </details>

            <details class="vn-faq-item" name="home-faq">
                <summary>What is Layaway (Partial Payment) and how does it work?</summary>
                <div class="vn-faq-body">
                    For events that enable Layaway, you don't have to pay the full price upfront. You can put down a deposit to lock in your ticket at today's price (protecting you from price increases and sold-out tiers). You can then pay off the remaining balance anytime before the event starts. Once fully paid, your scannable gate QR pass is automatically unlocked.
                </div>
            </details>

            <details class="vn-faq-item" name="home-faq">
                <summary>Can I transfer or give my ticket to a friend if I can't attend?</summary>
                <div class="vn-faq-body">
                    Yes! Eventlyy features a built-in 1-Click Ticket Transfer system. Simply open your ticket in your account, tap "Transfer Ticket", and enter your friend's email address. A brand new QR ticket with fresh security credentials will be issued to them, while your old ticket is securely deactivated to prevent duplicate entries.
                </div>
            </details>

            <details class="vn-faq-item" name="home-faq">
                <summary>How does gate check-in work at the venue entrance?</summary>
                <div class="vn-faq-body">
                    At the door, display your ticket's digital QR pass on your smartphone screen (turn screen brightness up for maximum speed). The door crew or bouncers will scan it with their phone camera scanner. The system verifies the pass in under one second, confirms admission tier, and marks the pass as admitted. No printed paper needed!
                </div>
            </details>

            <details class="vn-faq-item" name="home-faq">
                <summary>How and when do event hosts withdraw their ticket revenue?</summary>
                <div class="vn-faq-body">
                    Eventlyy tracks all ticket revenue in transparent escrow accounts on a per-event basis. Hosts can request early escrow withdrawals for operational costs (such as venue booking and artist deposits) or request full final settlement to their verified bank account once the event concludes. All records, transaction logs, and platform fees are clearly itemized in the host dashboard.
                </div>
            </details>

            <details class="vn-faq-item" name="home-faq">
                <summary>Are Eventlyy tickets authentic and protected against secondary scams?</summary>
                <div class="vn-faq-body">
                    100% yes. Every single ticket is cryptographically generated with unique hash signatures, individual reference codes, and an optional 4-digit Security PIN. Once scanned and checked in at the door, the ticket is permanently marked as used and cannot be reused or duplicated. When you buy on Eventlyy, you are buying authentic passes directly from the event creator.
                </div>
            </details>
        </div>
    </section>

    <!-- ═══ 11. Final Call-to-Action Salon ═══ -->
    <section class="vn-host-salon" style="margin-top: 3.5rem;">
        <span class="vn-host-eyebrow">✦ Be Part of the Culture ✦</span>
        <h2 class="vn-host-title">Ready to experience what's on?</h2>
        <p class="vn-host-desc">
            Join thousands of eventgoers discovering concerts, summits, and nightlife daily. Or host your own crowd and go live in minutes.
        </p>
        <div class="vn-host-actions">
            <a href="#events-section" class="vn-btn-primary">
                Explore All Upcoming Drops ↓
            </a>
            <?php if (app()->user && app()->user->isHost()): ?>
                <a href="{{ route('host/event/create') }}" class="vn-btn-outline">
                    Host an Event →
                </a>
            <?php else: ?>
                <a href="{{ route('register') }}" class="vn-btn-outline">
                    Sign Up to Host →
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- ═══ 12. Search & Filter Discovery Modal ═══ -->
    <div id="vn-search-modal" class="vn-modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="vn-modal-title">
        <div class="vn-modal-scrim" id="vn-modal-scrim"></div>
        <div class="vn-modal-card" role="document">
            
            <!-- Modal Top Bar -->
            <div class="vn-modal-head">
                <div class="vn-modal-seal-row">
                    <span class="vn-modal-seal-badge">Search &amp; Filter</span>
                    <button type="button" class="vn-modal-close-btn" id="vn-close-search-modal" aria-label="Close search modal">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                        <span class="vn-modal-esc-hint">ESC</span>
                    </button>
                </div>
                <h3 id="vn-modal-title" class="vn-modal-heading">Find an event</h3>
                <p class="vn-modal-sub">Filter by keyword, city, or category.</p>
            </div>

            <!-- Modal Search Form -->
            <form id="vn-modal-form" method="GET" action="{{ route('/') }}" class="vn-modal-body">
                
                <!-- 1. Master Keyword Input -->
                <div class="vn-mfield">
                    <label for="vn-m-input-q" class="vn-mlabel">
                        <span>What are you looking for?</span>
                        <span class="vn-mlabel-sub">Artist, venue, DJ, party or festival name</span>
                    </label>
                    <div class="vn-minput-box">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="vn-minput-icon">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" name="q" id="vn-m-input-q" class="vn-minput" placeholder="e.g. Afrobeats Night, Rooftop Party, AI Summit..." value="<?= e($search ?? '') ?>" autocomplete="off">
                        <button type="button" id="vn-m-clear-q" class="vn-mclear-btn<?= !empty($search) ? ' visible' : '' ?>" aria-label="Clear query input" title="Clear text">
                            ✕
                        </button>
                    </div>
                </div>

                <!-- 2. Location Quick Selector & Dropdown -->
                <div class="vn-mfield">
                    <div class="vn-mlabel-row">
                        <label class="vn-mlabel" for="vn-m-select-loc">
                            <span>Where are you pulling up?</span>
                        </label>
                        <span class="vn-mlabel-badge" id="vn-m-current-loc-badge"><?= !empty($location) ? e($location) : 'All Regions' ?></span>
                    </div>

                    <!-- Fast Location Touch Pills -->
                    <div class="vn-mloc-chips">
                        <button type="button" class="vn-mloc-chip<?= empty($location) ? ' active' : '' ?>" data-loc="">
                            All Regions
                        </button>
                        <?php if (!empty($locations)): ?>
                            <?php 
                            $locCount = 0;
                            foreach ($locations as $loc): 
                                if (++$locCount > 5) break;
                            ?>
                                <button type="button" class="vn-mloc-chip<?= ($location ?? '') === $loc ? ' active' : '' ?>" data-loc="<?= e($loc) ?>">
                                    📍 <?= e($loc) ?>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Custom Native Select for All Other Locations -->
                    <div class="vn-mselect-wrap">
                        <select name="location" id="vn-m-select-loc" class="vn-mselect">
                            <option value="">Pick a specific city or region...</option>
                            <?php if (!empty($locations)): ?>
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?= e($loc) ?>" <?= ($location ?? '') === $loc ? 'selected' : '' ?>>
                                        📍 <?= e($loc) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="vn-mselect-arrow" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                </div>

                <!-- 3. Discipline / Category Tiles -->
                <div class="vn-mfield">
                    <label class="vn-mlabel">
                        <span>What's the energy?</span>
                    </label>
                    <div class="vn-mcat-grid">
                        <?php 
                        $modalIcons = [
                            'All' => '✦',
                            'Concerts' => '🎵',
                            'Tech' => '⚡',
                            'Comedy' => '🎭',
                            'Sports' => '🏆',
                            'Theater' => '🎪',
                            'Family' => '🌿',
                            'Art & Wine' => '🍷',
                            'Parties & Festivals' => '🎉',
                            'Workshops & Classes' => '🛠️',
                            'Networking' => '🤝',
                            'Business & Finance' => '💼',
                            'Conferences & Summits' => '🎤',
                            'Food & Drink' => '🍽️',
                            'Health & Wellness' => '🧘',
                            'Fashion & Beauty' => '👗',
                            'Film & Media' => '🎬',
                            'Gaming & Esports' => '🎮',
                            'Education & Academia' => '📚',
                            'Charity & Fundraising' => '🎗️',
                            'Religion & Spirituality' => '🕊️',
                            'Travel & Outdoor' => '🏕️',
                            'Nightlife & Clubbing' => '🪩',
                            'Cultural & Heritage' => '🏛️',
                            'Exhibitions & Trade Shows' => '🖼️',
                            'Other' => '✨',
                        ];
                        foreach ($categories ?? [] as $cat):
                            $isCatMatch = (empty($category) && $cat === 'All') || (strtolower($category ?? '') === strtolower($cat));
                        ?>
                            <label class="vn-mcat-item<?= $isCatMatch ? ' active' : '' ?>">
                                <input type="radio" name="category" value="<?= e($cat) ?>" <?= $isCatMatch ? 'checked' : '' ?> class="vn-mcat-radio">
                                <span class="vn-mcat-icon"><?= $modalIcons[$cat] ?? '✦' ?></span>
                                <span class="vn-mcat-title"><?= e($cat) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Modal Action Footer -->
                <div class="vn-modal-foot">
                    <a href="{{ route('/') }}" class="vn-modal-clear-link">
                        <span>Clear All Filters</span>
                    </a>
                    <div class="vn-modal-cta-group">
                        <button type="button" class="vn-modal-cancel-btn" id="vn-m-cancel-btn">
                            Cancel
                        </button>
                        <button type="submit" class="vn-modal-submit-btn">
                            <span>Find My Plans →</span>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ── 1. Search Concierge Modal Controller ──
    const searchModal = document.getElementById('vn-search-modal');
    const openModalBtn = document.getElementById('vn-open-search-modal');
    const closeModalBtn = document.getElementById('vn-close-search-modal');
    const cancelModalBtn = document.getElementById('vn-m-cancel-btn');
    const modalScrim = document.getElementById('vn-modal-scrim');
    const modalQueryInput = document.getElementById('vn-m-input-q');
    const modalClearQueryBtn = document.getElementById('vn-m-clear-q');
    const modalLocSelect = document.getElementById('vn-m-select-loc');
    const locPills = document.querySelectorAll('.vn-mloc-chip');

    function openSearchModal() {
        if (!searchModal) return;
        searchModal.classList.add('is-open');
        searchModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('vn-modal-lock');
        setTimeout(() => {
            if (modalQueryInput) {
                modalQueryInput.focus();
                if (modalQueryInput.value) modalQueryInput.select();
            }
        }, 150);
    }

    function closeSearchModal() {
        if (!searchModal) return;
        searchModal.classList.remove('is-open');
        searchModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('vn-modal-lock');
        if (openModalBtn) openModalBtn.focus();
    }

    if (openModalBtn) openModalBtn.addEventListener('click', openSearchModal);
    if (closeModalBtn) closeModalBtn.addEventListener('click', closeSearchModal);
    if (cancelModalBtn) cancelModalBtn.addEventListener('click', closeSearchModal);
    if (modalScrim) modalScrim.addEventListener('click', closeSearchModal);

    // Keyboard Shortcuts: Command/Ctrl + K or / to open, ESC to close
    document.addEventListener('keydown', function(e) {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (searchModal && searchModal.classList.contains('is-open')) {
                closeSearchModal();
            } else {
                openSearchModal();
            }
        } else if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
            e.preventDefault();
            openSearchModal();
        } else if (e.key === 'Escape' && searchModal && searchModal.classList.contains('is-open')) {
            e.preventDefault();
            closeSearchModal();
        }
    });

    // Query Clear Button inside Modal
    if (modalQueryInput && modalClearQueryBtn) {
        modalQueryInput.addEventListener('input', function() {
            modalClearQueryBtn.classList.toggle('visible', this.value.trim().length > 0);
        });
        modalClearQueryBtn.addEventListener('click', function(e) {
            e.preventDefault();
            modalQueryInput.value = '';
            modalClearQueryBtn.classList.remove('visible');
            modalQueryInput.focus();
        });
    }

    // Location Pill Sync to Modal Select & Badge
    const locBadge = document.getElementById('vn-m-current-loc-badge');
    locPills.forEach(pill => {
        pill.addEventListener('click', function(e) {
            e.preventDefault();
            locPills.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            const chosenLoc = this.getAttribute('data-loc') || '';
            if (modalLocSelect) modalLocSelect.value = chosenLoc;
            if (locBadge) locBadge.textContent = chosenLoc ? chosenLoc : 'All Regions';
        });
    });

    // ── 2. Featured Highlights Carousel ──
    const carouselTrack = document.getElementById('vn-carousel-track');
    const prevBtn = document.getElementById('vn-carousel-prev');
    const nextBtn = document.getElementById('vn-carousel-next');
    const dots = document.querySelectorAll('.vn-carousel-dot');
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (carouselTrack && dots.length > 1) {
        let currentIdx = 0;
        const totalCards = dots.length;

        function updateCarousel(idx) {
            currentIdx = (idx + totalCards) % totalCards;
            const card = carouselTrack.querySelector(`[data-card-idx="${currentIdx}"]`);
            if (card) {
                const trackRect = carouselTrack.getBoundingClientRect();
                const cardRect = card.getBoundingClientRect();
                const scrollOffset = cardRect.left - trackRect.left + carouselTrack.scrollLeft;
                carouselTrack.scrollTo({ left: scrollOffset, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
            }
            dots.forEach((dot, i) => {
                dot.classList.toggle('active', i === currentIdx);
            });
        }

        if (prevBtn) prevBtn.addEventListener('click', () => { updateCarousel(currentIdx - 1); resetAutoPlay(); });
        if (nextBtn) nextBtn.addEventListener('click', () => { updateCarousel(currentIdx + 1); resetAutoPlay(); });
        dots.forEach((dot, idx) => {
            dot.addEventListener('click', () => { updateCarousel(idx); resetAutoPlay(); });
        });

        // Auto-play: advance every 6 seconds, pause on hover and when reduced motion is preferred.
        let autoPlayTimer = null;
        function stopAutoPlay() {
            if (autoPlayTimer !== null) {
                clearInterval(autoPlayTimer);
                autoPlayTimer = null;
            }
        }
        function startAutoPlay() {
            if (prefersReducedMotion || document.hidden) return;
            stopAutoPlay();
            autoPlayTimer = setInterval(() => updateCarousel(currentIdx + 1), 6000);
        }
        function resetAutoPlay() {
            startAutoPlay();
        }
        startAutoPlay();

        const carouselWrap = document.getElementById('vn-carousel-wrap');
        if (carouselWrap) {
            carouselWrap.addEventListener('mouseenter', stopAutoPlay);
            carouselWrap.addEventListener('mouseleave', startAutoPlay);
            // Touch support: pause on touch, resume on touch end
            carouselWrap.addEventListener('touchstart', stopAutoPlay, { passive: true });
            carouselWrap.addEventListener('touchend', startAutoPlay, { passive: true });
        }

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stopAutoPlay();
            else startAutoPlay();
        });
    }

    // ── 3. Smooth Anchor Scrolling for Quick-Jump Links ──
    document.querySelectorAll('.vn-anchor-pill').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId && targetId.startsWith('#')) {
                const targetEl = document.querySelector(targetId);
                if (targetEl) {
                    e.preventDefault();
                    targetEl.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });
    });

    // ── 4. Exclusive <details name> fallback for older browsers ──
    if (!Object.hasOwn(HTMLDetailsElement.prototype, "name")) {
        document.addEventListener("toggle", event => {
            const details = event.target;
            if (!(details instanceof HTMLDetailsElement) || !details.open || !details.hasAttribute("name")) return;

            const name = CSS.escape(details.getAttribute("name"));
            for (const other of document.querySelectorAll(`details[name="${name}"]`)) {
                if (other !== details) other.open = false;
            }
        }, { capture: true });
    }
});
</script>
@endsection
