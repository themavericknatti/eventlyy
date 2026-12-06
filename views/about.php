<?php

/**
 * About Page — Platform Story & Creator Ethos
 *
 * Vintage gazette & heritage aesthetic: letterpress typography,
 * antique parchment card structures, brass-burnished accents,
 * paired with a fresh, modern cultural flow.
 *
 * @package Eventlyy
 * @subpackage Views/About
 * @author Celio Natti
 * @version 4.1.0
 */

$siteTitle = site_setting('site_title', 'Eventlyy');
$siteDesc  = site_setting('site_description', 'A modern ticketing and event management ecosystem designed to help hosts and attendees connect seamlessly.');
$siteLogo  = site_setting('site_logo');
?>

@extends('layouts/main')

@section('title')
About <?= e($siteTitle) ?> — Real Moments. Unforgettable Drops.
@endsection

@section('content')
<div class="vn-ab-wrapper">

    <!-- ═══ Hero ═══ -->
    <header class="vn-ab-hero">
        <div class="vn-ab-hero-grid">
            <div class="vn-ab-hero-text">
                <span class="vn-ab-chapter">About <?= e($siteTitle) ?></span>

                <h1 class="vn-ab-title">
                    Live events, <em>made simple.</em>
                </h1>

                <p class="vn-ab-lead">
                    <strong><?= e($siteTitle) ?></strong> is built to make discovering events and buying tickets effortless. No hidden surprises at checkout, no fake passes at the door, and direct, transparent payouts for organizers.
                </p>

                <div class="vn-ab-seals">
                    <span class="vn-ab-seal">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        Instant QR Passes
                    </span>
                    <span class="vn-ab-seal">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        Direct Host Payouts
                    </span>
                    <span class="vn-ab-seal">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        Verified Gate Check-in
                    </span>
                </div>
            </div>

            <!-- Editorial Frame -->
            <div class="vn-ab-media">
                <div class="vn-ab-frame">
                    <div class="vn-ab-frame-inner">
                        <img src="{{ asset('img/evently_hero_graphic.png') }}" 
                             alt="<?= e($siteTitle) ?> Live Events" 
                             class="vn-ab-frame-img"
                             loading="lazy">
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- ═══ 3-Step Overview ═══ -->
    <section class="vn-ab-steps-section">
        <div class="vn-ab-head">
            <h2 class="vn-ab-head-title">How <?= e($siteTitle) ?> works</h2>
            <p class="vn-ab-head-desc">From finding an event to walking through the door.</p>
        </div>

        <div class="vn-ab-steps-grid">
            <div class="vn-ab-ticket-card">
                <span class="vn-ab-ticket-num">01</span>
                <div class="vn-ab-ticket-icon">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
                <h3 class="vn-ab-ticket-title">Discover</h3>
                <p class="vn-ab-ticket-desc">
                    Browse concerts, workshops, conferences, and local gatherings—or publish your own event in minutes.
                </p>
            </div>

            <div class="vn-ab-ticket-card">
                <span class="vn-ab-ticket-num">02</span>
                <div class="vn-ab-ticket-icon">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                        <circle cx="12" cy="12" r="2"></circle>
                        <path d="M6 12h.01M18 12h.01"></path>
                    </svg>
                </div>
                <h3 class="vn-ab-ticket-title">Book your pass</h3>
                <p class="vn-ab-ticket-desc">
                    Check out quickly with transparent pricing. Your QR pass is delivered to your email and account right away.
                </p>
            </div>

            <div class="vn-ab-ticket-card">
                <span class="vn-ab-ticket-num">03</span>
                <div class="vn-ab-ticket-icon">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <h3 class="vn-ab-ticket-title">Check in</h3>
                <p class="vn-ab-ticket-desc">
                    Show your QR pass at the entrance for fast camera verification with real-time duplicate protection.
                </p>
            </div>
        </div>
    </section>

    <!-- ═══ Core Principles ═══ -->
    <section class="vn-ab-values-section">
        <div class="vn-ab-head">
            <h2 class="vn-ab-head-title">What we care about</h2>
            <p class="vn-ab-head-desc">Tools built with respect for organizers and attendees.</p>
        </div>

        <div class="vn-ab-values-grid">
            <div class="vn-ab-value-card">
                <div class="vn-ab-value-icon vn-ab-value-icon--brass">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                </div>
                <h3 class="vn-ab-value-title">Verified tickets</h3>
                <p class="vn-ab-value-desc">
                    Every pass is cryptographically signed and checked at the gate so duplicate screenshots never get through.
                </p>
            </div>

            <div class="vn-ab-value-card">
                <div class="vn-ab-value-icon vn-ab-value-icon--forest">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                        <line x1="9" y1="9" x2="9.01" y2="9"></line>
                        <line x1="15" y1="9" x2="15.01" y2="9"></line>
                    </svg>
                </div>
                <h3 class="vn-ab-value-title">Fast checkout</h3>
                <p class="vn-ab-value-desc">
                    Clean, mobile-friendly checkout with easy ticket transfers and flexible layaway options on eligible events.
                </p>
            </div>

            <div class="vn-ab-value-card">
                <div class="vn-ab-value-icon vn-ab-value-icon--ink">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    </svg>
                </div>
                <h3 class="vn-ab-value-title">Fair host payouts</h3>
                <p class="vn-ab-value-desc">
                    Full control over ticket tiers, live sales analytics, door scanner staff roles, and direct bank payouts.
                </p>
            </div>
        </div>
    </section>

    <!-- ═══ Metrics Strip ═══ -->
    <section class="vn-ab-stats-section">
        <div class="vn-ab-ledger">
            <div class="vn-ab-ledger-grid">
                <div class="vn-ab-ledger-item">
                    <span class="vn-ab-ledger-val">50,000+</span>
                    <span class="vn-ab-ledger-label">Tickets Issued</span>
                </div>
                <div class="vn-ab-ledger-item">
                    <span class="vn-ab-ledger-val">99.9%</span>
                    <span class="vn-ab-ledger-label">Platform Uptime</span>
                </div>
                <div class="vn-ab-ledger-item">
                    <span class="vn-ab-ledger-val">4.9 / 5</span>
                    <span class="vn-ab-ledger-label">Host Rating</span>
                </div>
                <div class="vn-ab-ledger-item">
                    <span class="vn-ab-ledger-val">&lt; 2.5s</span>
                    <span class="vn-ab-ledger-label">Gate Scan Speed</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══ Partners & Sponsors Marquee Tape ═══ -->
    @include('partials/sponsors-tape')

    <!-- ═══ Call to Action ═══ -->
    <section class="vn-ab-cta">
        <div class="vn-ab-cta-inner">
            <h2 class="vn-ab-cta-title">Ready to host your next event?</h2>
            <p class="vn-ab-cta-desc">
                Join organizers and attendees who trust <strong><?= e($siteTitle) ?></strong> for ticketing and check-in.
            </p>

            <div class="vn-ab-cta-actions">
                <?php if (app()->user && app()->user->isHost()): ?>
                    <a href="{{ route('host/event/create') }}" class="vn-btn-brass">
                        Create an Event &rarr;
                    </a>
                <?php else: ?>
                    <a href="{{ route('register') }}" class="vn-btn-brass">
                        Start Hosting &rarr;
                    </a>
                <?php endif; ?>
                <a href="{{ route('/') }}" class="vn-btn-outline">
                    Browse Events
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
