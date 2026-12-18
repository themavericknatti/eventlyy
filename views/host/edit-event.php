<?php

/**
 * Host Edit Event View
 *
 * Provides a responsive, 4-step event management editing wizard.
 *
 * @package Evently
 * @subpackage Views/Host
 * @author Celio Natti
 * @version 3.0.0
 */

$siteName = site_setting('site_title', 'Eventlyy');
$platformFee = get_setting('platform_fee', 5);
$categoryList = !empty($categories) ? $categories : [
    'Concerts', 'Tech', 'Comedy', 'Sports', 'Theater', 'Family', 'Art & Wine',
    'Parties & Festivals', 'Workshops & Classes', 'Networking', 'Business & Finance',
    'Conferences & Summits', 'Food & Drink', 'Health & Wellness', 'Fashion & Beauty',
    'Film & Media', 'Gaming & Esports', 'Education & Academia', 'Charity & Fundraising',
    'Religion & Spirituality', 'Travel & Outdoor', 'Nightlife & Clubbing',
    'Cultural & Heritage', 'Exhibitions & Trade Shows', 'Other'
];
$hasStaffReq = !empty($staffRequest) || !empty(old('request_staffing'));
$rolesReqData = $staffRolesData ?? [];
?>

@extends('layouts/host')

@section('title')
Edit Event - <?= e($event->name) ?> - <?= e($siteName) ?> Host
@endsection

@section('content')
<style>
/* ═══════════════════════════════════════════════════════════
   Host Edit Event — 4-Step Responsive Wizard & System Tokens
   ═══════════════════════════════════════════════════════════ */

.edit-event-wrapper {
    width: 100%;
    max-width: 100%;
    margin: 0 0 3rem;
    padding: 0;
    min-width: 0;
    box-sizing: border-box;
    accent-color: rgb(var(--brand));
}

.visually-hidden:where(:not(:focus-within, :active)) {
    position: absolute !important;
    clip-path: inset(50%) !important;
    overflow: hidden !important;
    width: 1px !important;
    height: 1px !important;
    margin: -1px !important;
    padding: 0 !important;
    border: 0 !important;
    white-space: nowrap !important;
}

/* Page Top Nav & Admin Banner */
.edit-top-nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.15rem;
}

.edit-back-link {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-weight: 700;
    font-size: 0.9rem;
    color: rgb(var(--text));
    text-decoration: none;
    transition: color 0.2s ease;
}

.edit-back-link:hover {
    color: rgb(var(--brand));
}

.admin-edit-notice {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: rgba(99, 102, 241, 0.08);
    border: 1px solid rgba(99, 102, 241, 0.24);
    border-radius: 12px;
    padding: 0.4rem 0.85rem;
    font-size: 0.82rem;
    color: rgb(var(--text));
    flex-wrap: wrap;
    max-width: 100%;
    box-sizing: border-box;
    overflow-wrap: anywhere;
}

.admin-notice-title {
    font-weight: 800;
    color: #6366f1;
}

.admin-notice-dot {
    opacity: 0.4;
}

/* Page Hero */
.edit-event-hero {
    margin-bottom: 1.5rem;
}

.edit-event-hero .panel-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.76rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.3rem 0.75rem;
    border-radius: 99px;
    background: rgb(var(--brand) / 0.1);
    color: rgb(var(--brand));
    border: 1px solid rgb(var(--brand) / 0.22);
    margin-bottom: 0.5rem;
}

.edit-event-hero h1 {
    font-size: clamp(1.55rem, 3vw, 2.25rem);
    font-weight: 900;
    color: rgb(var(--text));
    margin: 0 0 0.4rem;
    letter-spacing: -0.025em;
    line-height: 1.2;
}

.edit-event-hero .lede {
    font-size: 0.94rem;
    color: rgb(var(--muted));
    margin: 0;
    line-height: 1.5;
}

/* Recurring Occurrence Switcher Banner */
.occurrence-switcher-banner {
    background: rgba(99, 102, 241, 0.06);
    border: 1.5px solid rgba(99, 102, 241, 0.26);
    border-radius: 18px;
    padding: 1.1rem 1.25rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
}

.occurrence-switcher-header {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    flex: 1 1 260px;
    min-width: 0;
}

.occurrence-switcher-header > div:last-child {
    min-width: 0;
}

.occurrence-switcher-controls {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    flex-wrap: wrap;
    min-width: 0;
}

.edit-series-dates-select {
    min-height: 42px;
    padding: 0.45rem 0.75rem;
    border-radius: 10px;
    border: 1px solid rgba(99, 102, 241, 0.3);
    background: rgb(var(--card));
    color: rgb(var(--text));
    font: inherit;
    font-size: 0.85rem;
    font-weight: 600;
}

/* Main Form Card */
.form-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.25rem;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    box-sizing: border-box;
    background: rgb(var(--card));
    border: 1px solid rgb(var(--muted) / 0.16);
    border-radius: clamp(16px, 2vw, 24px) !important;
    padding: clamp(0.9rem, 1.8vw, 1.75rem) !important;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04);
}

/* ── Wizard Stepper Header ── */
.wizard-stepper-shell {
    background: rgb(var(--muted) / 0.04);
    border: 1px solid rgb(var(--muted) / 0.14);
    border-radius: 18px;
    padding: 1.1rem 1.25rem;
    margin-bottom: 1.75rem;
}

.wizard-mobile-bar {
    display: none;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.65rem;
}

.wizard-mobile-counter {
    font-size: 0.75rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: rgb(var(--brand));
    background: rgb(var(--brand) / 0.12);
    padding: 0.25rem 0.65rem;
    border-radius: 99px;
}

.wizard-mobile-title {
    font-size: 0.92rem;
    font-weight: 800;
    color: rgb(var(--text));
}

.wizard-progress-track {
    width: 100%;
    height: 6px;
    border-radius: 99px;
    background: rgb(var(--muted) / 0.16);
    overflow: hidden;
    margin-bottom: 1rem;
}

.wizard-progress-fill {
    height: 100%;
    width: 25%;
    border-radius: 99px;
    background: linear-gradient(90deg, rgb(var(--brand)), #6366f1);
    transition: width 0.28s ease;
}

.wizard-steps-list {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.65rem;
    list-style: none;
    margin: 0;
    padding: 0;
}

.wizard-step-btn {
    width: 100%;
    min-width: 0;
    min-height: 52px;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.6rem 0.75rem;
    border-radius: 12px;
    border: 1px solid rgb(var(--muted) / 0.16);
    background: rgb(var(--card));
    color: rgb(var(--text));
    text-align: left;
    cursor: pointer;
    font-family: inherit;
    transition: all 0.2s ease;
}

.wizard-step-btn:hover {
    border-color: rgb(var(--brand) / 0.45);
    transform: translateY(-1px);
}

.wizard-step-btn:focus-visible {
    outline: 3px solid rgb(var(--brand));
    outline-offset: 2px;
}

.wizard-step-btn.is-active {
    border-color: rgb(var(--brand));
    background: rgb(var(--brand) / 0.08);
    box-shadow: 0 4px 14px rgb(var(--brand) / 0.12);
}

.wizard-step-btn.is-done {
    border-color: rgba(16, 185, 129, 0.3);
    background: rgba(16, 185, 129, 0.04);
}

.wizard-step-num {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: rgb(var(--muted) / 0.16);
    color: rgb(var(--muted));
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.82rem;
    flex-shrink: 0;
    transition: all 0.2s ease;
}

.wizard-step-btn.is-active .wizard-step-num {
    background: rgb(var(--brand));
    color: #ffffff;
    box-shadow: 0 0 0 3px rgb(var(--brand) / 0.2);
}

.wizard-step-btn.is-done .wizard-step-num {
    background: rgba(16, 185, 129, 0.16);
    color: #10b981;
}

.wizard-step-meta {
    min-width: 0;
    display: flex;
    flex-direction: column;
}

.wizard-step-kicker {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgb(var(--muted));
}

.wizard-step-btn.is-active .wizard-step-kicker {
    color: rgb(var(--brand));
}

.wizard-step-name {
    font-size: 0.84rem;
    font-weight: 800;
    color: rgb(var(--text));
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.wizard-next-studio-pill {
    margin-top: 0.85rem;
    padding-top: 0.75rem;
    border-top: 1px dashed rgb(var(--muted) / 0.18);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    font-size: 0.82rem;
    color: rgb(var(--muted));
}

.studio-quick-link {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.45rem 0.9rem;
    border-radius: 10px;
    background: rgba(99, 102, 241, 0.1);
    border: 1px solid rgba(99, 102, 241, 0.28);
    color: #6366f1;
    font-weight: 800;
    font-size: 0.82rem;
    text-decoration: none;
    transition: all 0.2s ease;
}

.studio-quick-link:hover {
    background: #6366f1;
    color: #ffffff;
}

/* ── Wizard Step Panels ── */
.wizard-step-panel[hidden] {
    display: none !important;
}

.wizard-step-heading-bar {
    margin-bottom: 1.35rem;
}

.wizard-step-heading {
    margin: 0 0 0.3rem;
    font-size: 1.3rem;
    font-weight: 900;
    color: rgb(var(--text));
    letter-spacing: -0.015em;
}

.wizard-step-heading:focus {
    outline: none;
}

.wizard-step-desc {
    margin: 0;
    font-size: 0.9rem;
    color: rgb(var(--muted));
    line-height: 1.5;
}

/* Section Cards */
.event-form-section {
    background: rgb(var(--muted) / 0.03);
    border: 1px solid rgb(var(--muted) / 0.13);
    border-radius: 18px;
    padding: 1.4rem;
    margin-bottom: 1.35rem;
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
    transition: border-color 0.2s ease;
}

.event-form-section:focus-within {
    border-color: rgb(var(--brand) / 0.35);
}

.event-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 1.15rem;
    flex-wrap: wrap;
    padding-bottom: 0.7rem;
    border-bottom: 1px solid rgb(var(--muted) / 0.1);
}

.event-section-title-wrap {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex: 1 1 auto;
    min-width: 0;
}

.event-section-title-wrap > div {
    min-width: 0;
}

.event-section-title,
.event-section-subtitle {
    overflow-wrap: anywhere;
}

.event-section-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: rgb(var(--brand) / 0.1);
    color: rgb(var(--brand));
    font-size: 1.15rem;
    flex-shrink: 0;
}

