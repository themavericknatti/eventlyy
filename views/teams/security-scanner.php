<?php

/**
 * Team Security Scanner Page
 *
 * Workstation task view for gate security and ticket scanners.
 * Implements real camera-based QR code scanning using html5-qrcode
 * with native photo capture fallback, manual code entry, and live log.
 * Optimized for high-speed scanning and outdoor visibility on mobile, tablet, and desktop.
 *
 * @package Evently
 * @subpackage Views/Teams
 * @author Your Name <Celio Natti>
 * @license MIT License
 * @version 2.2.0
 */

$checkedInCount = (int)($stats['checked_in'] ?? 0);
$totalTicketCount = (int)($stats['total_tickets'] ?? 0);
$pctScanned = $totalTicketCount > 0 ? min(100, round(($checkedInCount / $totalTicketCount) * 100, 1)) : 0;
?>

@extends('layouts/team')

@section('title')
Gate Security Scanner - <?= e($event['name'] ?? 'Evently') ?>
@endsection

@section('style')
<style>
/* ═══════════════════════════════════════════════════════════════════
   Security Scanner Scoped Component System (.sc-*)
   ═══════════════════════════════════════════════════════════════════ */
.sc-wrapper {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    max-width: 640px;
    margin: 0 auto;
    width: 100%;
}

/* ── Scanner Header ── */
.sc-header {
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.16);
    border-radius: 20px;
    padding: 1.25rem 1.4rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
}

.sc-header-left {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    min-width: 0;
}

.sc-header-title {
    margin: 0;
    font-size: clamp(1.15rem, 2.5vw, 1.4rem);
    font-weight: 800;
    color: rgb(var(--text));
    letter-spacing: -0.01em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sc-header-sub {
    margin: 0;
    font-size: 0.82rem;
    color: rgb(var(--muted));
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: wrap;
}

.sc-staff-badge {
    color: rgb(var(--text));
    font-weight: 700;
}

.sc-header-status {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.25);
    padding: 0.35rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 700;
    color: #10b981;
    flex-shrink: 0;
}

.sc-pulse-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10b981;
    animation: scPulse 1.8s infinite ease-in-out;
}

@keyframes scPulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.4; transform: scale(0.8); }
}

/* ── Quick Stats Grid ── */
.sc-stats-card {
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.16);
    border-radius: 18px;
    padding: 1.15rem 1.35rem;
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
}

.sc-stats-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.sc-stat-col {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.sc-stat-num {
    font-size: clamp(1.4rem, 3vw, 1.85rem);
    font-weight: 800;
    color: rgb(var(--text));
    line-height: 1.1;
}

.sc-stat-num.sc-green {
    color: #10b981;
}

.sc-stat-lbl {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: rgb(var(--muted));
}

.sc-progress-wrap {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}

.sc-progress-bar-bg {
    width: 100%;
    height: 8px;
    background: rgba(var(--muted), 0.14);
    border-radius: 9999px;
    overflow: hidden;
}

.sc-progress-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #059669);
    border-radius: 9999px;
    transition: width 0.3s ease;
}

.sc-progress-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.72rem;
    font-weight: 700;
    color: rgb(var(--muted));
}

/* ── Result Alert Banner ── */
.sc-alert {
    display: none;
    padding: 1rem 1.25rem;
    border-radius: 16px;
    text-align: center;
    font-weight: 700;
    font-size: 0.95rem;
    line-height: 1.4;
    animation: scAlertPop 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.sc-alert.alert-success {
    background: rgba(16, 185, 129, 0.14);
    color: #059669;
    border: 2px solid #10b981;
}

.sc-alert.alert-error {
    background: rgba(239, 68, 68, 0.14);
    color: #dc2626;
    border: 2px solid #ef4444;
}

.sc-alert.alert-warning {
    background: rgba(245, 158, 11, 0.14);
    color: #d97706;
    border: 2px solid #f59e0b;
}

/* ── Live Admission Result Card ── */
.sc-result-card {
    border-radius: 18px;
    padding: 1.2rem 1.35rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    animation: scAlertPop 0.22s ease-out;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05);
    margin-bottom: 1rem;
}

.sc-result-card.result-success {
    background: rgba(16, 185, 129, 0.12);
    border: 2px solid #10b981;
}

.sc-result-card.result-warning {
    background: rgba(245, 158, 11, 0.13);
    border: 2px solid #f59e0b;
}

.sc-result-card.result-error {
    background: rgba(239, 68, 68, 0.12);
    border: 2px solid #ef4444;
}

.sc-result-header {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex-wrap: wrap;
}

.sc-result-badges {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-left: auto;
}

