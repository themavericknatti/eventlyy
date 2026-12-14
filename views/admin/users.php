<?php

/**
 * Admin Users
 *
 * This file contains the HTML markup for the admin users page of the application.
 *
 * @package Evently
 * @subpackage Views/Admin
 * @author Celio Natti
 * @license MIT License
 * @version 2.0.0
 */

$siteName = site_setting('site_title', 'Eventlyy');
?>

@extends('layouts/admin')

@section('title')
Admin Users - Manage Your <?= e($siteName) ?> Users
@endsection

@section('content')
<style>
/* ═══════════════════════════════════════════════════════════════════════
   Admin Users — Human-Crafted UI/UX Design System (.au-*)
   Cohesive Desktop Table (> 960px), Tablet 2-Col Grid (601-960px),
   and Mobile Single-Column Cards (<= 600px). Light & Dark mode native.
   ═══════════════════════════════════════════════════════════════════════ */

main.container:has(.au-page) {
    max-width: 100% !important;
    width: 100% !important;
    padding: clamp(16px, 2.2vw, 32px) clamp(16px, 2.8vw, 40px) 3.5rem !important;
    box-sizing: border-box;
}

.au-page {
    display: flex;
    flex-direction: column;
    gap: 1.35rem;
    padding-bottom: 2.5rem;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
    overflow-x: clip;
}

/* ─── Hero Header ──────────────────────────────────────────────────────── */
.au-hero {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 1.25rem;
    flex-wrap: wrap;
    padding: 1.5rem 1.75rem;
    border-radius: 22px;
    background: linear-gradient(135deg, rgba(var(--brand), 0.08) 0%, rgba(var(--card), 0.96) 55%, rgba(var(--card), 1) 100%);
    border: 1px solid rgba(var(--muted), 0.16);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
}

.au-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.28rem 0.72rem;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    background: rgba(var(--brand), 0.12);
    color: rgb(var(--brand));
    margin-bottom: 0.65rem;
}

.au-hero-title {
    margin: 0 0 0.35rem;
    font-size: clamp(1.45rem, 2.6vw, 1.95rem);
    font-weight: 900;
    letter-spacing: -0.025em;
    color: rgb(var(--text));
    line-height: 1.15;
}

.au-hero-sub {
    margin: 0;
    font-size: 0.9rem;
    color: rgb(var(--muted));
    line-height: 1.5;
    max-width: 640px;
}

.au-hero-meta {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.au-hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.45rem 0.85rem;
    border-radius: 12px;
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.16);
    font-size: 0.8rem;
    font-weight: 700;
    color: rgb(var(--text));
}

/* ─── Summary Stats Grid ───────────────────────────────────────────────── */
.admin-users-stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0.9rem;
}

.au-stat-card {
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.14);
    border-radius: 18px;
    padding: 1.1rem 1.15rem;
    display: flex;
    align-items: center;
    gap: 0.9rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.025);
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    min-width: 0;
}

.au-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
    border-color: rgba(var(--brand), 0.28);
}

.au-stat-card--alert {
    border-color: rgba(245, 158, 11, 0.45);
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.06), rgb(var(--card)));
}

.au-stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(var(--muted), 0.09);
    color: rgb(var(--text));
    flex-shrink: 0;
}

.au-stat-icon--brand { background: rgba(var(--brand), 0.12); color: rgb(var(--brand)); }
.au-stat-icon--success { background: rgba(16, 185, 129, 0.12); color: #10b981; }
.au-stat-icon--danger { background: rgba(239, 68, 68, 0.12); color: #ef4444; }
.au-stat-icon--warning { background: rgba(245, 158, 11, 0.14); color: #d97706; }

.au-stat-body {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.au-stat-num {
    font-size: 1.45rem;
    font-weight: 900;
    line-height: 1.15;
    color: rgb(var(--text));
    font-variant-numeric: tabular-nums;
}

.au-stat-lbl {
    font-size: 0.78rem;
    color: rgb(var(--muted));
    font-weight: 600;
    margin-top: 0.15rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.au-stat-link {
    font-size: 0.72rem;
    color: #d97706;
    font-weight: 800;
    text-decoration: none;
    margin-top: 0.25rem;
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
}
.au-stat-link:hover { text-decoration: underline; }

/* ─── Toolbar: Search & Filter ─────────────────────────────────────────── */
.au-toolbar-card {
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.14);
    border-radius: 18px;
    padding: 0.9rem 1.15rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.025);
}

.au-toolbar-form {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.au-search-wrap {
    flex: 1.4;
    min-width: 230px;
    position: relative;
    display: flex;
    align-items: center;
}

.au-search-wrap input[type="search"] {
    width: 100%;
    height: 42px;
    padding: 0 0.9rem 0 2.45rem;
    border-radius: 12px;
    border: 1px solid rgba(var(--muted), 0.22);
    background: rgb(var(--bg));
    color: rgb(var(--text));
    font-size: 0.88rem;
    font-family: inherit;
    box-sizing: border-box;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
}

.au-search-wrap input[type="search"]:focus,
.au-filter-group select:focus {
    outline: none;
    border-color: rgb(var(--brand));
    box-shadow: 0 0 0 3px rgba(var(--brand), 0.14);
}

.au-search-icon {
    position: absolute;
    left: 0.82rem;
    color: rgb(var(--muted));
    pointer-events: none;
}

.au-filter-group {
    display: flex;
    gap: 0.55rem;
    flex-wrap: wrap;
    align-items: center;
}

.au-filter-group select {
    height: 42px;
    padding: 0 0.85rem;
    border-radius: 12px;
    border: 1px solid rgba(var(--muted), 0.22);
    background: rgb(var(--bg));
    color: rgb(var(--text));
    font-size: 0.84rem;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    box-sizing: border-box;
}

.au-filter-submit {
    height: 42px;
    padding: 0 1.2rem;
    border-radius: 12px;
    border: none;
    background: rgb(var(--brand));
    color: #ffffff;
    font-size: 0.85rem;
    font-weight: 800;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.au-filter-submit:hover { opacity: 0.92; transform: translateY(-1px); }

.au-filter-reset {
    height: 42px;
    padding: 0 0.9rem;
    border-radius: 12px;
    border: 1px solid rgba(var(--muted), 0.22);
    background: transparent;
    color: rgb(var(--muted));
    font-size: 0.82rem;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
}
.au-filter-reset:hover { color: rgb(var(--text)); border-color: rgba(var(--muted), 0.4); }

/* ─── Directory Container ──────────────────────────────────────────────── */
.admin-users-table-section {
    background: rgb(var(--card));
    border: 1px solid rgba(var(--muted), 0.14);
    border-radius: 22px;
    padding: 1.35rem 1.5rem;
    box-shadow: 0 2px 14px rgba(0, 0, 0, 0.03);
}

.au-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.15rem;
    flex-wrap: wrap;
}

.au-table-title {
    margin: 0;
    font-size: 1.15rem;
    font-weight: 800;
    color: rgb(var(--text));
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.au-count-chip {
    font-size: 0.76rem;
    font-weight: 800;
    padding: 0.25rem 0.65rem;
    border-radius: 999px;
    background: rgba(var(--muted), 0.1);
    color: rgb(var(--muted));
}

.au-table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border: 1px solid rgba(var(--muted), 0.12);
    border-radius: 16px;
}

.au-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.88rem;
    text-align: left;
}

.au-table th {
    background: rgba(var(--muted), 0.05);
    color: rgb(var(--muted));
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.85rem 1rem;
    border-bottom: 1px solid rgba(var(--muted), 0.14);
    white-space: nowrap;
}

.au-table td {
    padding: 0.9rem 1rem;
    border-bottom: 1px solid rgba(var(--muted), 0.08);
    color: rgb(var(--text));
    vertical-align: middle;
}

.au-table tbody tr:last-child td { border-bottom: none; }
.au-table tbody tr:hover td { background: rgba(var(--muted), 0.03); }
.au-row--flagged td { background: rgba(245, 158, 11, 0.035); }

/* User Avatar & Name */
.au-user-cell {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-width: 0;
}

.au-avatar {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.82rem;
    font-weight: 800;
    color: #ffffff;
    background: hsl(var(--avatar-hue, 200), 62%, 44%);
    flex-shrink: 0;
    letter-spacing: 0.02em;
}

.au-user-name {
    font-weight: 800;
    color: rgb(var(--text));
    font-size: 0.92rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: nowrap;
    line-height: 1.25;
    min-width: 0;
}

.au-truncate-name {
    display: inline-block;
    max-width: 210px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    vertical-align: bottom;
}

.au-you-tag {
    font-size: 0.68rem;
    font-weight: 800;
    color: #10b981;
    background: rgba(16, 185, 129, 0.12);
    padding: 0.1rem 0.4rem;
    border-radius: 6px;
}

.au-user-id {
    font-size: 0.72rem;
    color: rgb(var(--muted));
    font-family: monospace;
    display: block;
    margin-top: 2px;
}

.au-email-stack {
    display: flex;
    flex-direction: column;
    gap: 0.22rem;
    min-width: 0;
}

.au-email-addr {
    font-weight: 600;
    color: rgb(var(--text));
    display: block;
    max-width: 240px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.au-cards-list .au-truncate-name,
.au-cards-list .au-email-addr {
    max-width: 100%;
}

.au-modal-truncate {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.au-verify-tag {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.7rem;
    font-weight: 700;
    width: fit-content;
}
.au-verify-tag--ok { color: #10b981; }
.au-verify-tag--warn {
    color: #d97706;
    background: rgba(245, 158, 11, 0.12);
    padding: 0.12rem 0.48rem;
    border-radius: 999px;
}
.au-verify-tag--muted { color: rgb(var(--muted)); }

/* Role Pills (supports both .au-role--* and .is-*) */
.au-role-badge {
    font-size: 0.72rem;
    font-weight: 800;
    padding: 0.25rem 0.65rem;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    white-space: nowrap;
}

.au-role--admin, .au-role-badge.is-admin {
    background: rgba(239, 68, 68, 0.12);
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.25);
}

.au-role--host, .au-role-badge.is-host {
    background: rgba(139, 92, 246, 0.12);
    color: #8b5cf6;
    border: 1px solid rgba(139, 92, 246, 0.25);
}

.au-role--attendee, .au-role-badge.is-attendee {
    background: rgba(var(--muted), 0.1);
    color: rgb(var(--text));
    border: 1px solid rgba(var(--muted), 0.18);
}

/* Status Badges (supports both .au-status--* and .is-*) */
.au-status-badge {
    font-size: 0.72rem;
    font-weight: 800;
    padding: 0.24rem 0.65rem;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    white-space: nowrap;
}

.au-status--active, .au-status-badge.is-active, .au-status-badge.is-published, .au-status-badge.is-completed, .au-status-badge.is-paid, .au-status-badge.is-Paid {
    background: rgba(16, 185, 129, 0.12);
    color: #10b981;
    border: 1px solid rgba(16, 185, 129, 0.28);
}

.au-status--suspended, .au-status-badge.is-suspended, .au-status-badge.is-cancelled, .au-status-badge.is-failed {
    background: rgba(239, 68, 68, 0.12);
    color: #dc2626;
    border: 1px solid rgba(239, 68, 68, 0.28);
}

.au-badge {
    font-size: 0.72rem;
    font-weight: 800;
    padding: 0.24rem 0.65rem;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}
.au-badge--success { background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.25); }
.au-badge--warning { background: rgba(245, 158, 11, 0.12); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.28); }

/* Action Buttons */
.admin-actions {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: nowrap;
}

.au-view-btn, .au-verify-btn, .au-reactivate-btn, .au-suspend-btn,
.au-export-btn, .au-dossier-btn, .au-purge-btn, .au-btn-disabled {
    height: 32px;
    padding: 0 0.68rem;
    font-size: 0.78rem;
    font-weight: 700;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    white-space: nowrap;
    text-decoration: none;
    transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
    box-sizing: border-box;
}

.au-view-btn {
    background: rgba(var(--brand), 0.1);
    color: rgb(var(--brand)) !important;
    border: 1px solid rgba(var(--brand), 0.24);
    cursor: pointer;
}
.au-view-btn:hover { background: rgba(var(--brand), 0.18); }

.au-verify-btn {
    background: rgba(245, 158, 11, 0.12);
    color: #d97706 !important;
    border: 1px solid rgba(245, 158, 11, 0.3);
    cursor: pointer;
}
.au-verify-btn:hover { background: rgba(245, 158, 11, 0.22); }

.au-reactivate-btn {
    background: rgba(16, 185, 129, 0.12);
    color: #10b981 !important;
    border: 1px solid rgba(16, 185, 129, 0.28);
    cursor: pointer;
}
.au-reactivate-btn:hover { background: rgba(16, 185, 129, 0.22); }

.au-suspend-btn {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444 !important;
    border: 1px solid rgba(239, 68, 68, 0.24);
    cursor: pointer;
}
.au-suspend-btn:hover { background: rgba(239, 68, 68, 0.18); }

.au-dossier-btn {
    background: rgba(14, 165, 233, 0.1);
    color: #0284c7 !important;
    border: 1px solid rgba(14, 165, 233, 0.25);
    cursor: pointer;
}
.au-dossier-btn:hover { background: rgba(14, 165, 233, 0.2); }

.au-export-btn {
    background: rgba(99, 102, 241, 0.1);
    color: #6366f1 !important;
    border: 1px solid rgba(99, 102, 241, 0.25);
    cursor: pointer;
}
.au-export-btn:hover { background: rgba(99, 102, 241, 0.2); }

.au-purge-btn {
    background: rgba(225, 29, 72, 0.1);
    color: #e11d48 !important;
    border: 1px solid rgba(225, 29, 72, 0.25);
    cursor: pointer;
}
.au-purge-btn:hover { background: rgba(225, 29, 72, 0.2); }

.au-btn-disabled {
    background: rgba(var(--muted), 0.08);
    color: rgb(var(--muted));
    border: 1px solid rgba(var(--muted), 0.15);
    opacity: 0.7;
    cursor: not-allowed;
}

/* ─── Tablet & Mobile Cards ────────────────────────────────────────────── */
.au-cards-list {
    display: none;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.au-user-card {
    background: rgb(var(--bg));
    border: 1px solid rgba(var(--muted), 0.16);
    border-radius: 18px;
    padding: 1.15rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 0.85rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
    overflow: hidden;
}

.au-user-card--flagged {
    border-color: rgba(245, 158, 11, 0.45);
    background: linear-gradient(180deg, rgba(245, 158, 11, 0.04), rgb(var(--bg)));
}

.au-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.65rem;
}

.au-card-badges {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.3rem;
    flex-shrink: 0;
}

.au-card-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    font-size: 0.8rem;
    color: rgb(var(--muted));
    padding: 0.55rem 0.75rem;
    border-radius: 11px;
    background: rgba(var(--muted), 0.05);
}

.au-card-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.45rem;
    padding-top: 0.75rem;
    border-top: 1px solid rgba(var(--muted), 0.12);
}

.au-card-actions > * {
    height: 36px;
    width: 100%;
    justify-content: center;
}

.au-card-ndpa {
    display: flex;
    gap: 0.4rem;
    grid-column: 1 / -1;
}
.au-card-ndpa > * {
    flex: 1;
    height: 34px;
    justify-content: center;
}

/* ─── Pagination ───────────────────────────────────────────────────────── */
.au-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
    margin-top: 1.5rem;
    padding-top: 1.25rem;
    border-top: 1px solid rgba(var(--muted), 0.12);
}