.event-section-title {
    margin: 0;
    font-size: 1.08rem;
    font-weight: 800;
    color: rgb(var(--text));
}

.event-section-subtitle {
    margin: 0.15rem 0 0;
    font-size: 0.82rem;
    color: rgb(var(--muted));
    line-height: 1.4;
}

/* Form Fields */
.event-field-group {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
    margin-bottom: 1.15rem;
}

.event-field-group:last-child {
    margin-bottom: 0;
}

.event-label,
.edit-event-wrapper .form-card .event-label {
    font-size: 0.86rem !important;
    font-weight: 700 !important;
    color: rgb(var(--text));
    display: flex;
    flex-direction: row;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.35rem;
    margin-bottom: 0;
    letter-spacing: normal !important;
    text-transform: none !important;
}

.event-label .required-star {
    color: #ef4444;
}

.event-label .optional-tag {
    font-size: 0.74rem;
    color: rgb(var(--muted));
    font-weight: 600;
    background: rgb(var(--muted) / 0.1);
    padding: 0.1rem 0.45rem;
    border-radius: 99px;
}

.event-input,
.event-select,
.event-textarea {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 0.75rem 1rem;
    border-radius: 12px;
    border: 1px solid rgb(var(--muted) / 0.25);
    background: rgb(var(--bg) / 0.85);
    color: rgb(var(--text));
    font: inherit;
    font-size: max(1rem, 1em);
    box-sizing: border-box;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
}

.event-select option {
    background-color: #ffffff;
    color: #0f172a;
}

:root[data-theme='dark'] .event-select option {
    background-color: #1e293b;
    color: #f8fafc;
}

.event-textarea {
    min-height: 130px;
    resize: vertical;
    line-height: 1.5;
}

.event-input:focus-visible,
.event-select:focus-visible,
.event-textarea:focus-visible {
    outline: none;
    border-color: rgb(var(--brand));
    background: rgb(var(--card));
    box-shadow: 0 0 0 3px rgb(var(--brand) / 0.16);
}

:is(.event-input, .event-select, .event-textarea):is(:user-invalid, .user-invalid-fallback, .invalid) {
    border-color: #dc2626 !important;
    background: rgba(239, 68, 68, 0.06) !important;
}

.field-error-msg {
    display: none;
    font-size: 0.82rem;
    font-weight: 600;
    color: #dc2626;
    margin-top: 0.2rem;
}

:is(.event-input, .event-select, .event-textarea):is(:user-invalid, .user-invalid-fallback, .invalid) ~ .field-error-msg {
    display: block;
}

.event-help-text {
    font-size: 0.8rem;
    color: rgb(var(--muted));
    margin-top: 0.15rem;
    line-height: 1.45;
}

/* Current Cover Bar */
.current-cover-bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.9rem;
    padding: 0.75rem 1rem;
    border-radius: 14px;
    background: rgb(var(--muted) / 0.06);
    border: 1px solid rgb(var(--muted) / 0.18);
    margin-bottom: 0.75rem;
}

.current-cover-thumb {
    width: 72px;
    height: 48px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
}

/* Custom URL Input Prefix */
.url-slug-wrapper {
    display: flex;
    align-items: center;
    min-width: 0;
    max-width: 100%;
    border-radius: 12px;
    border: 1px solid rgb(var(--muted) / 0.25);
    background: rgb(var(--bg) / 0.85);
    overflow: hidden;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.url-slug-wrapper:focus-within {
    border-color: rgb(var(--brand));
    background: rgb(var(--card));
    box-shadow: 0 0 0 3px rgb(var(--brand) / 0.16);
}

.url-prefix-badge {
    padding: 0.75rem 0.9rem;
    font-size: 0.88rem;
    font-weight: 700;
    color: rgb(var(--muted));
    background: rgb(var(--muted) / 0.08);
    border-right: 1px solid rgb(var(--muted) / 0.15);
    white-space: nowrap;
    user-select: none;
}

.url-slug-input {
    border: none !important;
    background: transparent !important;
    box-shadow: none !important;
    min-height: 48px;
    padding: 0.75rem 1rem;
    width: 100%;
    min-width: 0;
    max-width: 100%;
    color: rgb(var(--text));
    font: inherit;
    font-size: max(1rem, 1em);
    box-sizing: border-box;
}

.url-slug-input:focus {
    outline: none !important;
}

/* Responsive Grids */
.event-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.15rem;
    margin-bottom: 1.15rem;
}

.event-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.15rem;
    margin-bottom: 1.15rem;
}

.event-grid-2 > *,
.event-grid-3 > *,
.wizard-review-grid > *,
.staff-roles-grid > * {
    min-width: 0;
}

/* Picker Wrapper */
.picker-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.picker-icon {
    position: absolute;
    left: 0.9rem;
    color: rgb(var(--muted));
    pointer-events: auto;
    cursor: pointer;
    z-index: 2;
}

.picker-wrapper .event-input {
    padding-left: 2.65rem;
    cursor: pointer;
}

/* Image Upload Card */
.image-upload-card {
    border: 2px dashed rgb(var(--muted) / 0.28);
    border-radius: 16px;
    padding: 1.25rem;
    background: rgb(var(--muted) / 0.02);
    text-align: center;
    max-width: 100%;
    box-sizing: border-box;
    transition: all 0.2s ease;
}

.image-upload-card input[type="file"] {
    max-width: 100%;
}

.image-upload-card:hover {
    border-color: rgb(var(--brand));
    background: rgb(var(--brand) / 0.03);
}

.preview-container {
    position: relative;
    display: inline-block;
    max-width: 100%;
    border-radius: 14px;
    overflow: hidden;
    margin-top: 0.85rem;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
}

.preview-container.hidden {
    display: none;
}

.preview-container img {
    display: block;
    max-width: 100%;
    height: auto;
    max-height: 240px;
    object-fit: cover;
    border-radius: 14px;
}

.preview-close-btn {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(0, 0, 0, 0.78);
    color: #ffffff;
    border: none;
    border-radius: 50%;
    width: 34px;
    height: 34px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
}

.preview-close-btn:hover {
    background: #ef4444;
}

/* Scope Radio Cards */
.scope-radio-card,
.edit-event-wrapper .form-card .scope-radio-card {
    display: flex;
    flex-direction: row;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.85rem 1rem;
    border-radius: 12px;
    border: 1px solid rgb(var(--muted) / 0.2);
    background: rgb(var(--card));
    cursor: pointer;
    margin: 0;
    min-width: 0;
    font-size: 0.92rem !important;
    font-weight: 400 !important;
    letter-spacing: normal !important;
    text-transform: none !important;
    transition: border-color 0.2s ease;
}

.edit-event-wrapper .form-card .scope-radio-card > div {
    min-width: 0;
}

.scope-radio-card:has(input:checked) {
    border-color: #6366f1;
    background: rgba(99, 102, 241, 0.05);
}

/* Optional Step Callout */
.optional-step-banner {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.9rem 1.15rem;
    border-radius: 14px;
    background: rgba(99, 102, 241, 0.07);
    border: 1px solid rgba(99, 102, 241, 0.22);
    color: rgb(var(--text));
    font-size: 0.86rem;
    margin-bottom: 1.25rem;
    line-height: 1.45;
}