.sc-badge-kind {
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    background: rgba(11, 115, 102, 0.12);
    color: #0B7366;
    border: 1px solid rgba(11, 115, 102, 0.25);
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

.sc-badge-role {
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.2rem 0.55rem;
    border-radius: 999px;
    background: rgba(14, 165, 233, 0.12);
    color: #0284c7;
    border: 1px solid rgba(14, 165, 233, 0.25);
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

.sc-result-seating {
    margin-top: 0.5rem;
    padding: 0.6rem 0.85rem;
    background: rgba(16, 185, 129, 0.1);
    border: 1.5px dashed rgba(16, 185, 129, 0.45);
    border-radius: 10px;
    font-size: 0.92rem;
    font-weight: 800;
    color: #065f46;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.sc-result-companions {
    margin-top: 0.4rem;
    padding: 0.55rem 0.8rem;
    background: rgba(99, 102, 241, 0.08);
    border: 1px solid rgba(99, 102, 241, 0.2);
    border-radius: 10px;
    font-size: 0.82rem;
    color: #4338ca;
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}

.sc-result-icon {
    font-size: 1.3rem;
    font-weight: 900;
}

.sc-result-card.result-success .sc-result-icon,
.sc-result-card.result-success .sc-result-headline {
    color: #059669;
}

.sc-result-card.result-warning .sc-result-icon,
.sc-result-card.result-warning .sc-result-headline {
    color: #d97706;
}

.sc-result-card.result-error .sc-result-icon,
.sc-result-card.result-error .sc-result-headline {
    color: #dc2626;
}

.sc-result-headline {
    font-size: 0.95rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.sc-result-attendee {
    font-size: clamp(1.2rem, 3vw, 1.45rem);
    font-weight: 800;
    color: rgb(var(--text));
    line-height: 1.2;
}

.sc-result-meta {
    font-size: 0.88rem;
    font-weight: 600;
    color: rgb(var(--muted));
    margin-top: 0.2rem;
}

.sc-result-note {
    font-size: 0.84rem;
    font-weight: 700;
    margin-top: 0.35rem;
}

.sc-result-card.result-warning .sc-result-note {
    color: #b45309;
}

.sc-result-card.result-error .sc-result-note {
    color: #b91c1c;
}

.sc-result-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 0.25rem;
}

.sc-btn-next-scan {
    padding: 0.55rem 1.15rem;
    font-size: 0.86rem;
    font-weight: 800;
    border-radius: 10px;
    border: none;
    background: #0B7366;
    color: #ffffff;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: transform 0.15s ease, opacity 0.15s ease;
}

.sc-btn-next-scan:hover {
    opacity: 0.92;
}

.sc-btn-next-scan:active {
    transform: scale(0.97);
}

.sc-resume-countdown {
    font-size: 0.78rem;
    color: rgb(var(--muted));
    font-weight: 600;
}

@keyframes scAlertPop {
    from { transform: scale(0.94); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

/* ── Workstation Mode Toggle ── */
.sc-mode-nav {
    display: flex;
    background: rgba(var(--muted), 0.08);
    border-radius: 14px;
    padding: 4px;
    gap: 6px;
    border: 1px solid rgba(var(--muted), 0.12);
}

.sc-mode-btn {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    padding: 0.75rem 1rem;
    border-radius: 10px;
    border: none;
    background: transparent;
    color: rgb(var(--muted));
    font-size: 0.88rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
}

.sc-mode-btn:hover {
    color: rgb(var(--text));
}

.sc-mode-btn.active {
    background: rgb(var(--card));
    color: rgb(var(--text));
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
}

/* ── Scanner Main Container ── */
.sc-scanner-card {
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.16);
    border-radius: 20px;
    padding: 1.5rem;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
}

/* Viewfinder Wrap */
.sc-viewfinder-wrap {
    position: relative;
    width: 100%;
    margin: 0 auto;
}

#qr-reader {
    width: 100%;
    border-radius: 18px;
    overflow: hidden;
    border: 2px solid rgba(var(--brand), 0.35);
    background: #09090b;
    min-height: 290px;
    position: relative;
}

#qr-reader video {
    display: block;
    border-radius: 16px;
    width: 100% !important;
    height: auto !important;
    object-fit: contain;
}

.scanner-focus-ring {
    position: absolute;
    width: 50px;
    height: 50px;
    border: 2px solid #10b981;
    border-radius: 8px;
    pointer-events: none;
    z-index: 100;
    box-shadow: 0 0 12px rgba(16, 185, 129, 0.6);
    animation: scFocusPulse 0.45s ease-out forwards;
}

@keyframes scFocusPulse {
    0% { transform: scale(1.4); opacity: 0.8; }
    50% { transform: scale(0.9); opacity: 1; }
    100% { transform: scale(1); opacity: 0; }
}

#qr-reader__scan_region {
    background: #09090b;
}

#qr-reader__dashboard {
    padding: 0.5rem !important;
}