.au-page-btn, .au-page-num {
    min-width: 36px;
    height: 36px;
    padding: 0 0.75rem;
    border-radius: 10px;
    border: 1px solid rgba(var(--muted), 0.18);
    background: rgb(var(--bg));
    color: rgb(var(--text));
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    transition: all 0.15s ease;
}

.au-page-btn:hover:not(.disabled),
.au-page-num:hover:not(.active) {
    border-color: rgb(var(--brand));
    color: rgb(var(--brand));
}

.au-page-num.active {
    background: rgb(var(--brand));
    border-color: rgb(var(--brand));
    color: #ffffff;
}

.au-page-btn.disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.au-page-ellipsis {
    padding: 0 0.35rem;
    color: rgb(var(--muted));
    font-weight: 700;
}

/* ─── Modals & Native User Detail Dialog ──────────────────────────────── */
.modal-card {
    width: 100%;
    max-width: min(92vw, 520px);
    background: rgb(var(--card));
    color: rgb(var(--text));
    border: 1px solid rgba(var(--muted), 0.2);
    border-radius: 22px;
    padding: 1.5rem;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.38);
    box-sizing: border-box;
}

dialog.au-dialog {
    border: 1px solid rgba(var(--muted), 0.22);
    border-radius: 22px;
    background: rgb(var(--card));
    color: rgb(var(--text));
    padding: 0;
    width: min(95vw, 840px);
    max-width: 95vw;
    max-height: min(90dvh, 840px);
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.38);
    box-sizing: border-box;
    margin: auto;
}

dialog.au-dialog:modal {
    overscroll-behavior: contain;
}

dialog.au-dialog[open] {
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

dialog.au-dialog::backdrop {
    background: rgba(15, 23, 42, 0.62);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    overflow: hidden;
    overscroll-behavior: contain;
}

.au-dialog-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    padding: 1.25rem 1.5rem 1rem;
    border-bottom: 1px solid rgba(var(--muted), 0.15);
    flex-shrink: 0;
}

.au-dialog-header-actions {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    flex-wrap: wrap;
}

