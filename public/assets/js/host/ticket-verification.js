/*
 * Eventlyy Host & Admin Ticket Verification Controller
 * Powered by EventlyyScanner (public/assets/js/scanner-engine.js)
 */
(function () {
    'use strict';

    var toggleScannerBtn = document.getElementById('toggle-scanner-btn');
    var toggleManualInputBtn = document.getElementById('toggle-manual-input-btn');
    var scannerView = document.getElementById('scanner-view');
    var manualInputView = document.getElementById('manual-input-view');
    var ticketCodeInput = document.getElementById('ticket-code-input');
    var verifyForm = document.getElementById('manual-verify-form');
    var scannerStatus = document.getElementById('scanner-status');
    var searchInput = document.getElementById('search-verified-tickets');
    var logList = document.getElementById('verified-tickets-list');
    var emptyLogMsg = document.getElementById('empty-log');
    var clearResultBtn = document.getElementById('clear-result-btn');
    var verificationResult = document.getElementById('verification-result');
    var undoCheckinBtn = document.getElementById('undo-checkin-btn');

    var isScannerActive = false;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function updateStatus(message, type) {
        if (!scannerStatus) return;
        scannerStatus.textContent = message;
        scannerStatus.className = 'scanner-status scanner-' + (type || 'info');
        scannerStatus.style.display = 'block';
    }

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        var input = verifyForm ? verifyForm.querySelector('input[name="csrf_token"]') : null;
        return input ? input.value : '';
    }

    function renderResult(data, code) {
        var isSuccess = !!data.success;
        var statusType = data.status || (isSuccess ? 'success' : 'error');
        var ticket = data.ticket || null;
        var attendeeName = ticket ? (ticket.attendee_name || 'Attendee') : 'Guest';
        var typeName = ticket ? (ticket.ticket_type || ticket.ticket_type_name || 'General Admission') : 'Pass';
        var displayCode = ticket ? (ticket.id || code) : code;
        var checkedTime = (ticket && ticket.checked_in_at)
            ? new Date(ticket.checked_in_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
            : new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

        if (isSuccess) {
            EventlyyScanner.playSound('success');
            EventlyyScanner.vibrate('success');
            updateStatus('🟢 Admitted: ' + attendeeName + ' (' + displayCode + ')', 'success');
        } else if (statusType === 'duplicate') {
            EventlyyScanner.playSound('duplicate');
            EventlyyScanner.vibrate('duplicate');
            updateStatus('⚠️ Already Checked In: ' + attendeeName + ' (' + displayCode + ')', 'error');
        } else {
            EventlyyScanner.playSound('error');
            EventlyyScanner.vibrate('error');
            updateStatus('❌ ' + (data.message || 'Check-in failed'), 'error');
        }

        if (ticketCodeInput) ticketCodeInput.value = displayCode;

        var successCard = document.getElementById('ticket-success-card');
        var errorCard = document.getElementById('ticket-error-card');
        if (!verificationResult) return;

        verificationResult.classList.remove('hidden');

        if (isSuccess) {
            if (successCard) successCard.classList.remove('hidden');
            if (errorCard) errorCard.classList.add('hidden');
            if (undoCheckinBtn) undoCheckinBtn.classList.remove('hidden');

            var nameEl = document.getElementById('ticket-success-attendee-name');
            var typeEl = document.getElementById('ticket-success-ticket-type');
            var codeEl = document.getElementById('ticket-success-code');
            var barcodeEl = document.getElementById('ticket-success-barcode-code');
            var timeEl = document.getElementById('ticket-success-time');
            var avatarEl = document.getElementById('ticket-success-avatar');

            if (nameEl) nameEl.textContent = attendeeName;
            if (typeEl) typeEl.textContent = typeName + ' Ticket';
            if (codeEl) codeEl.textContent = displayCode;
            if (barcodeEl) barcodeEl.textContent = displayCode;
            if (timeEl) timeEl.textContent = checkedTime;
            if (avatarEl) avatarEl.textContent = attendeeName.substring(0, 2).toUpperCase();

            if (logList && !logList.querySelector('[data-code="' + displayCode + '"]')) {
                var newRow = '<article class="verified-ticket-item" data-code="' + escapeHtml(displayCode) + '" id="verified-item-' + escapeHtml(displayCode) + '">' +
                    '<div class="ticket-info" style="min-width: 0; flex: 1;">' +
                    '<h4 style="margin: 0 0 2px; font-size: 0.92rem; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: rgb(var(--text));">' + escapeHtml(attendeeName) + '</h4>' +
                    '<p class="ticket-meta" style="margin: 0; font-size: 0.8rem; color: rgb(var(--muted));">Code: <strong style="font-family: monospace; color: rgb(var(--text));">' + escapeHtml(displayCode) + '</strong> &bull; ' + escapeHtml(typeName) + '</p>' +
                    '<p class="ticket-time" style="margin: 2px 0 0; font-size: 0.76rem; color: #10b981; font-weight: 700;">✓ Checked in at ' + checkedTime + '</p>' +
                    '</div>' +
                    '<button class="btn-icon remove-checkin-btn" aria-label="Undo check-in status" title="Undo check-in" onclick="removeVerifiedTicket(\'' + escapeHtml(displayCode) + '\')">✕</button>' +
                    '</article>';
                logList.insertAdjacentHTML('afterbegin', newRow);
            }
            if (emptyLogMsg) emptyLogMsg.classList.add('hidden');

            var checkinCountEl = document.getElementById('verified-tickets-count');
            var remainingCountEl = document.getElementById('remaining-tickets-count');
            var tabBadge = document.getElementById('tv-tab-log-badge');
            var logCountDisplay = document.getElementById('log-count-display');

            if (checkinCountEl) {
                var next = (parseInt(checkinCountEl.textContent, 10) || 0) + 1;
                checkinCountEl.textContent = next;
                if (tabBadge) tabBadge.textContent = next;
                if (logCountDisplay) logCountDisplay.textContent = next;
            }
            if (remainingCountEl) {
                var rem = parseInt(remainingCountEl.textContent, 10) || 0;
                remainingCountEl.textContent = Math.max(0, rem - 1);
            }
        } else {
            if (successCard) successCard.classList.add('hidden');
            if (errorCard) errorCard.classList.remove('hidden');
            if (undoCheckinBtn) undoCheckinBtn.classList.add('hidden');

            var titleEl = document.getElementById('ticket-error-title');
            var badgeEl = document.getElementById('ticket-error-badge');
            var codeValEl = document.getElementById('ticket-error-code-val');
            if (titleEl) titleEl.textContent = data.message || 'Check-in failed';
            if (badgeEl) badgeEl.textContent = String(statusType).toUpperCase();
            if (codeValEl) codeValEl.textContent = displayCode;
        }
    }

    var controller = window.EventlyyScanner
        ? window.EventlyyScanner.createController({
            containerId: 'qr-scanner',
            focusWrapperId: 'scanner-preview-wrapper',
            torchBtnId: 'tv-torch-toggle-btn',
            cooldownMs: 2600,
            onStatus: updateStatus,
            onError: function (msg) {
                updateStatus('⚠️ ' + msg, 'error');
            },
            onVerify: function (code) {
                var eventIdInput = verifyForm ? verifyForm.querySelector('input[name="event_id"]') : null;
                var eventId = eventIdInput ? eventIdInput.value : '';
                var postUrl = (verifyForm && verifyForm.getAttribute('action')) ? verifyForm.getAttribute('action') : '/host/event/ticket-verification';

                return EventlyyScanner.postVerifyJson(
                    postUrl,
                    { ticket_code: code, code: code, event_id: eventId, ajax: 1 },
                    getCsrfToken()
                )
                .then(function (data) {
                    renderResult(data, code);
                })
                .catch(function (err) {
                    EventlyyScanner.playSound('error');
                    EventlyyScanner.vibrate('error');
                    updateStatus('❌ ' + (err.message || 'Network error'), 'error');
                });
            }
        })
        : null;

    window.toggleScannerTorch = function () {
        if (controller) controller.toggleTorch();
    };

    window.scanQrFromPhoto = function (input) {
        if (!controller || !input.files || !input.files.length) return;
        var file = input.files[0];
        controller.scanFile(file)
            .catch(function () {
                updateStatus('⚠️ Could not read a QR code from that photo. Ensure good lighting and try again.', 'error');
            })
            .finally(function () {
                input.value = '';
            });
    };

    // Intercept manual form submission so it also uses the clean AJAX path
    if (verifyForm) {
        verifyForm.addEventListener('submit', function (e) {
            if (!controller || !ticketCodeInput) return;
            var code = ticketCodeInput.value.trim();
            if (!code) return;
            e.preventDefault();
            controller.submitCode(code, false);
        });
    }

    if (toggleScannerBtn) {
        toggleScannerBtn.addEventListener('click', function () {
            isScannerActive = true;
            EventlyyScanner && EventlyyScanner.unlockAudio();
            if (scannerView) scannerView.classList.remove('hidden');
            if (manualInputView) manualInputView.classList.add('hidden');
            toggleScannerBtn.classList.add('hidden');
            if (toggleManualInputBtn) toggleManualInputBtn.classList.remove('hidden');
            if (controller) setTimeout(function () { controller.start(); }, 80);
        });
    }

    if (toggleManualInputBtn) {
        toggleManualInputBtn.addEventListener('click', function () {
            isScannerActive = false;
            if (controller) controller.stop();
            if (scannerView) scannerView.classList.add('hidden');
            if (manualInputView) manualInputView.classList.remove('hidden');
            if (toggleScannerBtn) toggleScannerBtn.classList.remove('hidden');
            toggleManualInputBtn.classList.add('hidden');
            if (ticketCodeInput) setTimeout(function () { ticketCodeInput.focus(); }, 50);
        });
    }

    if (clearResultBtn) {
        clearResultBtn.addEventListener('click', function () {
            if (verificationResult) verificationResult.classList.add('hidden');
            if (ticketCodeInput) ticketCodeInput.focus();
            if (isScannerActive && controller) controller.resumeNow();
        });
    }

    // Play feedback if rendered with server-side result
    document.addEventListener('DOMContentLoaded', function () {
        if (!verificationResult || verificationResult.classList.contains('hidden') || !window.EventlyyScanner) return;
        var status = verificationResult.getAttribute('data-status') || '';
        var type = verificationResult.getAttribute('data-type') || '';
        if (status === 'success') {
            EventlyyScanner.playSound('success');
            EventlyyScanner.vibrate('success');
        } else if (type === 'duplicate' || status === 'warning') {
            EventlyyScanner.playSound('duplicate');
            EventlyyScanner.vibrate('duplicate');
        } else if (status === 'error' || type === 'invalid' || type === 'cancelled') {
            EventlyyScanner.playSound('error');
            EventlyyScanner.vibrate('error');
        }
    });

    // Checked-in log filter
    if (searchInput && logList) {
        searchInput.addEventListener('input', function (e) {
            var query = (e.target.value || '').toLowerCase().trim();
            var items = logList.querySelectorAll('.verified-ticket-item');
            var visibleCount = 0;

            items.forEach(function (item) {
                var attendeeName = (item.querySelector('h4') ? item.querySelector('h4').textContent : '').toLowerCase();
                var ticketCode = (item.querySelector('strong') ? item.querySelector('strong').textContent : '').toLowerCase();
                if (attendeeName.indexOf(query) !== -1 || ticketCode.indexOf(query) !== -1) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            if (emptyLogMsg) {
                emptyLogMsg.classList.toggle('hidden', !(items.length > 0 && visibleCount === 0));
            }
        });
    }

    // Undo Check-In
    window.removeVerifiedTicket = function (code) {
        if (!code) return;
        if (!confirm('Are you sure you want to undo check-in for ticket ' + code + '? The attendee will be marked as awaiting entry.')) {
            return;
        }

        var csrfToken = getCsrfToken();
        var itemToRemove = logList ? logList.querySelector('[data-code="' + code + '"]') : null;
        var btn = itemToRemove ? itemToRemove.querySelector('.remove-checkin-btn') : null;
        if (btn) {
            btn.disabled = true;
            btn.textContent = '...';
        }

        fetch('/host/event/ticket/' + encodeURIComponent(code) + '/action', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ action: 'uncheck', csrf_token: csrfToken })
        })
        .then(function (res) {
            return res.json().then(function (data) {
                if (!res.ok) throw new Error(data.message || 'Failed to undo check-in.');
                return data;
            });
        })
        .then(function () {
            if (itemToRemove) {
                itemToRemove.remove();
                var remainingItems = logList ? logList.querySelectorAll('.verified-ticket-item') : [];
                if (remainingItems.length === 0 && emptyLogMsg) emptyLogMsg.classList.remove('hidden');
            }

            var checkinCountEl = document.getElementById('verified-tickets-count');
            var remainingCountEl = document.getElementById('remaining-tickets-count');
            if (checkinCountEl && remainingCountEl) {
                var currentChecked = parseInt(checkinCountEl.textContent, 10) || 0;
                var currentRemaining = parseInt(remainingCountEl.textContent, 10) || 0;
                if (currentChecked > 0) {
                    checkinCountEl.textContent = currentChecked - 1;
                    remainingCountEl.textContent = currentRemaining + 1;
                    var tabBadge = document.getElementById('tv-tab-log-badge');
                    var logCountDisplay = document.getElementById('log-count-display');
                    if (tabBadge) tabBadge.textContent = currentChecked - 1;
                    if (logCountDisplay) logCountDisplay.textContent = currentChecked - 1;
                }
            }
        })
        .catch(function (err) {
            alert('Error: ' + err.message);
            if (btn) {
                btn.disabled = false;
                btn.textContent = '✕';
            }
        });
    };
})();