#qr-reader__dashboard_section_csr button,
#qr-reader__dashboard_section_swaplink {
    background: rgb(var(--brand)) !important;
    color: #ffffff !important;
    border: none !important;
    border-radius: 10px !important;
    padding: 0.55rem 1.1rem !important;
    font-weight: 700 !important;
    cursor: pointer !important;
    font-size: 0.85rem !important;
}

#qr-reader select {
    border-radius: 8px !important;
    padding: 0.4rem 0.6rem !important;
    border: 1px solid rgba(var(--muted), 0.25) !important;
    background: rgb(var(--card)) !important;
    color: rgb(var(--text)) !important;
    font-size: 0.85rem !important;
}

/* Camera Placeholder / Activation Box */
.sc-camera-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 290px;
    background: radial-gradient(circle at center, #18181b 0%, #09090b 100%);
    border-radius: 16px;
    color: #f4f4f5;
    text-align: center;
    padding: 2rem 1.5rem;
    box-sizing: border-box;
}

.sc-camera-icon {
    font-size: 2.8rem;
    margin-bottom: 0.75rem;
    opacity: 0.9;
}

.sc-camera-title {
    font-size: 1.15rem;
    font-weight: 800;
    margin: 0 0 0.35rem;
}

.sc-camera-desc {
    font-size: 0.84rem;
    color: #a1a1aa;
    margin: 0 0 1.25rem;
    max-width: 320px;
    line-height: 1.45;
}

.sc-btn-cam-start {
    background: linear-gradient(135deg, rgb(var(--brand)), rgba(var(--brand), 0.85));
    color: #ffffff;
    border: none;
    border-radius: 12px;
    padding: 0.75rem 1.6rem;
    font-weight: 800;
    font-size: 0.92rem;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(var(--brand), 0.35);
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: transform 0.18s ease;
}

.sc-btn-cam-start:hover {
    transform: translateY(-1px);
}

/* Photo Upload / Camera Roll Fallback */
.sc-photo-actions {
    display: flex;
    justify-content: center;
    margin-top: 1rem;
}

.sc-btn-upload {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.65rem 1.2rem;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
    background: rgba(var(--muted), 0.08);
    border: 1px solid rgba(var(--muted), 0.18);
    color: rgb(var(--text));
    transition: background 0.18s ease;
}

.sc-btn-upload:hover {
    background: rgba(var(--muted), 0.15);
}

/* ── Manual Code Entry Form ── */
.sc-manual-box {
    display: none;
    flex-direction: column;
    gap: 1rem;
    text-align: center;
}

.sc-manual-box.active {
    display: flex;
}

.sc-manual-info {
    font-size: 0.85rem;
    color: rgb(var(--muted));
    margin: 0;
}

.sc-manual-input {
    width: 100%;
    box-sizing: border-box;
    border-radius: 14px;
    padding: 1.1rem 1rem;
    border: 2px solid rgba(var(--muted), 0.2);
    background: rgb(var(--bg));
    color: rgb(var(--text));
    font-size: 1.5rem !important; /* 16px+ prevents iOS Safari zoom */
    font-weight: 800;
    text-align: center;
    letter-spacing: 0.08em;
    outline: none;
    text-transform: uppercase;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.sc-manual-input:focus {
    border-color: rgb(var(--brand));
    box-shadow: 0 0 0 3px rgba(var(--brand), 0.15);
}

.sc-btn-verify {
    width: 100%;
    height: 52px;
    border-radius: 14px;
    background: rgb(var(--brand));
    color: #ffffff;
    font-size: 1rem;
    font-weight: 800;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: opacity 0.18s ease;
}

.sc-btn-verify:hover {
    opacity: 0.92;
}

/* ── Scan History Log ── */
.sc-log-card {
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.16);
    border-radius: 20px;
    padding: 1.25rem 1.4rem;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
}

.sc-log-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.85rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid rgba(var(--muted), 0.1);
}

.sc-log-title {
    margin: 0;
    font-size: 0.95rem;
    font-weight: 800;
    color: rgb(var(--text));
}

.sc-btn-clear-log {
    background: transparent;
    border: none;
    font-size: 0.75rem;
    color: rgb(var(--muted));
    font-weight: 600;
    cursor: pointer;
    text-decoration: underline;
}

.sc-log-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    max-height: 280px;
    overflow-y: auto;
}

.sc-log-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    padding: 0.7rem 0.9rem;
    border-radius: 12px;
    background: rgba(var(--muted), 0.04);
    border: 1px solid rgba(var(--muted), 0.08);
    font-size: 0.85rem;
    animation: scSlideIn 0.2s ease;
}