.au-dialog-close-x {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    border: 1px solid rgba(var(--muted), 0.2);
    background: rgba(var(--muted), 0.08);
    color: rgb(var(--text));
    font-size: 1.35rem;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.au-dialog-close-x:hover {
    background: rgba(var(--muted), 0.16);
}

.au-modal-tabs {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.65rem 1.5rem 0;
    border-bottom: 1px solid rgba(var(--muted), 0.14);
    background: rgba(var(--muted), 0.03);
    flex-shrink: 0;
    overflow-x: auto;
}

.au-modal-tab {
    min-height: 42px;
    padding: 0.5rem 1rem;
    border: none;
    border-bottom: 3px solid transparent;
    background: transparent;
    color: rgb(var(--muted));
    font: inherit;
    font-size: 0.88rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: color 0.15s ease, border-color 0.15s ease;
}

.au-modal-tab[aria-selected="true"] {
    color: rgb(var(--brand));
    border-bottom-color: rgb(var(--brand));
}

.au-dialog-body {
    overflow-y: auto;
    flex: 1 1 auto;
    padding: 1.35rem 1.5rem;
}

.au-dialog-footer {
    padding: 0.9rem 1.5rem;
    border-top: 1px solid rgba(var(--muted), 0.15);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    flex-shrink: 0;
    background: rgba(var(--muted), 0.03);
}

@media (max-width: 600px) {
    dialog.au-dialog {
        width: 96vw;
        max-width: 96vw;
        max-height: 92dvh;
        border-radius: 18px;
    }
    .au-dialog-header,
    .au-dialog-body,
    .au-dialog-footer {
        padding-left: 1rem;
        padding-right: 1rem;
    }
    .au-modal-tabs {
        padding-left: 1rem;
        padding-right: 1rem;
    }
    .au-dialog-footer {
        flex-direction: column;
        align-items: stretch;
    }
    .au-dialog-footer .admin-action-btn {
        width: 100%;
        justify-content: center;
        min-height: 44px;
    }
}

/* ─── Responsive Breakpoints ───────────────────────────────────────────── */
@media (max-width: 1180px) {
    .admin-users-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 960px) {
    .au-table-wrap { display: none; }
    .au-cards-list { display: grid; }
    .au-hero { padding: 1.25rem 1.35rem; }
    .admin-users-table-section { padding: 1.2rem; border-radius: 18px; }
}

@media (max-width: 720px) {
    .admin-users-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .au-toolbar-form {
        flex-direction: column;
        align-items: stretch;
    }
    .au-search-wrap { min-width: 0; width: 100%; }
    .au-filter-group {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        width: 100%;
    }
    .au-filter-group select { width: 100%; }
    .au-filter-submit, .au-filter-reset { width: 100%; }
}

@media (max-width: 600px) {
    .au-cards-list {
        grid-template-columns: minmax(0, 1fr);
    }
    .au-filter-group {
        grid-template-columns: minmax(0, 1fr);
    }
    .admin-users-table-section { padding: 0.95rem; }
}

@media (max-width: 420px) {
    .admin-users-stats {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

<div class="au-page">

<header class="au-hero">
    <div>
        <span class="au-hero-badge">👥 Admin — User Directory</span>
        <h1 class="au-hero-title">Registered Accounts</h1>
        <p class="au-hero-sub">Manage attendee, host, and administrator accounts, verify organizer identities, and handle NDPA/GDPR compliance exports.</p>
    </div>
    <div class="au-hero-meta">
        <span class="au-hero-pill">
            <span>🛡️</span> NDPA 2023 Ready
        </span>
        <span class="au-hero-pill">
            <span>📄</span> Page <?= (int)($page ?? 1) ?> of <?= max(1, (int)($totalPages ?? 1)) ?>
        </span>
    </div>
</header>

<!-- Summary Stats -->
<section class="admin-users-stats">
    <div class="au-stat-card">
        <span class="au-stat-icon">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 00-3-3.87" />
                <path d="M16 3.13a4 4 0 010 7.75" />
            </svg>
        </span>
        <div class="au-stat-body">
            <span class="au-stat-num"><?= number_format($total_users ?? 0) ?></span>
            <span class="au-stat-lbl">Total Users</span>
        </div>
    </div>
    <div class="au-stat-card">
        <span class="au-stat-icon au-stat-icon--brand">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                <circle cx="8.5" cy="7" r="4" />
                <path d="M20 8v6" />
                <path d="M23 11h-6" />
            </svg>
        </span>
        <div class="au-stat-body">
            <span class="au-stat-num"><?= number_format($total_hosts ?? $hosts_count ?? 0) ?></span>
            <span class="au-stat-lbl">Hosts / Organizers</span>
        </div>
    </div>
    <div class="au-stat-card">
        <span class="au-stat-icon au-stat-icon--success">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 11-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
        </span>
        <div class="au-stat-body">
            <span class="au-stat-num"><?= number_format($verified_accounts ?? $verified_count ?? 0) ?></span>
            <span class="au-stat-lbl">Verified Accounts</span>
        </div>
    </div>
    <div class="au-stat-card">
        <span class="au-stat-icon au-stat-icon--danger">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
            </svg>
        </span>
        <div class="au-stat-body">
            <span class="au-stat-num"><?= number_format($suspended_users ?? $suspended_count ?? 0) ?></span>
            <span class="au-stat-lbl">Suspended</span>
        </div>
    </div>
    <div class="au-stat-card <?= ($unverified_hosts ?? 0) > 0 ? 'au-stat-card--alert' : '' ?>">
        <span class="au-stat-icon <?= ($unverified_hosts ?? 0) > 0 ? 'au-stat-icon--warning' : '' ?>">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
        </span>
        <div class="au-stat-body">
            <span class="au-stat-num" style="<?= ($unverified_hosts ?? 0) > 0 ? 'color: #d97706;' : '' ?>"><?= number_format($unverified_hosts ?? 0) ?></span>
            <span class="au-stat-lbl">Unverified Hosts</span>
            <?php if (($unverified_hosts ?? 0) > 0): ?>
                <a href="?verification=unverified_hosts" class="au-stat-link">View Blocked &rarr;</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Toolbar: Search & Filter -->
<?php $hasActiveFilters = !empty($search) || !empty($role) || !empty($status) || !empty($verification); ?>
<section class="au-toolbar-card">
    <form method="GET" action="" class="au-toolbar-form">
        <div class="au-search-wrap">
            <svg class="au-search-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input type="search" name="q" id="users-search" placeholder="Search by name, email, or user ID..." aria-label="Search users" value="<?= e($search ?? '') ?>" />
        </div>
        <div class="au-filter-group">
            <select name="role" id="users-role-filter" aria-label="Filter by role">
                <option value="">All Roles</option>
                <option value="attendee" <?= ($role ?? '') === 'attendee' ? 'selected' : '' ?>>Attendee</option>
                <option value="host" <?= ($role ?? '') === 'host' ? 'selected' : '' ?>>Host / Organizer</option>
                <option value="admin" <?= ($role ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>

            <select name="status" id="users-status-filter" aria-label="Filter by status">
                <option value="">All Statuses</option>
                <option value="active" <?= ($status ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= ($status ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>

            <select name="verification" id="users-verification-filter" aria-label="Filter by verification">
                <option value="">All Verification</option>
                <option value="verified" <?= ($verification ?? '') === 'verified' ? 'selected' : '' ?>>✅ Verified</option>
                <option value="unverified" <?= ($verification ?? '') === 'unverified' ? 'selected' : '' ?>>❌ All Unverified</option>
                <option value="unverified_hosts" <?= ($verification ?? '') === 'unverified_hosts' ? 'selected' : '' ?>>⚠️ Unverified Hosts</option>
            </select>
        </div>
        <button type="submit" class="au-filter-submit">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
            </svg>
            Apply Filters
        </button>
        <?php if ($hasActiveFilters): ?>
            <a href="{{ route('admin/users') }}" class="au-filter-reset">✕ Clear</a>
        <?php endif; ?>
    </form>
</section>

<!-- Users Table & Card Directory -->
<section class="admin-users-table-section">
    <div class="au-table-header">
        <h2 class="au-table-title">
            User Accounts
            <span class="au-count-chip"><?= count($users ?? []) ?> shown</span>
        </h2>
    </div>

    <!-- Desktop Table View (> 960px) -->
    <div class="au-table-wrap">
        <table class="au-table" id="users-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email &amp; Verification</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody id="users-tbody">
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" style="padding:3rem; text-align:center; color:rgb(var(--muted));">No users found matching your criteria.</td></tr>
                <?php else: ?>
                    <?php 
                    $currAppUser = \Ace\Application::$app->user ?? null;
                    $currentUserId = $currAppUser->id ?? 0;
                    $isCurrentSuperAdmin = $currAppUser && method_exists($currAppUser, 'isSuperAdmin') && $currAppUser->isSuperAdmin();

                    foreach ($users as $user):
                        $hue = abs(crc32($user['name'])) % 360;
                        $initials = strtoupper(substr($user['name'], 0, 2));
                        $isSuspended = ($user['status'] === 'suspended');
                        $isEmailVerified = !empty($user['email_verified_at']);
                        
                        $roleSlug = $user['role_slug'] ?? '';
                        $roleLabel = 'Attendee';
                        $roleClass = 'au-role--attendee';

                        if ($roleSlug === 'super-admin') {
                            $roleLabel = '👑 Super Admin';
                            $roleClass = 'au-role--admin';
                        } elseif ($roleSlug === 'admin') {
                            $roleLabel = '🛡️ Admin';
                            $roleClass = 'au-role--admin';
                        } elseif (in_array($roleSlug, ['event-organizer', 'host'])) {
                            $roleLabel = 'Host';
                            $roleClass = 'au-role--host';
                        }

                        $isHost = in_array($roleSlug, ['event-organizer', 'host']);
                        $isUnverifiedHost = $isHost && !$isEmailVerified;

                        $isSelf = ($user['id'] == $currentUserId);
                        $isTargetSuperAdmin = ($roleSlug === 'super-admin');
                        $isTargetAdmin = in_array($roleSlug, ['admin', 'super-admin']);
                        $canModify = !$isSelf && ($isCurrentSuperAdmin || !$isTargetAdmin);
                        $canPurge = $isCurrentSuperAdmin && !$isSelf && (!$isTargetSuperAdmin || $user['id'] != 1);
                    ?>
                    <tr class="<?= $isUnverifiedHost ? 'au-row--flagged' : '' ?>">
                        <td>
                            <div class="au-user-cell">
                                <span class="au-avatar" style="--avatar-hue:<?= $hue ?>"><?= e($initials) ?></span>
                                <div style="min-width:0;">
                                    <span class="au-user-name" title="<?= e($user['name']) ?>">
                                        <span class="au-truncate-name"><?= e($user['name']) ?></span>
                                        <?php if ($isSelf): ?><span class="au-you-tag">You</span><?php endif; ?>
                                    </span>
                                    <span class="au-user-id">#<?= (int)$user['id'] ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="au-email-cell" style="font-size:0.86rem;">
                            <div class="au-email-stack">
                                <span class="au-email-addr" title="<?= e($user['email']) ?>"><?= e($user['email']) ?></span>
                                <?php if ($isUnverifiedHost): ?>
                                    <span class="au-verify-tag au-verify-tag--warn">⚠️ Unverified Host</span>
                                <?php elseif ($isEmailVerified): ?>
                                    <span class="au-verify-tag au-verify-tag--ok">✓ Verified</span>
                                <?php else: ?>
                                    <span class="au-verify-tag au-verify-tag--muted">Unverified</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="au-role-badge <?= $roleClass ?>"><?= $roleLabel ?></span>
                        </td>
                        <td>
                            <?php if ($isSuspended): ?>
                                <span class="au-status-badge au-status--suspended">Suspended</span>
                            <?php else: ?>
                                <span class="au-status-badge au-status--active">Active</span>
                            <?php endif; ?>
                        </td>
                        <td class="au-date-cell" style="font-size:0.82rem; white-space:nowrap; color:rgb(var(--muted));">
                            <?= date('M d, Y', strtotime($user['created_at'])) ?>
                        </td>
                        <td style="text-align: right;">
                            <div class="admin-actions" style="justify-content: flex-end;">
                                <button type="button" class="au-view-btn" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>" data-user-email="<?= e($user['email']) ?>" data-can-purge="<?= !empty($canPurge) ? '1' : '0' ?>" data-detail-url="<?= route('admin/users/detail', ['id' => $user['id']]) ?>" data-dossier-url="<?= route('admin/users/dossier', ['id' => $user['id']]) ?>" data-export-url="<?= route('admin/users/export-data', ['id' => $user['id']]) ?>" title="View user profile, data dossier, JSON export & delete">
                                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                    View
                                </button>
                                <?php if ($isUnverifiedHost && $canModify): ?>
                                    <button type="button" class="au-verify-btn" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>" title="Manually verify this host's email">
                                        ✓ Verify
                                    </button>
                                <?php endif; ?>
                                <?php if ($isSelf): ?>
                                    <span class="au-btn-disabled" title="You cannot suspend your own active account">Self</span>
                                <?php elseif (!$canModify): ?>
                                    <span class="au-btn-disabled" title="Admin and Super Admin accounts are protected">🔒 Protected</span>
                                <?php elseif ($isSuspended): ?>
                                    <button type="button" class="au-reactivate-btn" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5">
                                            <polyline points="23 4 23 10 17 10" />
                                            <path d="M20.49 15a9 9 0 11-2.12-9.36L23 10" />
                                        </svg>
                                        Reactivate
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="au-suspend-btn" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>">
                                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5">
                                            <circle cx="12" cy="12" r="10" />
                                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                                        </svg>
                                        Suspend
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Tablet & Mobile Card Grid (<= 960px) -->
    <div class="au-cards-list" id="users-cards">
        <?php if (!empty($users)): ?>
            <?php foreach ($users as $user):
                $hue = abs(crc32($user['name'])) % 360;
                $initials = strtoupper(substr($user['name'], 0, 2));
                $isSuspended = ($user['status'] === 'suspended');
                $isEmailVerified = !empty($user['email_verified_at']);

                $roleSlug = $user['role_slug'] ?? '';
                $roleLabel = 'Attendee';
                $roleClass = 'au-role--attendee';

                if ($roleSlug === 'super-admin') {
                    $roleLabel = '👑 Super Admin';
                    $roleClass = 'au-role--admin';
                } elseif ($roleSlug === 'admin') {
                    $roleLabel = '🛡️ Admin';
                    $roleClass = 'au-role--admin';
                } elseif (in_array($roleSlug, ['event-organizer', 'host'])) {
                    $roleLabel = 'Host';
                    $roleClass = 'au-role--host';
                }

                $isHost = in_array($roleSlug, ['event-organizer', 'host']);
                $isUnverifiedHost = $isHost && !$isEmailVerified;

                $isSelf = ($user['id'] == $currentUserId);
                $isTargetSuperAdmin = ($roleSlug === 'super-admin');
                $isTargetAdmin = in_array($roleSlug, ['admin', 'super-admin']);
                $canModify = !$isSelf && ($isCurrentSuperAdmin || !$isTargetAdmin);
                $canPurge = $isCurrentSuperAdmin && !$isSelf && (!$isTargetSuperAdmin || $user['id'] != 1);
            ?>
            <article class="au-user-card <?= $isUnverifiedHost ? 'au-user-card--flagged' : '' ?>">
                <div class="au-card-top">
                    <div class="au-user-cell" style="flex:1; min-width:0;">
                        <span class="au-avatar" style="--avatar-hue:<?= $hue ?>"><?= e($initials) ?></span>
                        <div style="min-width:0; flex:1; overflow:hidden;">
                            <span class="au-user-name" title="<?= e($user['name']) ?>">
                                <span class="au-truncate-name"><?= e($user['name']) ?></span>
                                <?php if ($isSelf): ?><span class="au-you-tag">You</span><?php endif; ?>
                            </span>
                            <span class="au-email-addr" style="font-size:0.78rem; color:rgb(var(--muted));" title="<?= e($user['email']) ?>"><?= e($user['email']) ?></span>
                        </div>
                    </div>
                    <div class="au-card-badges">
                        <?php if ($isSuspended): ?>
                            <span class="au-status-badge au-status--suspended">Suspended</span>
                        <?php else: ?>
                            <span class="au-status-badge au-status--active">Active</span>
                        <?php endif; ?>
                        <?php if ($isUnverifiedHost): ?>
                            <span class="au-verify-tag au-verify-tag--warn">⚠️ Unverified Host</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="au-card-meta">
                    <span class="au-role-badge <?= $roleClass ?>"><?= $roleLabel ?></span>
                    <span>Joined <?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                </div>

                <div class="au-card-actions">
                    <button type="button" class="au-view-btn" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>" data-user-email="<?= e($user['email']) ?>" data-can-purge="<?= !empty($canPurge) ? '1' : '0' ?>" data-detail-url="<?= route('admin/users/detail', ['id' => $user['id']]) ?>" data-dossier-url="<?= route('admin/users/dossier', ['id' => $user['id']]) ?>" data-export-url="<?= route('admin/users/export-data', ['id' => $user['id']]) ?>">👁️ View</button>
                    <?php if ($isSelf): ?>
                        <span class="au-btn-disabled">Self</span>
                    <?php elseif (!$canModify): ?>
                        <span class="au-btn-disabled">🔒 Protected</span>
                    <?php elseif ($isSuspended): ?>
                        <button type="button" class="au-reactivate-btn" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>">Reactivate</button>
                    <?php else: ?>
                        <button type="button" class="au-suspend-btn" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>">Suspend</button>
                    <?php endif; ?>

                    <?php if ($isUnverifiedHost && $canModify): ?>
                        <button type="button" class="au-verify-btn" style="grid-column: 1 / -1;" data-user-id="<?= $user['id'] ?>" data-user-name="<?= e($user['name']) ?>">✓ Manually Verify Host</button>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Empty State -->
    <div id="users-empty" class="empty-state <?= !empty($users) ? 'hidden' : '' ?>" style="text-align:center; padding:2rem 1rem; color:rgb(var(--muted));">
        <p>No users found matching your search.</p>
    </div>

    <!-- Pagination -->
    <?php if (($totalPages ?? 1) > 1): ?>
    <nav class="au-pagination" aria-label="Users pagination" id="users-pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>&q=<?= urlencode($search ?? '') ?>&role=<?= urlencode($role ?? '') ?>&status=<?= urlencode($status ?? '') ?>&verification=<?= urlencode($verification ?? '') ?>" class="au-page-btn">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6" />
                </svg>
                Prev
            </a>
        <?php else: ?>
            <span class="au-page-btn disabled" aria-disabled="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6" />
                </svg>
                Prev
            </span>
        <?php endif; ?>

        <?php foreach (pagination_range($page, $totalPages) as $pNum): ?>
            <?php if ($pNum === '...'): ?>
                <span class="au-page-ellipsis" aria-hidden="true">&hellip;</span>
            <?php elseif ($pNum === $page): ?>
                <span class="au-page-num active" aria-current="page"><?= $pNum ?></span>
            <?php else: ?>
                <a href="?page=<?= $pNum ?>&q=<?= urlencode($search ?? '') ?>&role=<?= urlencode($role ?? '') ?>&status=<?= urlencode($status ?? '') ?>&verification=<?= urlencode($verification ?? '') ?>" class="au-page-num"><?= $pNum ?></a>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page + 1 ?>&q=<?= urlencode($search ?? '') ?>&role=<?= urlencode($role ?? '') ?>&status=<?= urlencode($status ?? '') ?>&verification=<?= urlencode($verification ?? '') ?>" class="au-page-btn">
                Next
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6" />
                </svg>
            </a>
        <?php else: ?>
            <span class="au-page-btn disabled" aria-disabled="true">
                Next
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6" />
                </svg>
            </span>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
</section>
</div>

<!-- Confirm Suspend Modal -->
<div class="modal-overlay hidden" id="suspend-modal" role="dialog" aria-modal="true" aria-labelledby="suspend-modal-title">
    <div class="modal-card">
        <h3 id="suspend-modal-title" style="margin: 0 0 0.5rem; font-size: 1.25rem;">Suspend User</h3>
        <p style="margin: 0 0 1.25rem; font-size: 0.9rem; color: rgb(var(--muted)); line-height: 1.5;">
            Are you sure you want to suspend <strong id="suspend-user-name" style="color:rgb(var(--text));">this user</strong>? They will not be able to log in until reactivated.
        </p>
        <form method="POST" action="{{ route('admin/users') }}">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="suspend" />
            <input type="hidden" name="user_id" id="suspend-user-id" value="" />
            <div class="modal-actions" style="display: flex; gap: 0.75rem; justify-content: flex-end; flex-wrap: wrap;">
                <button type="button" class="admin-action-btn" id="suspend-cancel-btn" style="padding: 0.55rem 1.15rem; border-radius: 11px;">Cancel</button>
                <button type="submit" class="admin-action-btn danger" style="padding: 0.55rem 1.15rem; border-radius: 11px; font-weight: 800;">Yes, Suspend</button>
            </div>
        </form>
    </div>
</div>

<!-- Confirm Reactivate Modal -->
<div class="modal-overlay hidden" id="reactivate-modal" role="dialog" aria-modal="true" aria-labelledby="reactivate-modal-title">
    <div class="modal-card">
        <h3 id="reactivate-modal-title" style="margin: 0 0 0.5rem; font-size: 1.25rem;">Reactivate User</h3>
        <p style="margin: 0 0 1.25rem; font-size: 0.9rem; color: rgb(var(--muted)); line-height: 1.5;">
            Are you sure you want to reactivate <strong id="reactivate-user-name" style="color:rgb(var(--text));">this user</strong>? Their account status will be restored to active.
        </p>
        <form method="POST" action="{{ route('admin/users') }}">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reactivate" />
            <input type="hidden" name="user_id" id="reactivate-user-id" value="" />
            <div class="modal-actions" style="display: flex; gap: 0.75rem; justify-content: flex-end; flex-wrap: wrap;">
                <button type="button" class="admin-action-btn" id="reactivate-cancel-btn" style="padding: 0.55rem 1.15rem; border-radius: 11px;">Cancel</button>
                <button type="submit" class="admin-action-btn primary" style="padding: 0.55rem 1.15rem; border-radius: 11px; font-weight: 800;">Yes, Reactivate</button>
            </div>
        </form>
    </div>
</div>

<!-- Confirm Verify Email Modal -->
<div class="modal-overlay hidden" id="verify-modal" role="dialog" aria-modal="true" aria-labelledby="verify-modal-title">
    <div class="modal-card">
        <h3 id="verify-modal-title" style="margin: 0 0 0.5rem; font-size: 1.25rem; color:#f59e0b;">✓ Manually Verify Email</h3>
        <p style="margin: 0 0 1.25rem; font-size: 0.9rem; color: rgb(var(--muted)); line-height: 1.5;">
            Manually verify the email for <strong id="verify-user-name" style="color:rgb(var(--text));">this user</strong>? This will allow them to create and manage events immediately.
        </p>
        <form method="POST" action="{{ route('admin/users') }}">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify_email" />
            <input type="hidden" name="user_id" id="verify-user-id" value="" />
            <div class="modal-actions" style="display: flex; gap: 0.75rem; justify-content: flex-end; flex-wrap: wrap;">
                <button type="button" class="admin-action-btn" id="verify-cancel-btn" style="padding: 0.55rem 1.15rem; border-radius: 11px;">Cancel</button>
                <button type="submit" class="admin-action-btn primary" style="background:#f59e0b; border-color:#f59e0b; padding: 0.55rem 1.15rem; border-radius: 11px; font-weight: 800;">Yes, Verify Email</button>
            </div>
        </form>
    </div>
</div>

<!-- Confirm Resend Verification Modal -->
<div class="modal-overlay hidden" id="resend-modal" role="dialog" aria-modal="true" aria-labelledby="resend-modal-title">
    <div class="modal-card">
        <h3 id="resend-modal-title" style="margin: 0 0 0.5rem; font-size: 1.25rem;">✉️ Resend Verification Email</h3>
        <p style="margin: 0 0 1.25rem; font-size: 0.9rem; color: rgb(var(--muted)); line-height: 1.5;">
            Resend a verification email to <strong id="resend-user-name" style="color:rgb(var(--text));">this user</strong>? A new verification link will be generated and sent to their email address.
        </p>
        <form method="POST" action="{{ route('admin/users') }}">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resend_verification" />
            <input type="hidden" name="user_id" id="resend-user-id" value="" />
            <div class="modal-actions" style="display: flex; gap: 0.75rem; justify-content: flex-end; flex-wrap: wrap;">
                <button type="button" class="admin-action-btn" id="resend-cancel-btn" style="padding: 0.55rem 1.15rem; border-radius: 11px;">Cancel</button>
                <button type="submit" class="admin-action-btn primary" style="padding: 0.55rem 1.15rem; border-radius: 11px; font-weight: 800;">Yes, Resend</button>
            </div>
        </form>
    </div>
</div>


<!-- Confirm Purge / Delete User Records Modal (NDPA 2023) -->
<div class="modal-overlay hidden" id="purge-modal" role="dialog" aria-modal="true" aria-labelledby="purge-modal-title">
    <div class="modal-card" style="border: 2px solid #ef4444; max-width: min(92vw, 560px);">
        <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:1rem;">
            <div style="width:40px; height:40px; border-radius:12px; background:rgba(239,68,68,0.12); color:#ef4444; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
            </div>
            <div>
                <h3 id="purge-modal-title" style="margin: 0; font-size: 1.25rem; color:#ef4444;">Permanently Delete All User Records</h3>
                <span style="font-size:0.78rem; color:rgb(var(--muted));">NDPA 2023 &amp; GDPR Right to Erasure / Right to be Forgotten</span>
            </div>
        </div>
        
        <div style="background:rgba(239,68,68,0.06); border:1px solid rgba(239,68,68,0.25); border-radius:14px; padding:1rem; margin-bottom:1.25rem; font-size:0.88rem; line-height:1.5;">
            <p style="margin:0 0 0.5rem; font-weight:700; color:#ef4444;">⚠️ CAUTION: This action is permanent and irreversible.</p>
            <p style="margin:0; color:rgb(var(--text));">
                You are about to permanently delete user <strong id="purge-user-name" style="color:rgb(var(--text));">User</strong> (<span id="purge-user-email">email</span>).
                All login credentials, personal profiles, active sessions, layaway records, reviews, and support inquiries will be destroyed. All tickets and financial transactions will have personal identifiers permanently anonymized in accordance with statutory audit regulations.
            </p>
        </div>

        <form method="POST" action="{{ route('admin/users') }}" id="purge-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_user_data" />
            <input type="hidden" name="user_id" id="purge-user-id" value="" />
            
            <div style="margin-bottom:1.25rem;">
                <label for="purge-confirm-text" style="display:block; font-size:0.8rem; font-weight:700; margin-bottom:0.4rem; color:rgb(var(--text));">
                    Type <code style="background:rgba(239,68,68,0.15); color:#ef4444; padding:2px 6px; border-radius:4px; font-weight:900;">DELETE</code> to confirm:
                </label>
                <input type="text" id="purge-confirm-text" name="confirm_text" required placeholder="DELETE" style="width:100%; padding:0.6rem 0.85rem; border-radius:10px; border:1px solid rgba(239,68,68,0.35); background:rgba(var(--card),0.8); color:rgb(var(--text)); font-family:inherit; font-size:0.95rem; box-sizing:border-box;" />
            </div>

            <div style="margin-bottom:1.25rem;">
                <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.84rem; cursor:pointer;">
                    <input type="checkbox" name="force" value="1" id="purge-force-chk" style="accent-color:#ef4444;" />
                    <span>Force delete even if user has events (anonymize organizer records)</span>
                </label>
            </div>

            <div class="modal-actions" style="display: flex; gap: 0.75rem; justify-content: flex-end; flex-wrap: wrap;">
                <button type="button" class="admin-action-btn" id="purge-cancel-btn" style="padding: 0.55rem 1.15rem; border-radius: 11px;">Cancel</button>
                <button type="submit" id="purge-submit-btn" class="admin-action-btn danger" disabled style="padding: 0.55rem 1.35rem; border-radius: 11px; font-weight: 800; opacity:0.5; cursor:not-allowed;">Permanently Delete Records</button>
            </div>
        </form>
    </div>
</div>

<!-- Unified User Profile, Data Dossier & JSON Export Dialog -->
<dialog id="view-modal" class="au-dialog" closedby="any" aria-labelledby="view-modal-title">
    <!-- Header -->
    <div class="au-dialog-header">
        <div style="min-width:0; flex:1;">
            <span style="font-size:0.72rem; color:rgb(var(--brand)); font-weight:800; text-transform:uppercase; letter-spacing:0.05em; display:block;">Admin User Inspector &bull; NDPA 2023</span>
            <h1 id="view-modal-title" class="au-modal-truncate" style="margin:0.15rem 0 0; font-size:1.25rem; font-weight:900; color:rgb(var(--text));">User Profile Detail</h1>
        </div>
        <div class="au-dialog-header-actions">
            <a id="dossier-download-link" href="#" class="au-export-btn" download style="padding:0.45rem 0.9rem; font-size:0.82rem; min-height:38px; text-decoration:none; display:inline-flex; align-items:center; gap:0.4rem;">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                Download JSON
            </a>
            <button type="button" id="view-close-x-btn" class="au-dialog-close-x" aria-label="Close user detail dialog">&times;</button>
        </div>
    </div>

    <!-- Modal Tabs -->
    <div class="au-modal-tabs" role="tablist" aria-label="User detail sections">
        <button type="button" class="au-modal-tab" id="view-tab-btn-profile" data-modal-tab="profile" role="tab" aria-selected="true" aria-controls="view-tab-profile">
            <span>👤</span> Profile &amp; Metrics
        </button>
        <button type="button" class="au-modal-tab" id="view-tab-btn-dossier" data-modal-tab="dossier" role="tab" aria-selected="false" aria-controls="view-tab-dossier">
            <span>🗂️</span> Full Data Dossier (NDPA)
        </button>
    </div>

    <!-- Scrollable Body -->
    <div class="au-dialog-body">
        <!-- Tab 1: Profile & Metrics -->
        <div id="view-tab-profile" role="tabpanel" aria-labelledby="view-tab-btn-profile">
            <div id="view-modal-loading" style="text-align:center; padding:3rem 0;">
                <svg class="animate-spin" viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" style="margin:0 auto 1rem; color:rgb(var(--brand));">
                    <circle cx="12" cy="12" r="10" stroke-opacity="0.25" />
                    <path d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                <p style="margin:0; color:rgb(var(--muted)); font-size:0.9rem;">Fetching profile details...</p>
            </div>

            <div id="view-modal-content" class="hidden">
                <!-- Basic Details -->
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
                    <div style="min-width:0;">
                        <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700; letter-spacing:0.03em;">Full Name</label>
                        <p id="vd-name" class="au-modal-truncate" style="margin:0.25rem 0 0; font-weight:800; font-size:1.05rem; color:rgb(var(--text));"></p>
                    </div>
                    <div style="min-width:0;">
                        <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700; letter-spacing:0.03em;">Email Address</label>
                        <p id="vd-email" class="au-modal-truncate" style="margin:0.25rem 0 0; font-weight:600; color:rgb(var(--text));"></p>
                    </div>
                    <div>
                        <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700; letter-spacing:0.03em;">Phone Number</label>
                        <p id="vd-phone" style="margin:0.25rem 0 0; color:rgb(var(--text));"></p>
                    </div>
                    <div>
                        <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700; letter-spacing:0.03em;">Joined Date</label>
                        <p id="vd-joined" style="margin:0.25rem 0 0; color:rgb(var(--text));"></p>
                    </div>
                    <div>
                        <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700; letter-spacing:0.03em;">Status</label>
                        <p style="margin:0.25rem 0 0;"><span id="vd-status" class="au-status-badge"></span></p>
                    </div>
                    <div>
                        <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700; letter-spacing:0.03em;">System Role</label>
                        <p style="margin:0.25rem 0 0;"><span id="vd-role" class="au-role-badge"></span></p>
                    </div>
                </div>

                <!-- Email Verification Status -->
                <div id="vd-verification-section" style="background:rgba(var(--muted), 0.05); border:1px solid rgba(var(--muted), 0.14); border-radius:14px; padding:1rem 1.25rem; margin-bottom:1.5rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                        <div>
                            <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700;">Email Verification</label>
                            <p style="margin:0.25rem 0 0;">
                                <span id="vd-verification-badge"></span>
                                <span id="vd-verification-date" style="font-size:0.8rem; color:rgb(var(--muted)); margin-left:0.5rem;"></span>
                            </p>
                            <p id="vd-verification-warning" class="hidden" style="margin:0.35rem 0 0; font-size:0.8rem; color:#f59e0b; font-weight:600;">
                                ⚠️ This host cannot create events until their email is verified.
                            </p>
                        </div>
                        <div id="vd-verification-actions" class="hidden" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                            <button type="button" class="au-verify-btn au-modal-verify-btn" style="font-size:0.8rem; padding:0.35rem 0.85rem;">
                                ✓ Verify Email
                            </button>
                            <button type="button" class="admin-action-btn au-modal-resend-btn" style="font-size:0.8rem; padding:0.35rem 0.85rem; border-radius:9px;">
                                ✉️ Resend Link
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Role-Specific Info Container -->
                <div id="vd-role-info" style="border-top:1px solid rgba(var(--muted), 0.12); padding-top:1.25rem;">
                    
                    <!-- Attendee Section -->
                    <div id="vd-section-attendee" class="hidden">
                        <h4 style="margin:0 0 1rem; color:rgb(var(--text)); font-size:1.05rem; font-weight:700;">Attendee Activity</h4>
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1rem;">
                            <div class="au-stat-card" style="margin:0; padding:1rem; background:rgba(var(--muted), 0.04); border:1px solid rgba(var(--muted), 0.1);">
                                <div class="au-stat-body">
                                    <span id="vd-tickets-bought" class="au-stat-num" style="font-size:1.6rem; line-height:1.2;">0</span>
                                    <span class="au-stat-lbl">Tickets Purchased</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:1rem; background:rgba(var(--muted), 0.04); border:1px solid rgba(var(--muted), 0.1);">
                                <div class="au-stat-body">
                                    <span id="vd-total-spent" class="au-stat-num" style="font-size:1.6rem; line-height:1.2; color:rgb(var(--brand));">$0.00</span>
                                    <span class="au-stat-lbl">Total Spent</span>
                                </div>
                            </div>
                            <div style="grid-column: 1 / -1;">
                                <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700;">Last Ticket Purchase</label>
                                <p id="vd-last-purchase" style="margin:0.25rem 0 0; font-weight:600; color:rgb(var(--text));"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Host Section -->
                    <div id="vd-section-host" class="hidden">
                        <h4 style="margin:0 0 1rem; color:rgb(var(--text)); font-size:1.05rem; font-weight:700;">Organizer &amp; Payout Metrics</h4>
                        
                        <div style="margin-bottom:1.25rem;">
                            <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700;">Bio / Description</label>
                            <p id="vd-bio" style="margin:0.25rem 0 0; font-style:italic; line-height:1.5; color:rgb(var(--text)); font-size:0.9rem;"></p>
                        </div>

                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); gap:0.75rem; margin-bottom:1.5rem;">
                            <div class="au-stat-card" style="margin:0; padding:0.85rem; background:rgba(var(--muted), 0.04); border:1px solid rgba(var(--muted), 0.1);">
                                <div class="au-stat-body">
                                    <span id="vd-total-events" class="au-stat-num" style="font-size:1.3rem; line-height:1.2;">0</span>
                                    <span class="au-stat-lbl">Events Hosted</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.85rem; background:rgba(var(--muted), 0.04); border:1px solid rgba(var(--muted), 0.1);">
                                <div class="au-stat-body">
                                    <span id="vd-tickets-sold" class="au-stat-num" style="font-size:1.3rem; line-height:1.2;">0</span>
                                    <span class="au-stat-lbl">Tickets Sold</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.85rem; background:rgba(var(--muted), 0.04); border:1px solid rgba(var(--muted), 0.1);">
                                <div class="au-stat-body">
                                    <span id="vd-total-revenue" class="au-stat-num" style="font-size:1.3rem; line-height:1.2;">$0.00</span>
                                    <span class="au-stat-lbl">Gross Sales</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.85rem; background:rgba(99, 102, 241, 0.06); border:1px solid rgba(99, 102, 241, 0.2);">
                                <div class="au-stat-body">
                                    <span id="vd-platform-profit" class="au-stat-num" style="font-size:1.3rem; line-height:1.2; color:#6366f1;">$0.00</span>
                                    <span class="au-stat-lbl">Platform Profit</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.85rem; background:rgba(251, 146, 60, 0.06); border:1px solid rgba(251, 146, 60, 0.25);">
                                <div class="au-stat-body">
                                    <span id="vd-escrow-balance" class="au-stat-num" style="font-size:1.3rem; line-height:1.2; color:#ea580c;">$0.00</span>
                                    <span class="au-stat-lbl">Live Escrow</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.85rem; background:rgba(16, 185, 129, 0.06); border:1px solid rgba(16, 185, 129, 0.25);">
                                <div class="au-stat-body">
                                    <span id="vd-available-balance" class="au-stat-num" style="font-size:1.3rem; line-height:1.2; color:#10b981;">$0.00</span>
                                    <span class="au-stat-lbl">Avail. Payout</span>
                                </div>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; border-top:1px dashed rgba(var(--muted), 0.15); padding-top:1rem;">
                            <div>
                                <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700;">Payout Bank</label>
                                <p id="vd-bank" style="margin:0.25rem 0 0; font-weight:700; color:rgb(var(--text));"></p>
                            </div>
                            <div>
                                <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700;">Account (Masked)</label>
                                <p id="vd-account" style="margin:0.25rem 0 0; font-family:monospace; font-weight:700; color:rgb(var(--text));"></p>
                            </div>
                            <div>
                                <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700;">Routing / Sort Code</label>
                                <p id="vd-routing" style="margin:0.25rem 0 0; font-family:monospace; color:rgb(var(--text));"></p>
                            </div>
                            <div>
                                <label style="font-size:0.75rem; color:rgb(var(--muted)); text-transform:uppercase; font-weight:700;">Host Rating</label>
                                <p id="vd-rating" style="margin:0.25rem 0 0; font-weight:700; color:rgb(var(--text));"></p>
                            </div>
                        </div>

                        <!-- Host Recent Events -->
                        <div style="margin-top:1.25rem; border-top:1px dashed rgba(var(--muted), 0.15); padding-top:1rem;">
                            <h5 style="margin:0 0 0.75rem; font-size:0.92rem; font-weight:700; color:rgb(var(--text));">Recent Events Hosted</h5>
                            <div id="vd-host-events-list" style="display:flex; flex-direction:column; gap:0.5rem;">
                                <!-- Dynamic items populated by JS -->
                            </div>
                        </div>

                        <!-- Host Recent Payout Requests -->
                        <div style="margin-top:1.25rem; border-top:1px dashed rgba(var(--muted), 0.15); padding-top:1rem;">
                            <h5 style="margin:0 0 0.75rem; font-size:0.92rem; font-weight:700; color:rgb(var(--text));">Recent Payout History</h5>
                            <div id="vd-host-payouts-list" style="display:flex; flex-direction:column; gap:0.5rem;">
                                <!-- Dynamic items populated by JS -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab 2: Full Data Dossier (NDPA 2023) -->
        <div id="view-tab-dossier" role="tabpanel" aria-labelledby="view-tab-btn-dossier" hidden>
            <div id="dossier-modal-loading" style="text-align:center; padding:3rem 0;">
                <svg class="animate-spin" viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" style="margin:0 auto 1rem; color:rgb(var(--brand));">
                    <circle cx="12" cy="12" r="10" stroke-opacity="0.25" />
                    <path d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                <p style="margin:0; color:rgb(var(--muted)); font-size:0.95rem;">Compiling comprehensive data dossier from all database tables...</p>
            </div>
            <div id="dossier-modal-content" class="hidden" style="display:flex; flex-direction:column; gap:1.15rem;">
                <!-- Dynamically populated via JS -->
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="au-dialog-footer">
        <span style="font-size:0.78rem; color:rgb(var(--muted));">NDPA 2023 § 24–36 &bull; Data Subject Portability &amp; Access</span>
        <div style="display:flex; align-items:center; gap:0.6rem; flex-wrap:wrap;">
            <button type="button" id="view-modal-purge-btn" class="au-purge-btn hidden" style="padding:0.55rem 1.05rem; min-height:40px; border-radius:11px; font-size:0.84rem; font-weight:700;">
                🗑️ Delete User
            </button>
            <button type="button" class="admin-action-btn primary" id="view-close-btn" style="padding: 0.55rem 1.35rem; border-radius: 11px; font-weight: 800;">Close</button>
        </div>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (el.tagName === 'DIALOG') {
            el.classList.remove('hidden');
            if (!el.open) el.showModal();
        } else {
            el.classList.remove('hidden');
        }
    }
    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (el.tagName === 'DIALOG') {
            if (el.open) el.close();
        } else {
            el.classList.add('hidden');
        }
    }

    // Fallback light-dismiss for browsers without <dialog closedby="any">
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        document.querySelectorAll('dialog[closedby="any"]').forEach(dialog => {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, dialog); });
            dialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e, dialog)) dialog.close(); });
        });
    }

    // Modal close triggers
    ['suspend-cancel-btn', 'reactivate-cancel-btn', 'verify-cancel-btn', 'resend-cancel-btn', 'view-close-x-btn', 'view-close-btn'].forEach(btnId => {
        const btn = document.getElementById(btnId);
        if (btn) {
            btn.addEventListener('click', function() {
                const dlg = this.closest('dialog');
                if (dlg) { dlg.close(); return; }
                const modal = this.closest('.modal-overlay');
                if (modal) modal.classList.add('hidden');
            });
        }
    });

    // Close on overlay backdrop click & Escape key
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
            }
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay:not(.hidden)').forEach(m => m.classList.add('hidden'));
        }
    });

    // Suspend user buttons
    document.querySelectorAll('.au-suspend-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const uid = this.dataset.userId;
            const name = this.dataset.userName || 'this user';
            document.getElementById('suspend-user-id').value = uid;
            document.getElementById('suspend-user-name').textContent = name;
            openModal('suspend-modal');
        });
    });

    // Reactivate user buttons
    document.querySelectorAll('.au-reactivate-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const uid = this.dataset.userId;
            const name = this.dataset.userName || 'this user';
            document.getElementById('reactivate-user-id').value = uid;
            document.getElementById('reactivate-user-name').textContent = name;
            openModal('reactivate-modal');
        });
    });

    // Verify email buttons
    document.querySelectorAll('.au-verify-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const uid = this.dataset.userId;
            const name = this.dataset.userName || 'this user';
            document.getElementById('verify-user-id').value = uid;
            document.getElementById('verify-user-name').textContent = name;
            openModal('verify-modal');
        });
    });

    // View Profile & Data Dossier Modal (AJAX detail fetch + lazy dossier tab)
    let activeDossierUrl = '';
    let loadedDossierUrl = '';

    function switchViewModalTab(tabName) {
        const profileTab = document.getElementById('view-tab-profile');
        const dossierTab = document.getElementById('view-tab-dossier');
        const btnProfile = document.getElementById('view-tab-btn-profile');
        const btnDossier = document.getElementById('view-tab-btn-dossier');

        const isDossier = tabName === 'dossier';
        if (profileTab) profileTab.hidden = isDossier;
        if (dossierTab) dossierTab.hidden = !isDossier;
        if (btnProfile) btnProfile.setAttribute('aria-selected', isDossier ? 'false' : 'true');
        if (btnDossier) btnDossier.setAttribute('aria-selected', isDossier ? 'true' : 'false');

        if (isDossier && activeDossierUrl && loadedDossierUrl !== activeDossierUrl) {
            loadDossierIntoModal(activeDossierUrl);
        }
    }

    document.querySelectorAll('#view-modal .au-modal-tab').forEach(tabBtn => {
        tabBtn.addEventListener('click', function() {
            switchViewModalTab(this.dataset.modalTab || 'profile');
        });
    });

    document.querySelectorAll('.au-view-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const url = this.dataset.detailUrl;
            const dossierUrl = this.dataset.dossierUrl || '';
            const exportUrl = this.dataset.exportUrl || '#';
            const userId = this.dataset.userId || '';
            const userName = this.dataset.userName || 'User';
            const userEmail = this.dataset.userEmail || '';
            const canPurge = this.dataset.canPurge === '1';
            if (!url) return;

            activeDossierUrl = dossierUrl;
            loadedDossierUrl = '';
            const dlLink = document.getElementById('dossier-download-link');
            if (dlLink) dlLink.href = exportUrl;
            const modalTitle = document.getElementById('view-modal-title');
            if (modalTitle) {
                modalTitle.textContent = userName;
                modalTitle.title = userName;
            }

            const modalPurgeBtn = document.getElementById('view-modal-purge-btn');
            if (modalPurgeBtn) {
                if (canPurge && userId) {
                    modalPurgeBtn.classList.remove('hidden');
                    modalPurgeBtn.dataset.userId = userId;
                    modalPurgeBtn.dataset.userName = userName;
                    modalPurgeBtn.dataset.userEmail = userEmail;
                } else {
                    modalPurgeBtn.classList.add('hidden');
                }
            }

            switchViewModalTab('profile');
            openModal('view-modal');
            const loading = document.getElementById('view-modal-loading');
            const content = document.getElementById('view-modal-content');
            loading.classList.remove('hidden');
            content.classList.add('hidden');

            fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(data => {
                    loading.classList.add('hidden');
                    content.classList.remove('hidden');

                    const user = data.user || {};
                    const stats = data.stats || {};

                    // Basic details
                    const vdNameEl = document.getElementById('vd-name');
                    vdNameEl.textContent = user.name || 'Unnamed';
                    vdNameEl.title = user.name || '';
                    const vdEmailEl = document.getElementById('vd-email');
                    vdEmailEl.textContent = user.email || '-';
                    vdEmailEl.title = user.email || '';
                    document.getElementById('vd-phone').textContent = user.phone || 'No phone recorded';
                    document.getElementById('vd-joined').textContent = user.created_at ? new Date(user.created_at).toLocaleDateString(undefined, {month:'short', day:'numeric', year:'numeric'}) : '-';
                    
                    const statusBadge = document.getElementById('vd-status');
                    statusBadge.textContent = user.status || 'Active';
                    statusBadge.className = 'au-status-badge ' + (user.status === 'suspended' ? 'is-suspended' : 'is-active');

                    const roleBadge = document.getElementById('vd-role');
                    roleBadge.textContent = (user.role || 'Attendee').toUpperCase();
                    roleBadge.className = 'au-role-badge ' + (user.role === 'admin' ? 'is-admin' : (user.role === 'host' ? 'is-host' : 'is-attendee'));

                    // Verification
                    const verBadge = document.getElementById('vd-verification-badge');
                    const verActions = document.getElementById('vd-verification-actions');
                    const verWarn = document.getElementById('vd-verification-warning');
                    const isVerified = (user.is_verified == 1 || user.email_verified_at);
                    verBadge.textContent = isVerified ? '✓ Verified Email' : '⚠️ Unverified';
                    verBadge.className = 'au-badge ' + (isVerified ? 'au-badge--success' : 'au-badge--warning');

                    const isHost = (user.role === 'host' || stats.total_events > 0);
                    if (verActions) {
                        if (!isVerified) {
                            verActions.classList.remove('hidden');
                            const mVerifyBtn = verActions.querySelector('.au-modal-verify-btn');
                            const mResendBtn = verActions.querySelector('.au-modal-resend-btn');
                            if (mVerifyBtn) {
                                mVerifyBtn.dataset.userId = user.id || '';
                                mVerifyBtn.dataset.userName = user.name || 'this user';
                                mVerifyBtn.onclick = function() {
                                    document.getElementById('verify-user-id').value = user.id || '';
                                    document.getElementById('verify-user-name').textContent = user.name || 'this user';
                                    closeModal('view-modal');
                                    openModal('verify-modal');
                                };
                            }
                            if (mResendBtn) {
                                mResendBtn.dataset.userId = user.id || '';
                                mResendBtn.dataset.userName = user.name || 'this user';
                                mResendBtn.onclick = function() {
                                    document.getElementById('resend-user-id').value = user.id || '';
                                    document.getElementById('resend-user-name').textContent = user.name || 'this user';
                                    closeModal('view-modal');
                                    openModal('resend-modal');
                                };
                            }
                        } else {
                            verActions.classList.add('hidden');
                        }
                    }
                    if (verWarn) {
                        verWarn.classList.toggle('hidden', isVerified || !isHost);
                    }
                    const hostSection = document.getElementById('vd-section-host');
                    const attendeeSection = document.getElementById('vd-section-attendee');

                    if (isHost) {
                        hostSection.classList.remove('hidden');
                        attendeeSection.classList.add('hidden');

                        document.getElementById('vd-bio').textContent = stats.bio || 'No organizer bio set.';
                        document.getElementById('vd-total-events').textContent = stats.total_events || 0;
                        document.getElementById('vd-tickets-sold').textContent = stats.tickets_sold || 0;
                        document.getElementById('vd-total-revenue').textContent = stats.total_revenue_formatted || '$0.00';
                        
                        const platProfit = document.getElementById('vd-platform-profit');
                        if (platProfit) platProfit.textContent = stats.platform_profit_formatted || '$0.00';

                        const escBal = document.getElementById('vd-escrow-balance');
                        if (escBal) escBal.textContent = stats.escrow_balance_formatted || '$0.00';

                        document.getElementById('vd-available-balance').textContent = stats.available_balance_formatted || '$0.00';
                        document.getElementById('vd-bank').textContent = stats.payout_bank || 'Not Configured';
                        document.getElementById('vd-account').textContent = stats.payout_account || '••••';
                        document.getElementById('vd-routing').textContent = stats.payout_routing || 'N/A';
                        document.getElementById('vd-rating').textContent = (stats.rating || 5.0) + ' ★';

                        // Events list
                        const evList = document.getElementById('vd-host-events-list');
                        evList.innerHTML = '';
                        if (stats.events_history && stats.events_history.length > 0) {
                            stats.events_history.forEach(ev => {
                                const row = document.createElement('div');
                                row.style.cssText = 'display:flex; justify-content:space-between; align-items:center; padding:0.45rem 0.65rem; background:rgba(var(--muted),0.04); border-radius:8px; font-size:0.84rem;';
                                row.innerHTML = `<strong>${ev.name}</strong> <span style="color:rgb(var(--muted)); font-size:0.78rem;">${ev.tickets_sold || 0} tickets &bull; <span class="au-status-badge is-${ev.status}">${ev.status}</span></span>`;
                                evList.appendChild(row);
                            });
                        } else {
                            evList.innerHTML = '<span style="font-size:0.82rem; color:rgb(var(--muted));">No events hosted yet.</span>';
                        }

                        // Payouts history
                        const poList = document.getElementById('vd-host-payouts-list');
                        poList.innerHTML = '';
                        if (stats.payouts_history && stats.payouts_history.length > 0) {
                            stats.payouts_history.forEach(po => {
                                const row = document.createElement('div');
                                row.style.cssText = 'display:flex; justify-content:space-between; align-items:center; padding:0.45rem 0.65rem; background:rgba(var(--muted),0.04); border-radius:8px; font-size:0.84rem;';
                                const typeBadge = (po.type === 'escrow') ? '<span style="font-size:0.7rem; background:rgba(251,146,60,0.15); color:#ea580c; padding:2px 6px; border-radius:6px; font-weight:700;">🛡️ Escrow</span>' : '';
                                row.innerHTML = `<div><strong>${po.amount_formatted}</strong> ${typeBadge} <span style="font-size:0.75rem; color:rgb(var(--muted));">(${po.event_name || 'Event'})</span></div> <span class="au-status-badge is-${po.status}">${po.status}</span>`;
                                poList.appendChild(row);
                            });
                        } else {
                            poList.innerHTML = '<span style="font-size:0.82rem; color:rgb(var(--muted));">No payouts recorded yet.</span>';
                        }
                    } else {
                        hostSection.classList.add('hidden');
                        attendeeSection.classList.remove('hidden');

                        document.getElementById('vd-tickets-bought').textContent = stats.tickets_bought || 0;
                        document.getElementById('vd-total-spent').textContent = stats.total_spent_formatted || '$0.00';
                        document.getElementById('vd-last-purchase').textContent = stats.last_purchase || 'Never purchased';
                    }
                })
                .catch(err => {
                    loading.classList.remove('hidden');
                    loading.innerHTML = '<p style="color:#ef4444;">Failed to fetch user details. Please try again.</p>';
                });
        });
    });

    // ═══════════════════════════════════════════════════════════
    // NDPA 2023 & GDPR Privacy Data Management: Purge & Dossier
    // ═══════════════════════════════════════════════════════════

    // Purge / Delete User Records (triggered from inside #view-modal or any .au-purge-btn)
    document.querySelectorAll('.au-purge-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const uid = this.dataset.userId;
            const name = this.dataset.userName || 'this user';
            const email = this.dataset.userEmail || '';
            if (!uid) return;
            closeModal('view-modal');
            document.getElementById('purge-user-id').value = uid;
            document.getElementById('purge-user-name').textContent = name;
            document.getElementById('purge-user-email').textContent = email;
            document.getElementById('purge-confirm-text').value = '';
            const submitBtn = document.getElementById('purge-submit-btn');
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
            submitBtn.style.cursor = 'not-allowed';
            openModal('purge-modal');
        });
    });

    const purgeInput = document.getElementById('purge-confirm-text');
    if (purgeInput) {
        purgeInput.addEventListener('input', function() {
            const submitBtn = document.getElementById('purge-submit-btn');
            if (this.value.trim().toUpperCase() === 'DELETE') {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
            } else {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                submitBtn.style.cursor = 'not-allowed';
            }
        });
    }

    const purgeCancel = document.getElementById('purge-cancel-btn');
    if (purgeCancel) purgeCancel.addEventListener('click', () => closeModal('purge-modal'));

    // Dossier Tab Lazy Loader inside #view-modal
    function loadDossierIntoModal(url) {
        if (!url) return;
        loadedDossierUrl = url;
        const loading = document.getElementById('dossier-modal-loading');
        const content = document.getElementById('dossier-modal-content');
        loading.classList.remove('hidden');
        content.classList.add('hidden');
        content.innerHTML = '';

        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                loading.classList.add('hidden');
                content.classList.remove('hidden');

                    const u = data.user || {};
                    const hp = data.host_profile || null;
                    const m = data.metrics || {};
                    const roles = (data.roles || []).map(r => r.name).join(', ') || 'Attendee';

                    let htmlOutput = `
                        <!-- Metrics Row -->
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:0.75rem;">
                            <div class="au-stat-card" style="margin:0; padding:0.75rem; background:rgba(var(--muted),0.04);">
                                <div class="au-stat-body">
                                    <span class="au-stat-num" style="font-size:1.3rem;">${m.tickets_purchased_count || 0}</span>
                                    <span class="au-stat-lbl">Tickets Bought</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.75rem; background:rgba(var(--muted),0.04);">
                                <div class="au-stat-body">
                                    <span class="au-stat-num" style="font-size:1.3rem; color:rgb(var(--brand));">${m.total_amount_spent_formatted || '₦0.00'}</span>
                                    <span class="au-stat-lbl">Total Spent</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.75rem; background:rgba(var(--muted),0.04);">
                                <div class="au-stat-body">
                                    <span class="au-stat-num" style="font-size:1.3rem;">${m.events_hosted_count || 0}</span>
                                    <span class="au-stat-lbl">Events Hosted</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.75rem; background:rgba(var(--muted),0.04);">
                                <div class="au-stat-body">
                                    <span class="au-stat-num" style="font-size:1.3rem; color:#10b981;">${m.total_revenue_generated_formatted || '₦0.00'}</span>
                                    <span class="au-stat-lbl">Gross Sales</span>
                                </div>
                            </div>
                            <div class="au-stat-card" style="margin:0; padding:0.75rem; background:rgba(var(--muted),0.04);">
                                <div class="au-stat-body">
                                    <span class="au-stat-num" style="font-size:1.3rem;">${m.transactions_count || 0}</span>
                                    <span class="au-stat-lbl">Transactions</span>
                                </div>
                            </div>
                        </div>

                        <!-- 1. Personal Identity & Profile -->
                        <div style="background:rgba(var(--card),0.5); border:1px solid rgba(var(--muted),0.15); border-radius:14px; padding:1.15rem;">
                            <h4 style="margin:0 0 0.85rem; font-size:1rem; color:rgb(var(--text)); font-weight:700;">1. Personal Identity &amp; System Account</h4>
                            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; font-size:0.88rem;">
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">User ID:</strong><p style="margin:0.2rem 0 0; font-weight:700;">#${u.id}</p></div>
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Full Name:</strong><p style="margin:0.2rem 0 0; font-weight:700;">${u.name || '-'}</p></div>
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Email:</strong><p style="margin:0.2rem 0 0; font-weight:600;">${u.email || '-'}</p></div>
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Phone Number:</strong><p style="margin:0.2rem 0 0;">${u.phone || 'None recorded'}</p></div>
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Account Status:</strong><p style="margin:0.2rem 0 0;"><span class="au-status-badge is-${u.status}">${u.status}</span></p></div>
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Email Verified:</strong><p style="margin:0.2rem 0 0;">${u.email_verified_at ? '✓ ' + u.email_verified_at : '⚠️ Unverified'}</p></div>
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">System Roles:</strong><p style="margin:0.2rem 0 0; font-weight:600;">${roles}</p></div>
                                <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Member Since:</strong><p style="margin:0.2rem 0 0;">${u.created_at || '-'}</p></div>
                            </div>
                        </div>
                    `;

                    // Host Details
                    if (hp) {
                        htmlOutput += `
                            <div style="background:rgba(var(--card),0.5); border:1px solid rgba(var(--muted),0.15); border-radius:14px; padding:1.15rem;">
                                <h4 style="margin:0 0 0.85rem; font-size:1rem; color:rgb(var(--text)); font-weight:700;">2. Organizer Profile &amp; Banking Settlements</h4>
                                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; font-size:0.88rem;">
                                    <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Settlement Bank:</strong><p style="margin:0.2rem 0 0; font-weight:700;">${hp.payout_bank || 'Not set'}</p></div>
                                    <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Account Number:</strong><p style="margin:0.2rem 0 0; font-family:monospace; font-weight:700;">${hp.payout_account || 'Not set'}</p></div>
                                    <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Sort / Routing Code:</strong><p style="margin:0.2rem 0 0; font-family:monospace;">${hp.payout_routing || 'N/A'}</p></div>
                                    <div><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Host Rating:</strong><p style="margin:0.2rem 0 0; font-weight:700;">${hp.rating || 5.0} ★</p></div>
                                    <div style="grid-column: 1 / -1;"><strong style="color:rgb(var(--muted)); font-size:0.75rem; text-transform:uppercase;">Bio / Description:</strong><p style="margin:0.2rem 0 0; font-style:italic;">${hp.bio || 'No organizer bio set.'}</p></div>
                                </div>
                            </div>
                        `;
                    }

                    // Tickets
                    const tickets = data.tickets || [];
                    htmlOutput += `
                        <div style="background:rgba(var(--card),0.5); border:1px solid rgba(var(--muted),0.15); border-radius:14px; padding:1.15rem;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem;">
                                <h4 style="margin:0; font-size:1rem; color:rgb(var(--text)); font-weight:700;">3. Tickets Purchased &amp; Admissions (${tickets.length})</h4>
                            </div>
                            ${tickets.length > 0 ? `
                                <div style="max-height:220px; overflow-y:auto; border:1px solid rgba(var(--muted),0.12); border-radius:10px;">
                                    <table style="width:100%; font-size:0.82rem; border-collapse:collapse;">
                                        <thead><tr style="background:rgba(var(--muted),0.06); text-align:left;"><th style="padding:6px 10px;">Event</th><th style="padding:6px 10px;">Tier</th><th style="padding:6px 10px;">Price</th><th style="padding:6px 10px;">Status</th><th style="padding:6px 10px;">Date</th><th style="padding:6px 10px;">Scanned</th></tr></thead>
                                        <tbody>
                                            ${tickets.map(t => `<tr style="border-top:1px solid rgba(var(--muted),0.08);"><td style="padding:6px 10px; font-weight:600;">${t.event_name}</td><td style="padding:6px 10px;">${t.ticket_tier_name || 'Regular'}</td><td style="padding:6px 10px;">₦${Number(t.price).toLocaleString()}</td><td style="padding:6px 10px;"><span class="au-status-badge is-${t.status}">${t.status}</span></td><td style="padding:6px 10px;">${t.purchase_date ? t.purchase_date.substring(0, 10) : '-'}</td><td style="padding:6px 10px;">${t.checked_in ? '✓ ' + (t.checked_in_at || '') : 'No'}</td></tr>`).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            ` : '<p style="margin:0; font-size:0.85rem; color:rgb(var(--muted));">No ticket records found.</p>'}
                        </div>
                    `;

                    // Transactions
                    const trs = data.transactions || [];
                    htmlOutput += `
                        <div style="background:rgba(var(--card),0.5); border:1px solid rgba(var(--muted),0.15); border-radius:14px; padding:1.15rem;">
                            <h4 style="margin:0 0 0.85rem; font-size:1rem; color:rgb(var(--text)); font-weight:700;">4. Financial Transactions (${trs.length})</h4>
                            ${trs.length > 0 ? `
                                <div style="max-height:200px; overflow-y:auto; border:1px solid rgba(var(--muted),0.12); border-radius:10px;">
                                    <table style="width:100%; font-size:0.82rem; border-collapse:collapse;">
                                        <thead><tr style="background:rgba(var(--muted),0.06); text-align:left;"><th style="padding:6px 10px;">Reference</th><th style="padding:6px 10px;">Event</th><th style="padding:6px 10px;">Amount</th><th style="padding:6px 10px;">Method</th><th style="padding:6px 10px;">Status</th><th style="padding:6px 10px;">Date</th></tr></thead>
                                        <tbody>
                                            ${trs.map(tr => `<tr style="border-top:1px solid rgba(var(--muted),0.08);"><td style="padding:6px 10px; font-family:monospace;">${tr.reference}</td><td style="padding:6px 10px;">${tr.event_name || '-'}</td><td style="padding:6px 10px; font-weight:700;">₦${Number(tr.total_amount).toLocaleString()}</td><td style="padding:6px 10px;">${tr.payment_method || 'paystack'}</td><td style="padding:6px 10px;"><span class="au-status-badge is-${tr.status}">${tr.status}</span></td><td style="padding:6px 10px;">${tr.created_at ? tr.created_at.substring(0, 16) : '-'}</td></tr>`).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            ` : '<p style="margin:0; font-size:0.85rem; color:rgb(var(--muted));">No payment transactions recorded.</p>'}
                        </div>
                    `;

                    // Hosted Events
                    const events = data.hosted_events || [];
                    if (events.length > 0) {
                        htmlOutput += `
                            <div style="background:rgba(var(--card),0.5); border:1px solid rgba(var(--muted),0.15); border-radius:14px; padding:1.15rem;">
                                <h4 style="margin:0 0 0.85rem; font-size:1rem; color:rgb(var(--text)); font-weight:700;">5. Events Hosted (${events.length})</h4>
                                <div style="max-height:200px; overflow-y:auto; border:1px solid rgba(var(--muted),0.12); border-radius:10px;">
                                    <table style="width:100%; font-size:0.82rem; border-collapse:collapse;">
                                        <thead><tr style="background:rgba(var(--muted),0.06); text-align:left;"><th style="padding:6px 10px;">Event Title</th><th style="padding:6px 10px;">Date</th><th style="padding:6px 10px;">Status</th><th style="padding:6px 10px;">Tickets Sold</th><th style="padding:6px 10px;">Gross Revenue</th></tr></thead>
                                        <tbody>
                                            ${events.map(ev => `<tr style="border-top:1px solid rgba(var(--muted),0.08);"><td style="padding:6px 10px; font-weight:700;">${ev.name}</td><td style="padding:6px 10px;">${ev.date}</td><td style="padding:6px 10px;"><span class="au-status-badge is-${ev.status}">${ev.status}</span></td><td style="padding:6px 10px;">${ev.tickets_sold}</td><td style="padding:6px 10px; font-weight:700; color:#10b981;">₦${Number(ev.gross_sales || 0).toLocaleString()}</td></tr>`).join('')}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        `;
                    }

                    // Layaways & Transfers & Inquiries
                    const layaway = data.layaway_payments || [];
                    const inquiries = data.support_inquiries || [];
                    const escapeSupportText = value => String(value == null ? '' : value)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                    htmlOutput += `
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1rem;">
                            <div style="background:rgba(var(--card),0.5); border:1px solid rgba(var(--muted),0.15); border-radius:14px; padding:1.15rem;">
                                <h4 style="margin:0 0 0.75rem; font-size:0.95rem; font-weight:700;">Layaway Installments (${layaway.length})</h4>
                                ${layaway.length > 0 ? layaway.map(lp => `<div style="padding:0.35rem 0; font-size:0.82rem; border-bottom:1px solid rgba(var(--muted),0.08); display:flex; justify-content:space-between;"><span>${lp.event_name || 'Event'}</span><strong>₦${Number(lp.amount).toLocaleString()} (${lp.status})</strong></div>`).join('') : '<p style="margin:0; font-size:0.82rem; color:rgb(var(--muted));">No layaways.</p>'}
                            </div>
                            <div style="background:rgba(var(--card),0.5); border:1px solid rgba(var(--muted),0.15); border-radius:14px; padding:1.15rem;">
                                <h4 style="margin:0 0 0.75rem; font-size:0.95rem; font-weight:700;">Support Inquiries (${inquiries.length})</h4>
                                ${inquiries.length > 0 ? inquiries.map(inq => `<div style="padding:0.35rem 0; font-size:0.82rem; border-bottom:1px solid rgba(var(--muted),0.08); display:flex; justify-content:space-between;"><span>${escapeSupportText(inq.subject || 'Inquiry')}</span><span class="au-status-badge">${escapeSupportText(inq.status || '')}</span></div>`).join('') : '<p style="margin:0; font-size:0.82rem; color:rgb(var(--muted));">No inquiries.</p>'}
                            </div>
                        </div>
                    `;

                content.innerHTML = htmlOutput;
            })
            .catch(err => {
                loading.classList.remove('hidden');
                loading.innerHTML = '<p style="color:#ef4444;">Failed to compile data dossier. Please check console.</p>';
            });
    }

});
</script>
@endsection