/* Setting Tiles */
.setting-tile {
    background: rgb(var(--card));
    border: 1px solid rgb(var(--muted) / 0.18);
    border-radius: 16px;
    padding: 1.15rem 1.25rem;
    margin-bottom: 1rem;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.setting-tile:has(input[type="checkbox"]:checked) {
    border-color: rgb(var(--brand) / 0.45);
    background: rgb(var(--brand) / 0.03);
}

.setting-tile--flyer:has(input[type="checkbox"]:checked) {
    border-color: rgba(99, 102, 241, 0.45);
    background: rgba(99, 102, 241, 0.04);
}

.setting-tile-label,
.edit-event-wrapper .form-card .setting-tile-label {
    display: flex;
    flex-direction: row;
    align-items: flex-start;
    gap: 0.9rem;
    width: 100%;
    min-width: 0;
    margin-bottom: 0;
    cursor: pointer;
    font-size: 0.95rem !important;
    font-weight: 400 !important;
    letter-spacing: normal !important;
    text-transform: none !important;
}

.setting-tile-checkbox-wrap {
    padding-top: 0.15rem;
    flex-shrink: 0;
}

.setting-tile-checkbox {
    width: 22px;
    height: 22px;
    cursor: pointer;
    accent-color: rgb(var(--brand));
}

.setting-tile-checkbox:focus-visible {
    outline: 3px solid rgb(var(--brand));
    outline-offset: 2px;
}

@supports not (accent-color: auto) {
    .setting-tile-checkbox {
        appearance: none;
        border: 2px solid rgb(var(--muted));
        border-radius: 6px;
        background: rgb(var(--card));
        position: relative;
    }
    .setting-tile-checkbox:checked {
        background: rgb(var(--brand));
        border-color: rgb(var(--brand));
    }
    .setting-tile-checkbox:checked::after {
        content: "✓";
        color: #fff;
        font-size: 14px;
        font-weight: 800;
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
}

.setting-tile-content {
    flex: 1;
    min-width: 0;
}

.setting-tile-title {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.45rem;
    font-weight: 800;
    font-size: 0.96rem;
    color: rgb(var(--text));
    margin-bottom: 0.3rem;
    overflow-wrap: anywhere;
}

.setting-tile-desc {
    font-size: 0.84rem;
    color: rgb(var(--muted));
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.setting-badge-recommended,
.setting-badge-promo,
.setting-badge-flexible {
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.15rem 0.55rem;
    border-radius: 99px;
}

.setting-badge-recommended {
    background: rgba(16, 185, 129, 0.14);
    color: #10b981;
}

.setting-badge-promo {
    background: rgba(99, 102, 241, 0.14);
    color: #6366f1;
}

.setting-badge-flexible {
    background: rgba(245, 158, 11, 0.15);
    color: #d97706;
}

/* Staffing Roles Grid */
.staff-roles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
    gap: 0.9rem;
    margin-bottom: 1.15rem;
}

.staff-role-card {
    background: rgb(var(--card));
    border: 1px solid rgb(var(--muted) / 0.18);
    border-radius: 14px;
    padding: 0.95rem;
    transition: border-color 0.2s ease;
}

.staff-role-card:has(input[type="checkbox"]:checked) {
    border-color: rgb(var(--brand));
    background: rgb(var(--brand) / 0.03);
}

.staff-role-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.edit-event-wrapper .form-card .staff-role-card label {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 0.5rem;
    flex: 1 1 150px;
    min-width: 0;
    margin: 0;
    font-size: 0.9rem !important;
    font-weight: 700 !important;
    letter-spacing: normal !important;
    text-transform: none !important;
}

.staff-role-qty-wrap {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
}

.staff-qty-input {
    width: 64px;
    min-height: 38px;
    padding: 0.3rem 0.5rem;
    border-radius: 8px;
    border: 1px solid rgb(var(--muted) / 0.25);
    background: rgb(var(--bg) / 0.9);
    color: rgb(var(--text));
    font: inherit;
    font-weight: 700;
    text-align: center;
}

/* Step 4 Review Card */
.wizard-review-card {
    background: rgb(var(--brand) / 0.04);
    border: 1px solid rgb(var(--brand) / 0.22);
    border-radius: 18px;
    padding: 1.25rem 1.35rem;
    margin-bottom: 1.35rem;
}

.wizard-review-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.9rem;
    margin-top: 0.85rem;
}

.wizard-review-item {
    background: rgb(var(--card));
    border: 1px solid rgb(var(--muted) / 0.14);
    border-radius: 12px;
    padding: 0.75rem 0.9rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.5rem;
    min-width: 0;
}

.wizard-review-item > div {
    flex: 1 1 auto;
    min-width: 0;
}

.wizard-review-label {
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: rgb(var(--muted));
    display: block;
}

.wizard-review-value {
    font-size: 0.9rem;
    font-weight: 700;
    color: rgb(var(--text));
    overflow-wrap: anywhere;
    word-break: break-word;
}

.wizard-review-edit-btn {
    background: transparent;
    border: 1px solid rgb(var(--brand) / 0.3);
    color: rgb(var(--brand));
    border-radius: 8px;
    padding: 0.25rem 0.55rem;
    font-size: 0.74rem;
    font-weight: 700;
    cursor: pointer;
    flex-shrink: 0;
}

/* Wizard Action Bar */
.wizard-nav-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.85rem;
    margin-top: 1.5rem;
    padding-top: 1.25rem;
    border-top: 1px solid rgb(var(--muted) / 0.14);
    flex-wrap: wrap;
}

.wizard-submit-group {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.wizard-btn-secondary,
.form-cancel-btn {
    min-height: 48px;
    padding: 0.75rem 1.35rem;
    border-radius: 12px;
    border: 1px solid rgb(var(--muted) / 0.28);
    background: rgb(var(--card));
    color: rgb(var(--text));
    font: inherit;
    font-weight: 700;
    font-size: 0.95rem;
    text-decoration: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    transition: all 0.2s ease;
}

.wizard-btn-secondary:hover,
.form-cancel-btn:hover {
    border-color: rgb(var(--text));
}

.wizard-btn-primary,
.form-publish-btn {
    min-height: 48px;
    padding: 0.8rem 1.5rem;
    border-radius: 12px;
    border: none;
    background: rgb(var(--brand));
    color: #ffffff;
    font: inherit;
    font-weight: 800;
    font-size: 0.95rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    box-shadow: 0 6px 18px rgb(var(--brand) / 0.26);
    transition: transform 0.15s ease, box-shadow 0.2s ease;
}

.wizard-btn-primary:hover,
.form-publish-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 22px rgb(var(--brand) / 0.32);
}

.wizard-btn-studio {
    background: #6366f1 !important;
    box-shadow: 0 6px 18px rgba(99, 102, 241, 0.28) !important;
}

.wizard-btn-primary:focus-visible,
.wizard-btn-secondary:focus-visible,
.form-publish-btn:focus-visible,
.form-cancel-btn:focus-visible {
    outline: 3px solid rgb(var(--brand));
    outline-offset: 2px;
}

.auth-message {
    display: none;
    align-items: center;
    gap: 0.6rem;
    padding: 0.95rem 1.15rem;
    border-radius: 14px;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 1.25rem;
}

.auth-message.error {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    color: #ef4444;
}

.auth-message.success {
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.3);
    color: #10b981;
}

/* Fluid width & overflow safeguards */
.edit-event-wrapper .wizard-step-panel,
.edit-event-wrapper .wizard-stepper-shell,
.edit-event-wrapper .wizard-nav-bar,
.edit-event-wrapper .wizard-review-card,
.edit-event-wrapper .optional-step-banner,
.edit-event-wrapper .occurrence-switcher-banner,
.edit-event-wrapper .setting-card {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}

.edit-event-wrapper .setting-card {
    padding: clamp(0.85rem, 1.8vw, 1.25rem) !important;
}

.edit-event-wrapper .form-card code {
    overflow-wrap: anywhere;
}

.edit-series-dates-select {
    max-width: 100%;
}

/* ── Tablet Breakpoint (<= 900px) ── */
@media (max-width: 900px) {
    .wizard-steps-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .event-grid-3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .event-form-section {
        padding: 1.2rem;
    }

    .wizard-submit-group {
        width: 100%;
    }

    .wizard-submit-group > * {
        flex: 1 1 180px;
    }
}

/* ── Recurring Switcher Breakpoint (<= 760px) ── */
@media (max-width: 760px) {
    .occurrence-switcher-banner {
        padding: 0.9rem;
        gap: 0.75rem;
        align-items: stretch;
    }

    .occurrence-switcher-header {
        flex: 1 1 100%;
        align-items: flex-start;
    }

    .occurrence-switcher-controls {
        width: 100%;
    }

    .occurrence-switcher-controls > div {
        flex: 1 1 100%;
        width: 100%;
    }

    .edit-series-dates-select {
        min-width: 0 !important;
        width: 100% !important;
    }

    .occurrence-switcher-controls a.admin-action-btn {
        flex: 1 1 auto;
        justify-content: center;
        text-align: center;
    }
}

/* ── Mobile Breakpoint (<= 600px) ── */
@media (max-width: 600px) {
    .edit-event-wrapper {
        margin-bottom: 5.5rem;
    }

    .edit-event-wrapper .form-card {
        padding: 0.85rem !important;
        border-radius: 16px !important;
        gap: 1rem;
    }

    .wizard-stepper-shell {
        padding: 0.75rem;
        margin-bottom: 1.25rem;
    }

    .wizard-mobile-bar {
        display: flex;
        flex-wrap: wrap;
    }

    .wizard-steps-list {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.35rem;
    }

    .wizard-step-btn {
        justify-content: center;
        padding: 0.4rem 0.2rem;
        min-height: 44px;
    }

    .wizard-step-num {
        width: 28px;
        height: 28px;
        font-size: 0.78rem;
    }

    .wizard-step-meta {
        display: none;
    }

    .wizard-step-heading {
        font-size: 1.15rem;
    }

    .event-form-section {
        padding: 0.95rem 0.8rem;
        border-radius: 14px;
        margin-bottom: 1rem;
    }

    .event-section-title {
        font-size: 1rem;
    }

    .optional-step-banner {
        align-items: flex-start;
        padding: 0.8rem 0.9rem;
    }

    .setting-tile {
        padding: 0.9rem;
        border-radius: 14px;
    }

    .staff-roles-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .staff-role-card {
        padding: 0.85rem;
    }

    .wizard-review-card {
        padding: 1rem 0.9rem;
        border-radius: 16px;
    }

    .wizard-review-item {
        padding: 0.7rem 0.75rem;
    }

    .event-grid-2,
    .event-grid-3,
    .wizard-review-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 0.85rem;
    }

    .event-grid-2,
    .event-grid-3 {
        margin-bottom: 0.9rem;
    }

    .wizard-nav-bar {
        flex-direction: column-reverse;
        align-items: stretch;
        gap: 0.65rem;
    }

    .wizard-submit-group {
        flex-direction: column;
        width: 100%;
    }

    .wizard-btn-secondary,
    .wizard-btn-primary,
    .form-publish-btn,
    .form-cancel-btn {
        width: 100%;
    }

    .edit-series-dates-select {
        min-width: 0 !important;
        width: 100%;
    }

    .url-prefix-badge {
        padding: 0.75rem 0.55rem;
        font-size: 0.78rem;
    }

    .edit-event-wrapper .wizard-next-studio-pill {
        align-items: flex-start;
    }

    .edit-event-wrapper .studio-quick-link {
        width: 100%;
        justify-content: center;
    }
}