@keyframes scSlideIn {
    from { transform: translateY(-6px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.sc-log-item-left {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    min-width: 0;
}

.sc-log-name {
    font-weight: 700;
    color: rgb(var(--text));
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sc-log-sub {
    font-size: 0.72rem;
    color: rgb(var(--muted));
}

.sc-log-badge {
    padding: 0.22rem 0.55rem;
    border-radius: 6px;
    font-size: 0.72rem;
    font-weight: 800;
    flex-shrink: 0;
    letter-spacing: 0.03em;
}

.sc-log-in {
    background: rgba(16, 185, 129, 0.12);
    color: #10b981;
}

.sc-log-deny {
    background: rgba(239, 68, 68, 0.12);
    color: #ef4444;
}

/* ── Processing Overlay ── */
.sc-processing {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.65);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10000;
}

.sc-processing-modal {
    background: rgb(var(--card));
    color: rgb(var(--text));
    border-radius: 18px;
    padding: 2rem 2.5rem;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.35);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
}

.sc-spinner {
    width: 42px;
    height: 42px;
    border: 3px solid rgba(var(--muted), 0.25);
    border-top-color: rgb(var(--brand));
    border-radius: 50%;
    animation: scSpin 0.75s linear infinite;
}

@keyframes scSpin {
    to { transform: rotate(360deg); }
}

/* ═══════════════════════════════════════════════════════════════════
   RESPONSIVENESS (Desktop, Tablet, Mobile)
   ═══════════════════════════════════════════════════════════════════ */
@media (max-width: 480px) {
    .sc-header {
        padding: 1rem;
        border-radius: 16px;
    }
    .sc-header-title {
        font-size: 1.15rem;
    }
    .sc-scanner-card {
        padding: 1.15rem;
        border-radius: 16px;
    }
    .sc-stats-card {
        padding: 1rem;
        border-radius: 16px;
    }
    .sc-stat-num {
        font-size: 1.35rem;
    }
    .sc-manual-input {
        font-size: 1.25rem !important;
        padding: 0.95rem 0.75rem;
    }
    .sc-camera-placeholder {
        padding: 1.5rem 1rem;
        min-height: 250px;
    }
    .sc-camera-icon {
        font-size: 2.2rem;
    }
    .sc-btn-cam-start {
        width: 100%;
        justify-content: center;
        height: 46px;
    }
    .sc-btn-upload {
        width: 100%;
        justify-content: center;
        height: 44px;
        box-sizing: border-box;
    }
    .sc-log-card {
        padding: 1rem;
        border-radius: 16px;
    }
}
</style>
@endsection

@section('content')
<div class="sc-wrapper">
    <!-- Scanner Header Compact -->
    <header class="sc-header">
        <div class="sc-header-left">
            <h1 class="sc-header-title"><?= e($event['name'] ?? 'Gate Security Scanner') ?></h1>
            <p class="sc-header-sub">
                Staff: <span class="sc-staff-badge"><?= e($staff['name'] ?? 'Staff') ?></span>
                (<?= e($role['name'] ?? 'Gate Scanner') ?>)
            </p>
        </div>
        <div class="sc-header-status">
            <span class="sc-pulse-dot"></span>
            <span>Online</span>
        </div>
    </header>

    <!-- Quick Entry Stats & Attendance Velocity -->
    <section class="sc-stats-card">
        <div class="sc-stats-row">
            <div class="sc-stat-col">
                <span class="sc-stat-num sc-green" id="my-scan-count"><?= number_format($checkedInCount) ?></span>
                <span class="sc-stat-lbl">Checked-In</span>
            </div>
            <div class="sc-stat-col">
                <span class="sc-stat-num"><?= number_format($totalTicketCount) ?></span>
                <span class="sc-stat-lbl">Total Capacity</span>
            </div>
        </div>
        <div class="sc-progress-wrap">
            <div class="sc-progress-bar-bg">
                <div class="sc-progress-bar-fill" id="scan-progress-bar" style="width: <?= $pctScanned ?>%;"></div>
            </div>
            <div class="sc-progress-meta">
                <span>Gate Flow</span>
                <span id="scan-pct-lbl"><?= $pctScanned ?>% checked-in</span>
            </div>
        </div>
    </section>

    <!-- Scanner Alert Box -->
    <div id="scan-alert" class="sc-alert"></div>

    <!-- Live Admission Result Card (Attendee Details & Gate Feedback) -->
    <div id="scan-result-card" class="sc-result-card" style="display:none;">
        <div class="sc-result-header">
            <span class="sc-result-icon" id="sc-result-icon">✓</span>
            <div class="sc-result-headline" id="sc-result-headline">ADMISSION GRANTED</div>
            <div id="sc-result-badges" class="sc-result-badges"></div>
        </div>
        <div class="sc-result-body">
            <div class="sc-result-attendee" id="sc-result-attendee">Attendee Name</div>
            <div class="sc-result-meta" id="sc-result-meta">Tier • Pass #EV-XXXXXXXX</div>
            
            <!-- Seating Details Pill -->
            <div id="sc-result-seating" class="sc-result-seating" style="display:none;"></div>
            
            <!-- Duo / Group Companions Pill -->
            <div id="sc-result-companions" class="sc-result-companions" style="display:none;"></div>

            <!-- Add-ons / Merchandise Notice -->
            <div class="sc-result-note" id="sc-result-note"></div>
        </div>
        <div class="sc-result-actions">
            <button type="button" class="sc-btn-next-scan" id="sc-btn-next-scan" onclick="resumeCameraScanner()">
                Scan Next Pass &rarr;
            </button>
            <span class="sc-resume-countdown" id="sc-resume-timer"></span>
        </div>
    </div>

    <!-- Scanner Module Card -->
    <section class="sc-scanner-card">
        <!-- Mode Toggle -->
        <nav class="sc-mode-nav">
            <button type="button" class="sc-mode-btn active" id="btn-mode-camera" onclick="switchMode('camera')">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                    <circle cx="12" cy="13" r="4"/>
                </svg>
                Live Camera
            </button>
            <button type="button" class="sc-mode-btn" id="btn-mode-manual" onclick="switchMode('manual')">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="4 7 4 4 20 4 20 7"/>
                    <line x1="9" y1="20" x2="15" y2="20"/>
                    <line x1="12" y1="4" x2="12" y2="20"/>
                </svg>
                Manual Entry
            </button>
        </nav>

        <!-- Camera QR Scanner Mode -->
        <div id="camera-mode" style="margin-top:1.25rem;">
            <div class="sc-viewfinder-wrap" id="sc-viewfinder-wrap" title="Tap camera to focus">
                <div id="qr-reader">
                    <div class="sc-camera-placeholder" id="camera-init-box">
                        <div class="sc-camera-icon">📷</div>
                        <h2 class="sc-camera-title">Live QR Scanner</h2>
                        <p class="sc-camera-desc">Tap below to activate camera access and scan guest admission tickets automatically</p>
                        <button type="button" class="sc-btn-cam-start" onclick="startQrScanner()">
                            <span>📷</span> Activate Camera
                        </button>
                    </div>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:0.6rem; padding:0 0.35rem;">
                <small style="color:rgb(var(--muted)); font-size:0.78rem;">💡 Tap viewfinder to trigger autofocus</small>
                <button type="button" id="sec-torch-toggle-btn" onclick="toggleSecurityTorch()" class="sc-btn-upload" style="display:none; padding:0.35rem 0.85rem; font-size:0.8rem; font-weight:700; border-radius:8px;" title="Toggle Flashlight">
                    ⚡ Torch
                </button>
            </div>

            <!-- Snap Photo / Upload Image Fallback -->
            <div class="sc-photo-actions">
                <label class="sc-btn-upload">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <polyline points="21 15 16 10 5 21"/>
                    </svg>
                    Snap Photo / Upload QR Image
                    <input type="file" id="qr-file-input" accept="image/*" capture="environment" onchange="scanQrFromPhoto(this)" style="display:none;">
                </label>
            </div>
        </div>

        <!-- Manual Code Entry Mode -->
        <div id="manual-mode" class="sc-manual-box" style="margin-top:1.25rem;">
            <p class="sc-manual-info">
                Type the ticket pass code printed on the attendee ticket or digital pass
            </p>
            <form id="sec-manual-form" onsubmit="verifyManualCode(event)">
                <input id="sec-code-input" name="code" type="text"
                    class="sc-manual-input"
                    placeholder="e.g. EV-1001"
                    required autocomplete="off"
                    aria-label="Ticket code input" />
                <button type="submit" class="sc-btn-verify" style="margin-top: 0.85rem;">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                    Verify &amp; Admit Guest
                </button>
            </form>
        </div>
    </section>

    <!-- Scan History Log -->
    <section class="sc-log-card">
        <div class="sc-log-head">
            <h2 class="sc-log-title">Live Gate Scan History</h2>
            <button type="button" class="sc-btn-clear-log" onclick="clearScanLog()">Clear Log</button>
        </div>
        <div class="sc-log-list" id="scan-log-container">
            <div class="sc-log-item">
                <div class="sc-log-item-left">
                    <span class="sc-log-name">Workstation Scanner Active</span>
                    <span class="sc-log-sub">Ready to verify admissions • <?= date('H:i') ?></span>
                </div>
                <span class="sc-log-badge sc-log-in">READY</span>
            </div>
        </div>
    </section>

    <!-- Processing Overlay (hidden) -->
    <div id="scan-processing" class="sc-processing" style="display:none;">
        <div class="sc-processing-modal">
            <div class="sc-spinner"></div>
            <div style="font-weight:700; font-size:0.95rem;">Verifying admission ticket...</div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
// -- CSRF Token & Routes --
var CSRF_TOKEN = '<?= csrf_token() ?>';
var VERIFY_URL = '<?= route("/teams/verify-ticket") ?>';
var TOTAL_CAPACITY = <?= (int)($stats['total_tickets'] ?? 0) ?>;
var resumeTimerInterval = null;

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function formatNumber(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function renderCameraError(msg) {
    var readerEl = document.getElementById('qr-reader');
    if (!readerEl) return;
    readerEl.innerHTML = '<div class="sc-camera-placeholder">' +
        '<div style="font-size:2.5rem; margin-bottom:0.5rem; color:#ef4444;">??</div>' +
        '<strong style="color:#ef4444; font-size:1rem; margin-bottom:0.35rem;">Camera Access Notice</strong>' +
        '<p class="sc-camera-desc">' + escapeHtml(msg) + '</p>' +
        '<div style="display:flex; gap:0.6rem; flex-wrap:wrap; justify-content:center;">' +
        '<button type="button" class="sc-btn-cam-start" onclick="startQrScanner()" style="padding:0.5rem 1.1rem; font-size:0.85rem;">Retry Camera</button>' +
        '<button type="button" class="sc-btn-upload" onclick="switchMode(\'manual\')">Manual Entry</button>' +
        '</div></div>';
}

function showScanAlert(msg, isSuccess, statusType) {
    var alertBox = document.getElementById('scan-alert');
    if (!alertBox) return;
    alertBox.style.display = 'block';
    alertBox.className = 'sc-alert ' + (isSuccess ? 'alert-success' : (statusType === 'duplicate' ? 'alert-warning' : 'alert-error'));
    alertBox.textContent = msg;
    setTimeout(function() { alertBox.style.display = 'none'; }, 5000);
}

function handleScanResponse(data, code) {
    var statusType = data.status || (data.success ? 'success' : 'error');
    var ticket = data.ticket || null;
    var attendeeName = ticket ? (ticket.attendee_name || 'Attendee') : 'Guest';
    var typeName = ticket ? (ticket.ticket_type_name || ticket.ticket_type || 'General Admission') : 'Admission Pass';
    var displayCode = ticket ? (ticket.id || code) : code;

    if (data.success) {
        EventlyyScanner.playSound('success');
        EventlyyScanner.vibrate('success');
    } else if (statusType === 'duplicate') {
        EventlyyScanner.playSound('duplicate');
        EventlyyScanner.vibrate('duplicate');
    } else {
        EventlyyScanner.playSound('error');
        EventlyyScanner.vibrate('error');
    }

    var resultCard = document.getElementById('scan-result-card');
    if (resultCard) {
        resultCard.style.display = 'flex';
        var iconEl = document.getElementById('sc-result-icon');
        var headlineEl = document.getElementById('sc-result-headline');
        var nameEl = document.getElementById('sc-result-attendee');
        var metaEl = document.getElementById('sc-result-meta');
        var noteEl = document.getElementById('sc-result-note');
        var badgesEl = document.getElementById('sc-result-badges');
        var seatingEl = document.getElementById('sc-result-seating');
        var companionsEl = document.getElementById('sc-result-companions');

        if (badgesEl) badgesEl.innerHTML = '';
        if (seatingEl) { seatingEl.style.display = 'none'; seatingEl.innerHTML = ''; }
        if (companionsEl) { companionsEl.style.display = 'none'; companionsEl.innerHTML = ''; }

        if (data.success) {
            resultCard.className = 'sc-result-card result-success';
            if (iconEl) iconEl.textContent = '?';
            if (headlineEl) headlineEl.textContent = 'ADMIT ATTENDEE';
            if (nameEl) nameEl.textContent = attendeeName;
            if (metaEl) metaEl.textContent = typeName + ' � #' + displayCode;
            if (noteEl) noteEl.textContent = data.message || 'Pass verified and checked in.';
        } else if (statusType === 'duplicate') {
            resultCard.className = 'sc-result-card result-warning';
            if (iconEl) iconEl.textContent = '?';
            if (headlineEl) headlineEl.textContent = 'ALREADY CHECKED IN';
            if (nameEl) nameEl.textContent = attendeeName;
            if (metaEl) metaEl.textContent = typeName + ' � #' + displayCode;
            if (noteEl) noteEl.textContent = data.message || 'Duplicate scan blocked.';
        } else if (statusType === 'layaway_incomplete') {
            resultCard.className = 'sc-result-card result-warning';
            if (iconEl) iconEl.textContent = '?';
            if (headlineEl) headlineEl.textContent = 'LAYAWAY PAYMENT INCOMPLETE';
            if (nameEl) nameEl.textContent = attendeeName;
            if (metaEl) metaEl.textContent = typeName + ' � #' + displayCode;
            if (noteEl) noteEl.textContent = data.message || 'Installment balance is not fully paid.';
        } else {
            resultCard.className = 'sc-result-card result-error';
            if (iconEl) iconEl.textContent = '?';
            if (headlineEl) headlineEl.textContent = 'ENTRY DENIED';
            if (nameEl) nameEl.textContent = attendeeName !== 'Guest' ? attendeeName : ('Code: ' + code);
            if (metaEl) metaEl.textContent = '#' + displayCode;
            if (noteEl) noteEl.textContent = data.message || 'Ticket code is invalid or cancelled.';
        }

        if (ticket) {
            var kind = ticket.ticket_kind || 'standard';
            var kindIcons = { standard: '??', duo: '??', group: '??', seated: '???' };
            var kindLabels = { standard: 'Standard Pass', duo: 'Duo Pass (Admits 2)', group: 'Group Pass', seated: 'Reserved Seating' };
            if (badgesEl) {
                var kindHtml = '<span class="sc-badge-kind">' + (kindIcons[kind] || '??') + ' ' + (kindLabels[kind] || kind) + '</span>';
                if (ticket.attendee_role && ticket.attendee_role !== 'primary') {
                    var roleLabel = ticket.attendee_role === 'plus_one' ? '?? Plus-One Guest' : '?? Group Member';
                    kindHtml += '<span class="sc-badge-role">' + roleLabel + '</span>';
                }
                badgesEl.innerHTML = kindHtml;
            }

            var seatDisplay = ticket.seat_display || '';
            if (!seatDisplay && (ticket.assigned_seat || ticket.section_name || ticket.row_name)) {
                var sParts = [];
                if (ticket.section_name) sParts.push('Sec ' + ticket.section_name);
                if (ticket.row_name) sParts.push('Row ' + ticket.row_name);
                if (ticket.assigned_seat) sParts.push('Seat ' + ticket.assigned_seat);
                seatDisplay = sParts.join(' � ');
            }
            if (seatDisplay && seatingEl) {
                seatingEl.style.display = 'flex';
                seatingEl.innerHTML = '<span>??</span> <strong>' + escapeHtml(seatDisplay) + '</strong> <span style="font-size:0.75rem; font-weight:600; opacity:0.85; margin-left:auto;">Direct to Usher</span>';
            }

            if (ticket.companions && ticket.companions.length > 0 && companionsEl) {
                companionsEl.style.display = 'flex';
                var compHtml = '<div style="font-weight:700; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">Group / Companion Status</div>';
                ticket.companions.forEach(function(comp) {
                    var cState = comp.checked_in == 1 ? '<span style="color:#059669; font-weight:700;">? In Venue</span>' : '<span style="color:#d97706; font-weight:600;">? Awaiting Entry</span>';
                    var cSeat = comp.assigned_seat ? (' � Seat: ' + comp.assigned_seat) : '';
                    compHtml += '<div style="display:flex; justify-content:space-between; align-items:center;">' +
                        '<span>' + escapeHtml(comp.attendee_name || 'Companion') + cSeat + '</span>' +
                        cState + '</div>';
                });
                companionsEl.innerHTML = compHtml;
            }
        }

        var secondsLeft = 3;
        var timerEl = document.getElementById('sc-resume-timer');
        if (timerEl) timerEl.textContent = 'Resuming in ' + secondsLeft + 's...';
        if (resumeTimerInterval) clearInterval(resumeTimerInterval);
        resumeTimerInterval = setInterval(function() {
            secondsLeft--;
            if (secondsLeft > 0) {
                if (timerEl) timerEl.textContent = 'Resuming in ' + secondsLeft + 's...';
            } else {
                resumeCameraScanner();
            }
        }, 1000);
    }

    var countEl = document.getElementById('my-scan-count');
    var barFill = document.getElementById('scan-progress-bar');
    var pctLbl = document.getElementById('scan-pct-lbl');
    var logContainer = document.getElementById('scan-log-container');

    if (data.success) {
        if (countEl) {
            var current = parseInt(countEl.textContent.replace(/,/g, '') || '0', 10) || 0;
            var nextCount = current + 1;
            countEl.textContent = formatNumber(nextCount);
            if (TOTAL_CAPACITY > 0 && barFill && pctLbl) {
                var newPct = Math.min(100, Math.round((nextCount / TOTAL_CAPACITY) * 100));
                barFill.style.width = newPct + '%';
                pctLbl.textContent = newPct + '% checked-in';
            }
        }
        if (logContainer) {
            var seatTag = (ticket && ticket.assigned_seat) ? (' � ?? Seat ' + escapeHtml(ticket.assigned_seat)) : '';
            var roleTag = (ticket && ticket.attendee_role && ticket.attendee_role !== 'primary') ? (' � ' + (ticket.attendee_role === 'plus_one' ? '?? Plus-One' : '?? Group')) : '';
            logContainer.insertAdjacentHTML('afterbegin',
                '<div class="sc-log-item">' +
                '<div class="sc-log-item-left"><span class="sc-log-name">' + escapeHtml(attendeeName) + '</span>' +
                '<span class="sc-log-sub">#' + escapeHtml(String(displayCode)) + ' � ' + escapeHtml(typeName) + seatTag + roleTag + ' � ' + new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit', second:'2-digit'}) + '</span></div>' +
                '<span class="sc-log-badge sc-log-in">? ADMIT</span></div>'
            );
        }
    } else if (logContainer) {
        var badgeClass = statusType === 'duplicate' ? 'sc-log-warn' : 'sc-log-deny';
        var badgeLabel = statusType === 'duplicate' ? 'DUP' : 'DENY';
        logContainer.insertAdjacentHTML('afterbegin',
            '<div class="sc-log-item">' +
            '<div class="sc-log-item-left"><span class="sc-log-name">' + escapeHtml(attendeeName) + ' (#' + escapeHtml(displayCode) + ')</span>' +
            '<span class="sc-log-sub">' + escapeHtml(data.message || 'Check-in failed') + ' � ' + new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit', second:'2-digit'}) + '</span></div>' +
            '<span class="sc-log-badge ' + badgeClass + '">' + badgeLabel + '</span></div>'
        );
    }

    showScanAlert(data.message || (data.success ? 'Admitted' : 'Entry denied'), !!data.success, statusType);
}

var secScanner = window.EventlyyScanner
    ? window.EventlyyScanner.createController({
        containerId: 'qr-reader',
        focusWrapperId: 'sc-viewfinder-wrap',
        torchBtnId: 'sec-torch-toggle-btn',
        cooldownMs: 2600,
        onError: renderCameraError,
        onVerify: function(code) {
            var processingOverlay = document.getElementById('scan-processing');
            if (processingOverlay) processingOverlay.style.display = 'flex';

            return EventlyyScanner.postVerifyJson(
                VERIFY_URL,
                { code: code, ticket_code: code },
                CSRF_TOKEN
            )
            .then(function(data) {
                handleScanResponse(data, code);
            })
            .catch(function(err) {
                EventlyyScanner.playSound('error');
                EventlyyScanner.vibrate('error');
                showScanAlert(err.message || 'Network error. Please check connection.', false, 'error');
            })
            .finally(function() {
                if (processingOverlay) processingOverlay.style.display = 'none';
            });
        }
    })
    : null;

function startQrScanner() {
    if (secScanner) secScanner.start();
}

function stopQrScanner() {
    if (secScanner) secScanner.stop();
}

function toggleSecurityTorch() {
    if (secScanner) secScanner.toggleTorch();
}

function resumeCameraScanner() {
    if (resumeTimerInterval) {
        clearInterval(resumeTimerInterval);
        resumeTimerInterval = null;
    }
    var resultCard = document.getElementById('scan-result-card');
    if (resultCard) resultCard.style.display = 'none';
    var timerEl = document.getElementById('sc-resume-timer');
    if (timerEl) timerEl.textContent = '';
    if (secScanner) secScanner.resumeNow();
}

function scanQrFromPhoto(input) {
    if (!secScanner || !input.files || !input.files.length) return;
    secScanner.scanFile(input.files[0])
        .catch(function() {
            showScanAlert('Could not detect a valid QR code in that photo. Please try again or enter the code manually.', false, 'error');
        })
        .finally(function() {
            input.value = '';
        });
}

function verifyManualCode(e) {
    e.preventDefault();
    var input = document.getElementById('sec-code-input');
    var code = input ? input.value.trim() : '';
    if (!code || !secScanner) return;
    secScanner.submitCode(code, false);
    if (input) input.value = '';
}

function switchMode(mode) {
    var cameraMode = document.getElementById('camera-mode');
    var manualMode = document.getElementById('manual-mode');
    var btnCamera = document.getElementById('btn-mode-camera');
    var btnManual = document.getElementById('btn-mode-manual');

    if (mode === 'manual') {
        cameraMode.style.display = 'none';
        manualMode.style.display = 'flex';
        manualMode.classList.add('active');
        btnCamera.classList.remove('active');
        btnManual.classList.add('active');
        stopQrScanner();
        var input = document.getElementById('sec-code-input');
        if (input) setTimeout(function() { input.focus(); }, 150);
    } else {
        cameraMode.style.display = 'block';
        manualMode.style.display = 'none';
        manualMode.classList.remove('active');
        btnCamera.classList.add('active');
        btnManual.classList.remove('active');
    }
}

function clearScanLog() {
    var logContainer = document.getElementById('scan-log-container');
    if (logContainer) {
        logContainer.innerHTML = '<div class="sc-log-item">' +
            '<div class="sc-log-item-left"><span class="sc-log-name">Log Cleared</span>' +
            '<span class="sc-log-sub">Ready for scanning � ' + new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) + '</span></div>' +
            '<span class="sc-log-badge sc-log-in">READY</span></div>';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var isSecure = window.isSecureContext || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
    if (isSecure) startQrScanner();
});

window.addEventListener('beforeunload', function() {
    stopQrScanner();
});
</script>
@endsection