/* --- Vintage Theme Enhancements for Edit Event --- */
.edit-event-hero h1 {
    font-family: var(--vn-font-serif) !important;
    color: var(--vn-ink) !important;
}
.form-card, .tier-row, .wizard-step-card {
    background: var(--vn-parchment-card) !important;
    border: 1.5px solid var(--vn-border) !important;
    box-shadow: var(--vn-shadow-elevated) !important;
}
.form-card h2, .form-card h3 {
    font-family: var(--vn-font-serif) !important;
    color: var(--vn-ink) !important;
}
.form-publish-btn,
.wizard-btn-primary {
    background: var(--vn-brass) !important;
    box-shadow: 0 4px 14px var(--vn-brass-glow) !important;
}
</style>

<div class="edit-event-wrapper">
    <!-- Top Nav & Admin Notice -->
    <div class="edit-top-nav">
        <div style="display:flex; align-items:center; gap:0.85rem; flex-wrap:wrap;">
            <a href="{{ route('host/event/management/' . $event->id) }}" class="edit-back-link">
                ← Back to Event Management
            </a>
            <?php if (!empty($isAdmin)): ?>
                <span style="opacity:0.35;">|</span>
                <a href="{{ route('admin/events/' . $event->id) }}" class="edit-back-link" style="color:#6366f1;">
                    🛡️ Admin Event Detail
                </a>
            <?php endif; ?>
        </div>
        <?php if (!empty($isAdmin) && !empty($organizerName)): ?>
            <div class="admin-edit-notice">
                <span>🛡️</span>
                <span class="admin-notice-title">Admin View</span>
                <span class="admin-notice-dot">·</span>
                <span>Event by <strong><?= e($organizerName) ?></strong></span>
                <span class="admin-notice-dot">·</span>
                <span><?= e($organizerEmail) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Page Hero -->
    <header class="edit-event-hero">
        <span class="panel-badge">✏️ Editing Mode</span>
        <h1>Edit Event: <?= e($event->name) ?></h1>
        <p class="lede">
            Jump to any step below to update your event details, schedule, staffing, or checkout settings.
        </p>
    </header>

    <?php if (!empty($event->is_recurring) && !empty($recurringOccurrences) && count($recurringOccurrences) > 1): ?>
        <?php
            $totalOcc = count($recurringOccurrences);
            $currentIndex = 0;
            foreach ($recurringOccurrences as $idx => $occ) {
                if ($occ['id'] == $event->id) {
                    $currentIndex = $idx;
                    break;
                }
            }
            $prevOcc = $currentIndex > 0 ? $recurringOccurrences[$currentIndex - 1] : null;
            $nextOcc = $currentIndex < $totalOcc - 1 ? $recurringOccurrences[$currentIndex + 1] : null;
        ?>
        <div class="occurrence-switcher-banner">
            <div class="occurrence-switcher-header">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(99, 102, 241, 0.18); display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                    🔄
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; background: #6366f1; color: #fff; padding: 0.15rem 0.55rem; border-radius: 6px;">
                            Recurring Event Series
                        </span>
                        <strong style="color: rgb(var(--text)); font-size: 0.98rem;">
                            Editing Occurrence #<?= e($event->recurrence_sequence ?? ($currentIndex + 1)) ?> of <?= $totalOcc ?>
                        </strong>
                    </div>
                    <div style="font-size: 0.84rem; color: rgb(var(--muted)); margin-top: 0.2rem;">
                        Date: <strong style="color: rgb(var(--text));"><?= date('D, M j, Y • g:i A', strtotime($event->date)) ?></strong>
                    </div>
                </div>
            </div>

            <div class="occurrence-switcher-controls">
                <?php if ($prevOcc): ?>
                    <a href="{{ route('host/event/edit/' . $prevOcc['id']) }}" class="admin-action-btn" style="padding: 0.5rem 0.85rem; font-size: 0.82rem; background: rgb(var(--text) / 0.06); text-decoration: none; border-radius: 8px; font-weight: 600;">
                        ← Prev
                    </a>
                <?php endif; ?>

                <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                    <label for="series-date-jump" style="font-size: 0.82rem; font-weight: 700; color: #6366f1; white-space: nowrap;">
                        Switch Date:
                    </label>
                    <select id="series-date-jump" class="edit-series-dates-select" style="min-width: 240px;" onchange="if(this.value && this.value != '<?= $event->id ?>') window.location.href = '<?= route('host/event/edit/') ?>' + this.value;" aria-label="Switch occurrence date">
                        <?php foreach ($recurringOccurrences as $occ): ?>
                            <?php
                                $occTime = strtotime($occ['date']);
                                $isCur = ($occ['id'] == $event->id);
                                $isPast = $occTime < time();
                            ?>
                            <option value="<?= $occ['id'] ?>" <?= $isCur ? 'selected' : '' ?>>
                                #<?= e($occ['recurrence_sequence'] ?? '?') ?> — <?= date('D, M d, Y • g:i A', $occTime) ?> <?= $isCur ? '★ (Current)' : ($isPast ? '(Past)' : '(Upcoming)') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($nextOcc): ?>
                    <a href="{{ route('host/event/edit/' . $nextOcc['id']) }}" class="admin-action-btn" style="padding: 0.5rem 0.85rem; font-size: 0.82rem; background: rgb(var(--text) / 0.06); text-decoration: none; border-radius: 8px; font-weight: 600;">
                        Next →
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-card" data-event-wizard data-wizard-mode="edit">
        <!-- Error / Feedback Messages -->
        <div class="auth-message" aria-live="polite" style="display: none;"></div>

        <?php $errorModel = $model ?? $event ?? null; ?>
        <?php if (isset($errorModel) && $errorModel->hasErrors()): ?>
            <div class="alert alert-danger" style="margin-bottom: 1.5rem; border-radius: 14px; padding: 1.15rem 1.35rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.28); color: #ef4444;">
                <h4 style="margin: 0 0 0.5rem; font-size: 0.95rem; font-weight: 800; display: flex; align-items: center; gap: 0.4rem;">
                    <span>⚠️</span> Please correct the following errors:
                </h4>
                <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.88rem; line-height: 1.6;">
                    <?php foreach ($errorModel->getErrorMessages() as $errorMessage): ?>
                        <li><?= e($errorMessage) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- 4-Step Progress Navigation (all steps unlocked in Edit Mode) -->
        <nav class="wizard-stepper-shell" aria-label="Event editing steps">
            <div class="wizard-mobile-bar">
                <span id="wizard-mobile-counter" class="wizard-mobile-counter">Step 1 of 4</span>
                <span id="wizard-mobile-title" class="wizard-mobile-title">Essentials &amp; Story</span>
            </div>
            <div class="wizard-progress-track" aria-hidden="true">
                <div id="wizard-progress-bar" class="wizard-progress-fill"></div>
            </div>
            <ol class="wizard-steps-list">
                <li>
                    <button type="button" class="wizard-step-btn is-active" data-step-target="1" aria-current="step">
                        <span class="wizard-step-num">1</span>
                        <span class="wizard-step-meta">
                            <span class="wizard-step-kicker">Step 1</span>
                            <span class="wizard-step-name">Essentials &amp; Story</span>
                        </span>
                    </button>
                </li>
                <li>
                    <button type="button" class="wizard-step-btn" data-step-target="2">
                        <span class="wizard-step-num">2</span>
                        <span class="wizard-step-meta">
                            <span class="wizard-step-kicker">Step 2</span>
                            <span class="wizard-step-name">Date &amp; Venue</span>
                        </span>
                    </button>
                </li>
                <li>
                    <button type="button" class="wizard-step-btn" data-step-target="3">
                        <span class="wizard-step-num">3</span>
                        <span class="wizard-step-meta">
                            <span class="wizard-step-kicker">Step 3</span>
                            <span class="wizard-step-name">Contacts &amp; Staff</span>
                        </span>
                    </button>
                </li>
                <li>
                    <button type="button" class="wizard-step-btn" data-step-target="4">
                        <span class="wizard-step-num">4</span>
                        <span class="wizard-step-meta">
                            <span class="wizard-step-kicker">Step 4</span>
                            <span class="wizard-step-name">Settings &amp; Save</span>
                        </span>
                    </button>
                </li>
            </ol>
            <div class="wizard-next-studio-pill">
                <span>Need to edit ticket tiers, seat maps, or guest lineup?</span>
                <a href="{{ route('host/event/' . $event->id . '/tickets-setup') }}" class="studio-quick-link">
                    <span>✨ Open Tickets &amp; Seating Studio</span>
                    <span>➔</span>
                </a>
            </div>
        </nav>

        <form id="edit-event-form" method="POST" action="{{ route('host/event/edit/' . $event->id) }}" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <!-- ═══════════════════════════════════════════════════
                 STEP 1: ESSENTIALS & STORY
                 ═══════════════════════════════════════════════════ -->
            <section class="wizard-step-panel is-active" data-step="1" aria-labelledby="step-1-heading">
                <div class="wizard-step-heading-bar">
                    <h2 id="step-1-heading" class="wizard-step-heading" tabindex="-1">1. Event Essentials &amp; Story</h2>
                    <p class="wizard-step-desc">Update your event title, category, cover banner, custom URL, and description.</p>
                </div>

                <div class="event-form-section">
                    <div class="event-section-header">
                        <div class="event-section-title-wrap">
                            <span class="event-section-icon">🎉</span>
                            <div>
                                <h3 class="event-section-title">Identity &amp; Branding</h3>
                                <p class="event-section-subtitle">Required fields are marked with an asterisk (*).</p>
                            </div>
                        </div>
                    </div>

                    <div class="event-grid-2">
                        <div class="event-field-group">
                            <label class="event-label" for="event-name">
                                Event Title / Name <span class="required-star">*</span>
                            </label>
                            <input type="text" id="event-name" name="event_name" class="event-input" required value="<?= e($event->name) ?>" placeholder="e.g. Summer Beats Festival 2026" enterkeyhint="next" data-error="err-event-name">
                            <div id="err-event-name" class="field-error-msg">Please enter an event title.</div>
                        </div>

                        <div class="event-field-group">
                            <label class="event-label" for="event-category">
                                Category <span class="required-star">*</span>
                            </label>
                            <select id="event-category" name="event_category" class="event-select" required data-error="err-event-category">
                                <?php foreach ($categoryList as $cat): ?>
                                    <option value="<?= e($cat) ?>" <?= ($event->category ?? 'Concerts') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div id="err-event-category" class="field-error-msg">Please select an event category.</div>
                        </div>
                    </div>

                    <div class="event-field-group">
                        <label class="event-label" for="event-image">
                            Event Cover Banner <span class="optional-tag">Optional</span>
                        </label>

                        <?php if (!empty($event->image)): ?>
                            <div id="current-image-wrapper" class="current-cover-bar">
                                <img src="<?= e($event->image) ?>" alt="Current Event Cover" class="current-cover-thumb">
                                <div>
                                    <strong style="font-size:0.88rem; color:rgb(var(--text)); display:block;">Current Cover Banner</strong>
                                    <span style="font-size:0.78rem; color:rgb(var(--muted));">Upload a new image below if you wish to replace it.</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="image-upload-card">
                            <input type="file" id="event-image" name="event_image" accept="image/jpeg,image/png,image/webp,image/gif" style="width:100%; font-size:0.9rem;">
                            <div id="image-preview-container" class="hidden preview-container">
                                <img id="image-preview" src="" alt="Event Image Preview">
                                <button type="button" id="remove-image-btn" class="preview-close-btn" title="Remove image" aria-label="Remove selected image">✕</button>
                            </div>
                            <small class="event-help-text" style="display:block; margin-top:0.5rem;">
                                Upload to replace the current banner (JPG, PNG, WEBP, GIF. Max 5MB). Leave blank to keep current image.
                            </small>
                        </div>
                    </div>

                    <div class="event-field-group">
                        <label class="event-label" for="custom-url">
                            Custom Event URL <span class="optional-tag">Optional</span>
                        </label>
                        <div class="url-slug-wrapper">
                            <span class="url-prefix-badge">/events/</span>
                            <?php $cleanCustomUrl = preg_replace('/-\d{4}-\d{2}-\d{2}$/', '', $event->custom_url ?? ''); ?>
                            <input type="text" id="custom-url" name="custom_url" class="url-slug-input" value="<?= e($cleanCustomUrl) ?>" placeholder="summer-beats-festival" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next">
                        </div>
                        <small class="event-help-text">
                            Short link for your event page. Leave empty to auto-generate from the event title.
                        </small>
                    </div>
                </div>

                <div class="event-form-section">
                    <div class="event-section-header">
                        <div class="event-section-title-wrap">
                            <span class="event-section-icon">📝</span>
                            <div>
                                <h3 class="event-section-title">Event Story &amp; Highlights</h3>
                                <p class="event-section-subtitle">Share what makes this experience memorable.</p>
                            </div>
                        </div>
                    </div>

                    <div class="event-field-group">
                        <label class="event-label" for="event-description">
                            Description &amp; Highlights <span class="required-star">*</span>
                        </label>
                        <textarea id="event-description" name="event_description" class="event-textarea" rows="5" required placeholder="Describe the program schedule, age restrictions, dress code, and what attendees should expect." data-error="err-event-description"><?= e(old('event_description', $event->description ?? '')) ?></textarea>
                        <div id="err-event-description" class="field-error-msg">Please provide an event description.</div>
                    </div>
                </div>

                <div class="wizard-nav-bar">
                    <a href="{{ route('host/event/management/' . $event->id) }}" class="form-cancel-btn">Cancel</a>
                    <button type="button" class="wizard-btn-primary" data-wizard-next enterkeyhint="next">
                        <span>Continue to Date &amp; Venue</span>
                        <span>➔</span>
                    </button>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════
                 STEP 2: DATE, TIME & VENUE
                 ═══════════════════════════════════════════════════ -->
            <section class="wizard-step-panel" data-step="2" aria-labelledby="step-2-heading" hidden>
                <div class="wizard-step-heading-bar">
                    <h2 id="step-2-heading" class="wizard-step-heading" tabindex="-1">2. Date, Time &amp; Venue</h2>
                    <p class="wizard-step-desc">Update schedule, location, and recurring series options.</p>
                </div>

                <div class="event-form-section">
                    <div class="event-section-header">
                        <div class="event-section-title-wrap">
                            <span class="event-section-icon">📅</span>
                            <div>
                                <h3 class="event-section-title">Schedule &amp; Location</h3>
                                <p class="event-section-subtitle">All fields below are required.</p>
                            </div>
                        </div>
                    </div>

                    <div class="event-grid-2">
                        <div class="event-field-group">
                            <label class="event-label" for="event-date">
                                Event Date <span class="required-star">*</span>
                            </label>
                            <div class="picker-wrapper">
                                <svg class="picker-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                    <line x1="16" y1="2" x2="16" y2="6" />
                                    <line x1="8" y1="2" x2="8" y2="6" />
                                    <line x1="3" y1="10" x2="21" y2="10" />
                                </svg>
                                <input type="text" id="event-date" name="event_date" class="event-input" required value="<?= e($eventDate ?? '') ?>" placeholder="Select a date" readonly data-error="err-event-date">
                            </div>
                            <div id="err-event-date" class="field-error-msg">Please select an event date.</div>
                        </div>

                        <div class="event-field-group">
                            <label class="event-label" for="event-time">
                                Start Time <span class="required-star">*</span>
                            </label>
                            <div class="picker-wrapper">
                                <svg class="picker-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" />
                                    <polyline points="12 6 12 12 16 14" />
                                </svg>
                                <input type="text" id="event-time" name="event_time" class="event-input" required value="<?= e($eventTime ?? '') ?>" placeholder="Select a time" readonly data-error="err-event-time">
                            </div>
                            <div id="err-event-time" class="field-error-msg">Please select a start time.</div>
                        </div>
                    </div>

                    <div class="event-grid-2">
                        <div class="event-field-group">
                            <label class="event-label" for="event-venue">
                                Venue Address <span class="required-star">*</span>
                            </label>
                            <input type="text" id="event-venue" name="event_venue" class="event-input" required value="<?= e($eventVenue ?? '') ?>" placeholder="e.g. Central Park" autocomplete="street-address" enterkeyhint="next" data-error="err-event-venue">
                            <div id="err-event-venue" class="field-error-msg">Please specify the venue address.</div>
                        </div>

                        <div class="event-field-group">
                            <label class="event-label" for="event-city">
                                City <span class="required-star">*</span>
                            </label>
                            <input type="text" id="event-city" name="event_city" class="event-input" required value="<?= e($eventCity ?? '') ?>" placeholder="e.g. New York" autocomplete="address-level2" enterkeyhint="next" data-error="err-event-city">
                            <div id="err-event-city" class="field-error-msg">Please specify the city.</div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($event->is_recurring) && !empty($event->recurrence_group_id)): ?>
                <!-- Recurring Series Scope Box -->
                <div class="setting-card" style="border: 1.5px solid rgba(99, 102, 241, 0.35); background: rgba(99, 102, 241, 0.04); border-radius: 16px; padding: 1.25rem;">
                    <div style="display: flex; align-items: flex-start; gap: 0.85rem;">
                        <span style="font-size: 1.35rem; flex-shrink: 0; margin-top: 2px;">🔄</span>
                        <div style="flex: 1; min-width: 0;">
                            <strong style="color: rgb(var(--text)); font-size: 0.98rem; display: block; line-height: 1.3;">
                                Recurring Event Series (Occurrence #<?= e($event->recurrence_sequence ?? 1) ?> of <?= e($event->recurrence_count ?? 'multiple') ?> &bull; <?= ucfirst(e($event->recurrence_type ?? 'recurring')) ?>)
                            </strong>
                            <p style="margin: 0.25rem 0 0.85rem; font-size: 0.82rem; color: rgb(var(--muted));">
                                Choose how your edits apply across occurrences in this series:
                            </p>

                            <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                                <label class="scope-radio-card">
                                    <input type="radio" name="recurrence_update_scope" value="this_only" checked style="margin-top: 3px; accent-color: #6366f1;">
                                    <div>
                                        <strong style="color: rgb(var(--text)); font-size: 0.92rem; display: block;">Update this occurrence only</strong>
                                        <span style="font-size: 0.8rem; color: rgb(var(--muted)); display: block; margin-top: 2px;">Applies strictly to #<?= e($event->recurrence_sequence ?? 1) ?> (<?= date('M j, Y', strtotime($event->date)) ?>). Other occurrences stay untouched.</span>
                                    </div>
                                </label>
                                <label class="scope-radio-card">
                                    <input type="radio" name="recurrence_update_scope" value="all_future" style="margin-top: 3px; accent-color: #6366f1;">
                                    <div>
                                        <strong style="color: rgb(var(--text)); font-size: 0.92rem; display: block;">Update this and all future occurrences</strong>
                                        <span style="font-size: 0.8rem; color: rgb(var(--muted)); display: block; margin-top: 2px;">Propagates title, description, venue, artwork, and custom slug to this and all upcoming occurrences.</span>
                                    </div>
                                </label>
                                <label class="scope-radio-card">
                                    <input type="radio" name="recurrence_update_scope" value="detach_single" style="margin-top: 3px; accent-color: #6366f1;">
                                    <div>
                                        <strong style="color: rgb(var(--text)); font-size: 0.92rem; display: block;">Change this occurrence to a normal (standalone) event</strong>
                                        <span style="font-size: 0.8rem; color: rgb(var(--muted)); display: block; margin-top: 2px;">Removes this date from the recurring series so it becomes an independent single event. Other dates stay in the series.</span>
                                    </div>
                                </label>
                                <label class="scope-radio-card">
                                    <input type="radio" name="recurrence_update_scope" value="convert_to_single" style="margin-top: 3px; accent-color: #ef4444;">
                                    <div>
                                        <strong style="color: rgb(var(--text)); font-size: 0.92rem; display: block;">Convert entire series back to a single normal event</strong>
                                        <span style="font-size: 0.8rem; color: rgb(var(--muted)); display: block; margin-top: 2px;">Keeps only this date as a normal event and deletes all other occurrences in the series (only allowed if no tickets were sold on those other dates).</span>
                                    </div>
                                </label>
                            </div>

                            <?php if (!empty($recurringOccurrences) && count($recurringOccurrences) > 1): ?>
                            <div style="margin-top: 1.1rem; padding-top: 1rem; border-top: 1px dashed rgba(99, 102, 241, 0.25); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.65rem;">
                                <span style="font-size: 0.82rem; color: rgb(var(--muted)); font-weight: 600;">
                                    Need to edit a different date?
                                </span>
                                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                    <label for="scope-date-jump" style="font-size: 0.8rem; font-weight: 700; color: #6366f1; white-space: nowrap;">
                                        Select Date:
                                    </label>
                                    <select id="scope-date-jump" class="edit-series-dates-select" style="min-width: 240px;" onchange="if(this.value && this.value != '<?= $event->id ?>') window.location.href = '<?= route('host/event/edit/') ?>' + this.value;" aria-label="Select date to edit">
                                        <?php foreach ($recurringOccurrences as $occ): ?>
                                            <option value="<?= $occ['id'] ?>" <?= $occ['id'] == $event->id ? 'selected' : '' ?>>
                                                #<?= e($occ['recurrence_sequence'] ?? '?') ?>: <?= date('D, M j, Y @ g:i A', strtotime($occ['date'])) ?> <?= $occ['id'] == $event->id ? '★ (Current)' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Option to convert this single event into a recurring series -->
                <div class="setting-tile" style="border-style: dashed;">
                    <label class="setting-tile-label" for="is-recurring-toggle">
                        <div class="setting-tile-checkbox-wrap">
                            <input type="checkbox" id="is-recurring-toggle" name="is_recurring" value="1" <?= !empty(old('is_recurring')) ? 'checked' : '' ?> class="setting-tile-checkbox">
                        </div>
                        <div class="setting-tile-content">
                            <div class="setting-tile-title">
                                <span>🔄</span> Convert to Recurring Event Series
                                <span class="optional-tag" style="font-size:0.7rem; background:rgb(var(--muted) / 0.12); padding:0.15rem 0.5rem; border-radius:99px; color:rgb(var(--muted));">Optional</span>
                            </div>
                            <div class="setting-tile-desc">
                                Want this event to repeat? Turn this on to automatically generate upcoming occurrences starting from this event's date.
                            </div>
                        </div>
                    </label>

                    <div id="recurrence-options-panel" style="display: <?= !empty(old('is_recurring')) ? 'block' : 'none' ?>; margin-top: 1.15rem; padding-top: 1.15rem; border-top: 1px solid rgb(var(--brand) / 0.15);">
                        <div class="event-grid-3">
                            <div class="event-field-group">
                                <label class="event-label" for="recurrence-type">Frequency</label>
                                <select id="recurrence-type" name="recurrence_type" class="event-select">
                                    <option value="weekly" <?= old('recurrence_type') === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                                    <option value="biweekly" <?= old('recurrence_type') === 'biweekly' ? 'selected' : '' ?>>Every 2 Weeks (Bi-weekly)</option>
                                    <option value="monthly" <?= old('recurrence_type') === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                                    <option value="daily" <?= old('recurrence_type') === 'daily' ? 'selected' : '' ?>>Daily</option>
                                </select>
                            </div>

                            <div class="event-field-group">
                                <label class="event-label" for="recurrence-interval">Repeat Every</label>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="number" id="recurrence-interval" name="recurrence_interval" class="event-input" min="1" max="52" value="<?= e(old('recurrence_interval', '1')) ?>" style="width: 84px;">
                                    <span id="recurrence-interval-unit" style="font-size: 0.85rem; color: rgb(var(--muted));">week(s)</span>
                                </div>
                            </div>

                            <div class="event-field-group">
                                <label class="event-label" for="recurrence-end-type">End Condition</label>
                                <select id="recurrence-end-type" name="recurrence_end_type" class="event-select">
                                    <option value="count" <?= old('recurrence_end_type') !== 'date' ? 'selected' : '' ?>>After set occurrences</option>
                                    <option value="date" <?= old('recurrence_end_type') === 'date' ? 'selected' : '' ?>>On a specific date</option>
                                </select>
                            </div>
                        </div>

                        <div class="event-grid-2" style="align-items: flex-end;">
                            <div class="event-field-group" id="group-recurrence-count">
                                <label class="event-label" for="recurrence-count">Total Occurrences (2 to 52)</label>
                                <input type="number" id="recurrence-count" name="recurrence_count" class="event-input" min="2" max="52" value="<?= e(old('recurrence_count', '4')) ?>" placeholder="e.g. 4">
                            </div>

                            <div class="event-field-group" id="group-recurrence-end-date" style="display: <?= old('recurrence_end_type') === 'date' ? 'block' : 'none' ?>;">
                                <label class="event-label" for="recurrence-end-date">Repeat Until Date</label>
                                <div class="picker-wrapper">
                                    <svg class="picker-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                        <line x1="16" y1="2" x2="16" y2="6" />
                                        <line x1="8" y1="2" x2="8" y2="6" />
                                        <line x1="3" y1="10" x2="21" y2="10" />
                                    </svg>
                                    <input type="text" id="recurrence-end-date" name="recurrence_end_date" class="event-input" value="<?= e(old('recurrence_end_date', '')) ?>" placeholder="Select end date" readonly>
                                </div>
                            </div>
                        </div>

                        <div id="recurrence-preview-box" style="padding: 0.75rem 1rem; background: rgb(var(--brand) / 0.08); border-radius: 10px; font-size: 0.84rem; color: rgb(var(--text)); display: flex; align-items: center; gap: 0.6rem;">
                            <span style="font-size: 1.1rem;">🗓️</span>
                            <span id="recurrence-preview-text">Configure schedule above to preview recurring occurrences.</span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="wizard-nav-bar">
                    <button type="button" class="wizard-btn-secondary" data-wizard-prev enterkeyhint="previous">
                        <span>←</span>
                        <span>Back</span>
                    </button>
                    <button type="button" class="wizard-btn-primary" data-wizard-next enterkeyhint="next">
                        <span>Continue to Contacts &amp; Staffing</span>
                        <span>➔</span>
                    </button>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════
                 STEP 3: CONTACTS & STAFFING (OPTIONAL)
                 ═══════════════════════════════════════════════════ -->
            <section class="wizard-step-panel" data-step="3" aria-labelledby="step-3-heading" hidden>
                <div class="wizard-step-heading-bar">
                    <h2 id="step-3-heading" class="wizard-step-heading" tabindex="-1">3. Organizer Contacts &amp; Staffing</h2>
                    <p class="wizard-step-desc">Update public contact details or request on-site event personnel.</p>
                </div>

                <div class="optional-step-banner">
                    <span style="font-size:1.25rem;">💡</span>
                    <div>
                        <strong>Everything on this step is optional.</strong> Update only what you need, or skip ahead to Step 4.
                    </div>
                </div>

                <div class="event-form-section">
                    <div class="event-section-header">
                        <div class="event-section-title-wrap">
                            <span class="event-section-icon">📞</span>
                            <div>
                                <h3 class="event-section-title">Organizer Contacts</h3>
                                <p class="event-section-subtitle">How attendees and staff can reach you for inquiries.</p>
                            </div>
                        </div>
                    </div>

                    <div class="event-grid-2">
                        <div class="event-field-group">
                            <label class="event-label" for="organizer-phone">
                                Phone Number <span class="optional-tag">Optional</span>
                            </label>
                            <input type="tel" id="organizer-phone" name="organizer_phone" class="event-input" value="<?= e(old('organizer_phone', $event->organizer_phone ?? '')) ?>" placeholder="+1 555 555 5555" autocomplete="tel" enterkeyhint="next">
                        </div>

                        <div class="event-field-group">
                            <label class="event-label" for="organizer-social">
                                Website or Social Link <span class="optional-tag">Optional</span>
                            </label>
                            <input type="url" id="organizer-social" name="organizer_social" class="event-input" value="<?= e(old('organizer_social', $event->organizer_social ?? '')) ?>" placeholder="https://... or @instagram" autocomplete="url" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next">
                        </div>
                    </div>
                </div>

                <div class="event-form-section staffing-request-section">
                    <div class="event-section-header">
                        <div class="event-section-title-wrap">
                            <span class="event-section-icon">🤝</span>
                            <div>
                                <h3 class="event-section-title">Organization Staffing Support</h3>
                                <p class="event-section-subtitle">Request trained gate scanners, ushers, support leads, or box office staff.</p>
                            </div>
                        </div>
                    </div>

                    <div class="setting-tile" style="margin-bottom: 1rem;">
                        <label class="setting-tile-label" for="request-staffing-toggle">
                            <div class="setting-tile-checkbox-wrap">
                                <input type="checkbox" id="request-staffing-toggle" name="request_staffing" value="1" <?= $hasStaffReq ? 'checked' : '' ?> onchange="toggleStaffingOptions(this.checked)" class="setting-tile-checkbox">
                            </div>
                            <div class="setting-tile-content">
                                <div class="setting-tile-title">
                                    <span>🤝</span> Request On-Site Event Staffing Assistance
                                    <span class="setting-badge-promo">Staff On-Demand</span>
                                </div>
                                <div class="setting-tile-desc">
                                    Check this box if you want vetted personnel to manage ticket scanning, ushering, customer support, or gate cashiers.
                                </div>
                            </div>
                        </label>
                    </div>

                    <div id="staffing-options-container" style="display: <?= $hasStaffReq ? 'block' : 'none' ?>; margin-top: 1rem; border-top: 1px dashed rgb(var(--muted) / 0.2); padding-top: 1.15rem;">
                        <p style="margin:0 0 0.9rem 0; font-size:0.88rem; font-weight:700; color:rgb(var(--text));">
                            Select the roles and quantities you need:
                        </p>

                        <div class="staff-roles-grid">
                            <div class="staff-role-card">
                                <div class="staff-role-header">
                                    <label style="display:flex; align-items:center; gap:0.5rem; font-weight:700; font-size:0.9rem; cursor:pointer;">
                                        <input type="checkbox" name="staff_roles[ticket-scanner][selected]" value="1" <?= (!empty($rolesReqData['ticket-scanner']['selected']) || old('staff_roles.ticket-scanner.selected')) ? 'checked' : '' ?> onchange="updateStaffSummary()" class="setting-tile-checkbox">
                                        <span>🎫 Ticket Scanner</span>
                                    </label>
                                    <div class="staff-role-qty-wrap">
                                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Qty:</span>
                                        <input type="number" name="staff_roles[ticket-scanner][qty]" class="staff-qty-input" value="<?= e(old('staff_roles.ticket-scanner.qty', $rolesReqData['ticket-scanner']['qty'] ?? '1')) ?>" min="1" max="20" onchange="updateStaffSummary()" aria-label="Ticket Scanner quantity">
                                    </div>
                                </div>
                                <p style="margin:0; font-size:0.8rem; color:rgb(var(--muted)); line-height:1.4;">
                                    Operates gate scanners, validates QR codes, and keeps check-in queues moving.
                                </p>
                            </div>

                            <div class="staff-role-card">
                                <div class="staff-role-header">
                                    <label style="display:flex; align-items:center; gap:0.5rem; font-weight:700; font-size:0.9rem; cursor:pointer;">
                                        <input type="checkbox" name="staff_roles[organizer-staff][selected]" value="1" <?= (!empty($rolesReqData['organizer-staff']['selected']) || old('staff_roles.organizer-staff.selected')) ? 'checked' : '' ?> onchange="updateStaffSummary()" class="setting-tile-checkbox">
                                        <span>🏷️ Usher / Coordination</span>
                                    </label>
                                    <div class="staff-role-qty-wrap">
                                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Qty:</span>
                                        <input type="number" name="staff_roles[organizer-staff][qty]" class="staff-qty-input" value="<?= e(old('staff_roles.organizer-staff.qty', $rolesReqData['organizer-staff']['qty'] ?? '1')) ?>" min="1" max="20" onchange="updateStaffSummary()" aria-label="Usher quantity">
                                    </div>
                                </div>
                                <p style="margin:0; font-size:0.8rem; color:rgb(var(--muted)); line-height:1.4;">
                                    Floor directions, VIP seating guidance, wristband checks, and crowd flow.
                                </p>
                            </div>

                            <div class="staff-role-card">
                                <div class="staff-role-header">
                                    <label style="display:flex; align-items:center; gap:0.5rem; font-weight:700; font-size:0.9rem; cursor:pointer;">
                                        <input type="checkbox" name="staff_roles[customer-support][selected]" value="1" <?= (!empty($rolesReqData['customer-support']['selected']) || old('staff_roles.customer-support.selected')) ? 'checked' : '' ?> onchange="updateStaffSummary()" class="setting-tile-checkbox">
                                        <span>🎧 Support Lead</span>
                                    </label>
                                    <div class="staff-role-qty-wrap">
                                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Qty:</span>
                                        <input type="number" name="staff_roles[customer-support][qty]" class="staff-qty-input" value="<?= e(old('staff_roles.customer-support.qty', $rolesReqData['customer-support']['qty'] ?? '1')) ?>" min="1" max="10" onchange="updateStaffSummary()" aria-label="Support Lead quantity">
                                    </div>
                                </div>
                                <p style="margin:0; font-size:0.8rem; color:rgb(var(--muted)); line-height:1.4;">
                                    Info desk operations, attendee assistance, receipt lookup, and lost &amp; found.
                                </p>
                            </div>

                            <div class="staff-role-card">
                                <div class="staff-role-header">
                                    <label style="display:flex; align-items:center; gap:0.5rem; font-weight:700; font-size:0.9rem; cursor:pointer;">
                                        <input type="checkbox" name="staff_roles[technical-ops][selected]" value="1" <?= (!empty($rolesReqData['technical-ops']['selected']) || old('staff_roles.technical-ops.selected')) ? 'checked' : '' ?> onchange="updateStaffSummary()" class="setting-tile-checkbox">
                                        <span>⚙️ Technical Ops</span>
                                    </label>
                                    <div class="staff-role-qty-wrap">
                                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Qty:</span>
                                        <input type="number" name="staff_roles[technical-ops][qty]" class="staff-qty-input" value="<?= e(old('staff_roles.technical-ops.qty', $rolesReqData['technical-ops']['qty'] ?? '1')) ?>" min="1" max="10" onchange="updateStaffSummary()" aria-label="Technical Ops quantity">
                                    </div>
                                </div>
                                <p style="margin:0; font-size:0.8rem; color:rgb(var(--muted)); line-height:1.4;">
                                    Scanner hardware setup, WiFi sync, power stations, and stage AV liaison.
                                </p>
                            </div>

                            <div class="staff-role-card">
                                <div class="staff-role-header">
                                    <label style="display:flex; align-items:center; gap:0.5rem; font-weight:700; font-size:0.9rem; cursor:pointer;">
                                        <input type="checkbox" name="staff_roles[finance-manager][selected]" value="1" <?= (!empty($rolesReqData['finance-manager']['selected']) || old('staff_roles.finance-manager.selected')) ? 'checked' : '' ?> onchange="updateStaffSummary()" class="setting-tile-checkbox">
                                        <span>💼 Box Office Cashier</span>
                                    </label>
                                    <div class="staff-role-qty-wrap">
                                        <span style="font-size:0.75rem; color:rgb(var(--muted));">Qty:</span>
                                        <input type="number" name="staff_roles[finance-manager][qty]" class="staff-qty-input" value="<?= e(old('staff_roles.finance-manager.qty', $rolesReqData['finance-manager']['qty'] ?? '1')) ?>" min="1" max="5" onchange="updateStaffSummary()" aria-label="Box Office Cashier quantity">
                                    </div>
                                </div>
                                <p style="margin:0; font-size:0.8rem; color:rgb(var(--muted)); line-height:1.4;">
                                    Door ticket purchases, physical receipts, gate reconciliation, and refunds.
                                </p>
                            </div>
                        </div>

                        <div class="event-field-group">
                            <label class="event-label" for="staff-notes">
                                Special Instructions for Team Staff
                            </label>
                            <textarea id="staff-notes" name="staff_notes" class="event-textarea" rows="2" placeholder="e.g. Report by 4:00 PM for gate briefing at Gate 2. Dress code: Black polo shirt."><?= e(old('staff_notes', $staffNotes ?? '')) ?></textarea>
                        </div>

                        <div id="staffing-summary-box" style="background:rgb(var(--brand) / 0.06); border:1px solid rgb(var(--brand) / 0.2); border-radius:12px; padding:0.85rem 1.15rem; font-size:0.85rem;">
                            <div style="font-weight:700; color:rgb(var(--brand)); margin-bottom:0.25rem; display:flex; align-items:center; gap:0.4rem;">
                                <span>📋</span> Staffing Request Summary: <span id="staffing-total-count" style="background:rgb(var(--brand)); color:#fff; padding:1px 8px; border-radius:99px; font-size:0.75rem;">0 Staff</span>
                            </div>
                            <div id="staffing-roles-summary" style="color:rgb(var(--muted)); font-size:0.82rem;">
                                Select one or more roles above to generate your staffing assistance package.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="wizard-nav-bar">
                    <button type="button" class="wizard-btn-secondary" data-wizard-prev enterkeyhint="previous">
                        <span>←</span>
                        <span>Back</span>
                    </button>
                    <button type="button" class="wizard-btn-primary" data-wizard-next enterkeyhint="next">
                        <span>Continue to Settings &amp; Save</span>
                        <span>➔</span>
                    </button>
                </div>
            </section>

            <!-- ═══════════════════════════════════════════════════
                 STEP 4: TICKETING SETTINGS, REVIEW & SAVE
                 ═══════════════════════════════════════════════════ -->
            <section class="wizard-step-panel" data-step="4" aria-labelledby="step-4-heading" hidden>
                <div class="wizard-step-heading-bar">
                    <h2 id="step-4-heading" class="wizard-step-heading" tabindex="-1">4. Ticketing Settings &amp; Save</h2>
                    <p class="wizard-step-desc">Configure fee pass-through, flyer landing page, and layaway options, then save your changes.</p>
                </div>

                <div class="event-form-section">
                    <div class="event-section-header">
                        <div class="event-section-title-wrap">
                            <span class="event-section-icon">⚙️</span>
                            <div>
                                <h3 class="event-section-title">Checkout &amp; Marketing Options</h3>
                                <p class="event-section-subtitle">Toggle the features you want enabled for this event.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Fee Settings -->
                    <div class="setting-tile">
                        <label class="setting-tile-label" for="pass-fee">
                            <div class="setting-tile-checkbox-wrap">
                                <input type="checkbox" id="pass-fee" name="pass_fee" value="1" <?= !empty($event->pass_fee) ? 'checked' : '' ?> class="setting-tile-checkbox">
                            </div>
                            <div class="setting-tile-content">
                                <div class="setting-tile-title">
                                    <span>💸</span> Pass <?= e($platformFee) ?>% Platform Fee to Attendees
                                    <span class="setting-badge-recommended">Recommended</span>
                                </div>
                                <div class="setting-tile-desc">
                                    <strong>ON:</strong> Attendees pay the <?= e($platformFee) ?>% ticketing fee at checkout.<br>
                                    <strong>OFF:</strong> You absorb the fee from your ticket payout so attendees see flat prices.
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- Dedicated Flyer Page -->
                    <div class="setting-tile setting-tile--flyer">
                        <input type="hidden" name="flyer_page_enabled" value="0">
                        <label class="setting-tile-label" for="flyer-page-enabled">
                            <div class="setting-tile-checkbox-wrap">
                                <input type="checkbox" id="flyer-page-enabled" name="flyer_page_enabled" value="1" <?= !empty(old('flyer_page_enabled', $event->flyer_page_enabled ?? 0)) ? 'checked' : '' ?> class="setting-tile-checkbox">
                            </div>
                            <div class="setting-tile-content">
                                <div class="setting-tile-title" style="color: #6366f1;">
                                    <span>🎨</span> Dedicated Visual Flyer Landing Page (<code><?= e(event_flyer_url($event)) ?></code>)
                                    <span class="setting-badge-promo">Social Ready</span>
                                </div>
                                <div class="setting-tile-desc">
                                    Provides an immersive artwork-background ticket booth with a short link — ideal for Instagram bios, TikTok, and WhatsApp broadcasts.
                                </div>
                            </div>
                        </label>
                    </div>

                    <!-- Partial Payment (Layaway Plan) Setting -->
                    <div class="setting-tile">
                        <input type="hidden" name="allow_partial_payment" value="0">
                        <label class="setting-tile-label" for="allow-partial-payment">
                            <div class="setting-tile-checkbox-wrap">
                                <input type="checkbox" id="allow-partial-payment" name="allow_partial_payment" value="1" <?= !empty(old('allow_partial_payment', $event->allow_partial_payment ?? 0)) ? 'checked' : '' ?> class="setting-tile-checkbox" onchange="document.getElementById('partial-payment-options').style.display = this.checked ? 'block' : 'none'">
                            </div>
                            <div class="setting-tile-content">
                                <div class="setting-tile-title">
                                    <span>💳</span> Allow Partial Payment (Layaway Plan)
                                    <span class="setting-badge-flexible">Flexible Checkout</span>
                                </div>
                                <div class="setting-tile-desc">
                                    Let attendees reserve tickets with an upfront deposit and pay the remaining balance in installments before the event.
                                </div>
                            </div>
                        </label>
                        <div id="partial-payment-options" style="display:<?= !empty(old('allow_partial_payment', $event->allow_partial_payment ?? 0)) ? 'block' : 'none' ?>; margin-top:1rem; padding-top:1rem; border-top:1px dashed rgb(var(--muted) / 0.2);">
                            <label class="event-label" for="partial-payment-min-percent" style="font-size:0.85rem;">Minimum Deposit Percentage</label>
                            <div style="display:flex; align-items:center; gap:0.6rem; margin-top:0.35rem; flex-wrap:wrap;">
                                <input type="number" id="partial-payment-min-percent" name="partial_payment_min_percent" class="event-input" value="<?= e(old('partial_payment_min_percent', $event->partial_payment_min_percent ?? 25)) ?>" min="10" max="90" step="5" style="width:110px;">
                                <span style="font-size:0.85rem; color:rgb(var(--muted)); font-weight:600;">% of ticket total (default 25%)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Summary Review Card -->
                <div class="wizard-review-card">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; flex-wrap:wrap;">
                        <h3 style="margin:0; font-size:1.05rem; font-weight:800; color:rgb(var(--text));">📋 Quick Event Summary</h3>
                        <span style="font-size:0.8rem; color:rgb(var(--muted));">Review your updated details</span>
                    </div>
                    <div class="wizard-review-grid">
                        <div class="wizard-review-item">
                            <div>
                                <span class="wizard-review-label">Event Title</span>
                                <span id="review-event-title" class="wizard-review-value"><?= e($event->name) ?></span>
                            </div>
                            <button type="button" class="wizard-review-edit-btn" data-wizard-jump="1">Edit</button>
                        </div>
                        <div class="wizard-review-item">
                            <div>
                                <span class="wizard-review-label">Category</span>
                                <span id="review-event-category" class="wizard-review-value"><?= e($event->category ?? 'Concerts') ?></span>
                            </div>
                            <button type="button" class="wizard-review-edit-btn" data-wizard-jump="1">Edit</button>
                        </div>
                        <div class="wizard-review-item">
                            <div>
                                <span class="wizard-review-label">Date &amp; Time</span>
                                <span id="review-event-datetime" class="wizard-review-value">—</span>
                            </div>
                            <button type="button" class="wizard-review-edit-btn" data-wizard-jump="2">Edit</button>
                        </div>
                        <div class="wizard-review-item">
                            <div>
                                <span class="wizard-review-label">Venue &amp; City</span>
                                <span id="review-event-location" class="wizard-review-value">—</span>
                            </div>
                            <button type="button" class="wizard-review-edit-btn" data-wizard-jump="2">Edit</button>
                        </div>
                        <div class="wizard-review-item">
                            <div>
                                <span class="wizard-review-label">Custom URL</span>
                                <span id="review-event-url" class="wizard-review-value">—</span>
                            </div>
                            <button type="button" class="wizard-review-edit-btn" data-wizard-jump="1">Edit</button>
                        </div>
                        <div class="wizard-review-item">
                            <div>
                                <span class="wizard-review-label">On-Site Staffing</span>
                                <span id="review-event-staffing" class="wizard-review-value">—</span>
                            </div>
                            <button type="button" class="wizard-review-edit-btn" data-wizard-jump="3">Edit</button>
                        </div>
                    </div>
                </div>

                <div class="wizard-nav-bar">
                    <button type="button" class="wizard-btn-secondary" data-wizard-prev enterkeyhint="previous">
                        <span>←</span>
                        <span>Back</span>
                    </button>
                    <div class="wizard-submit-group">
                        <a href="{{ route('host/event/management/' . $event->id) }}" class="form-cancel-btn">Cancel</a>
                        <button type="submit" class="form-publish-btn" enterkeyhint="done">
                            <span>💾</span> Save Changes
                        </button>
                        <button type="submit" name="save_and_tickets" value="1" class="form-publish-btn wizard-btn-studio">
                            <span>✨</span> Save &amp; Edit Tickets Studio ➔
                        </button>
                    </div>
                </div>
            </section>
        </form>
    </div>
</div>

<script>
function toggleStaffingOptions(checked) {
    var container = document.getElementById('staffing-options-container');
    if (container) {
        container.style.display = checked ? 'block' : 'none';
    }
    if (checked) {
        updateStaffSummary();
    }
}

function updateStaffSummary() {
    var cards = document.querySelectorAll('.staff-role-card');
    var totalStaff = 0;
    var selectedRoles = [];

    cards.forEach(function(card) {
        var checkbox = card.querySelector('input[type="checkbox"]');
        var qtyInput = card.querySelector('input[type="number"]');
        if (checkbox && checkbox.checked) {
            var qty = parseInt(qtyInput ? qtyInput.value : 1, 10) || 1;
            totalStaff += qty;
            var roleTitle = card.querySelector('label span') ? card.querySelector('label span').textContent.trim() : 'Role';
            selectedRoles.push('<strong>' + qty + 'x</strong> ' + roleTitle);
        }
    });

    var countBadge = document.getElementById('staffing-total-count');
    var summaryEl = document.getElementById('staffing-roles-summary');

    if (countBadge) {
        countBadge.textContent = totalStaff + ' Staff Member' + (totalStaff !== 1 ? 's' : '');
    }

    if (summaryEl) {
        if (selectedRoles.length === 0) {
            summaryEl.innerHTML = 'Select one or more roles above to generate your staffing assistance package.';
        } else {
            summaryEl.innerHTML = 'Requesting: ' + selectedRoles.join(', ') + '. Admin coordination will review and deploy qualified team members.';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var toggle = document.getElementById('request-staffing-toggle');
    if (toggle && toggle.checked) {
        updateStaffSummary();
    }
});
</script>
@endsection
