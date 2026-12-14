/*
 * Eventlyy Unified Ticket Scanner Engine
 * Shared by Admin, Host, and Event Security Scanners.
 * Eliminates pause/resume camera freezes and processing deadlocks.
 */
(function (global) {
    'use strict';

    var audioCtx = null;

    function getAudioContext() {
        if (!audioCtx) {
            var AC = global.AudioContext || global.webkitAudioContext;
            if (AC) audioCtx = new AC();
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(function () {});
        }
        return audioCtx;
    }

    function unlockAudio() {
        getAudioContext();
    }

    document.addEventListener('touchstart', unlockAudio, { once: true, passive: true });
    document.addEventListener('click', unlockAudio, { once: true });

    function playSound(type) {
        try {
            var ctx = getAudioContext();
            if (!ctx) return;
            var now = ctx.currentTime;

            if (type === 'success') {
                var o1 = ctx.createOscillator();
                var o2 = ctx.createOscillator();
                var g = ctx.createGain();
                o1.type = 'sine';
                o1.frequency.setValueAtTime(587.33, now);
                o2.type = 'sine';
                o2.frequency.setValueAtTime(880, now + 0.09);
                g.gain.setValueAtTime(0.2, now);
                g.gain.exponentialRampToValueAtTime(0.001, now + 0.32);
                o1.connect(g);
                o2.connect(g);
                g.connect(ctx.destination);
                o1.start(now);
                o1.stop(now + 0.09);
                o2.start(now + 0.09);
                o2.stop(now + 0.32);
            } else if (type === 'duplicate') {
                var od = ctx.createOscillator();
                var gd = ctx.createGain();
                od.type = 'sawtooth';
                od.frequency.setValueAtTime(220, now);
                od.frequency.setValueAtTime(180, now + 0.12);
                gd.gain.setValueAtTime(0.22, now);
                gd.gain.setValueAtTime(0.01, now + 0.09);
                gd.gain.setValueAtTime(0.22, now + 0.12);
                gd.gain.exponentialRampToValueAtTime(0.001, now + 0.32);
                od.connect(gd);
                gd.connect(ctx.destination);
                od.start(now);
                od.stop(now + 0.32);
            } else {
                var oe = ctx.createOscillator();
                var ge = ctx.createGain();
                oe.type = 'sawtooth';
                oe.frequency.setValueAtTime(145, now);
                oe.frequency.exponentialRampToValueAtTime(85, now + 0.28);
                ge.gain.setValueAtTime(0.24, now);
                ge.gain.exponentialRampToValueAtTime(0.001, now + 0.28);
                oe.connect(ge);
                ge.connect(ctx.destination);
                oe.start(now);
                oe.stop(now + 0.28);
            }
        } catch (e) {}
    }

    function vibrate(type) {
        if (!navigator.vibrate) return;
        if (type === 'success') navigator.vibrate([110, 50, 110]);
        else if (type === 'duplicate') navigator.vibrate([220, 90, 220]);
        else navigator.vibrate([320]);
    }

    function extractTicketCode(raw) {
        if (!raw) return '';
        var str = String(raw).trim();
        var urlMatch = str.match(/(?:ticket\/|qr\/|pass\/|code=)([A-Za-z0-9\-_]+)/i);
        if (urlMatch && urlMatch[1]) {
            return urlMatch[1].trim();
        }
        if (str.charAt(0) === '{' && str.charAt(str.length - 1) === '}') {
            try {
                var parsed = JSON.parse(str);
                if (parsed.ticket_code || parsed.code || parsed.id) {
                    return String(parsed.ticket_code || parsed.code || parsed.id).trim();
                }
            } catch (e) {}
        }
        return str;
    }

    function selectOptimalBackCamera(cameras) {
        if (!cameras || cameras.length === 0) return null;
        if (cameras.length === 1) return cameras[0];

        var scored = cameras.map(function (cam) {
            var lbl = (cam.label || '').toLowerCase();
            var score = 0;
            if (lbl.indexOf('back') !== -1 || lbl.indexOf('rear') !== -1 || lbl.indexOf('environment') !== -1) score += 100;
            if (lbl.indexOf('ultra') !== -1 || lbl.indexOf('0.5') !== -1 || lbl.indexOf('wide angle') !== -1) score -= 80;
            if (lbl.indexOf('telephoto') !== -1 || lbl.indexOf('zoom') !== -1 || lbl.indexOf('2x') !== -1 || lbl.indexOf('3x') !== -1) score -= 60;
            if (lbl.indexOf('main') !== -1 || lbl.indexOf('primary') !== -1 || lbl.indexOf('camera 0') !== -1 || lbl.indexOf('1x') !== -1) score += 50;
            return { cam: cam, score: score };
        });

        scored.sort(function (a, b) { return b.score - a.score; });
        return scored[0].cam;
    }

    function decodeQrFromImageFile(file, containerId) {
        return new Promise(function (resolve, reject) {
            if (!file) return reject(new Error('No image selected.'));

            function runHtml5Scan(target) {
                if (typeof Html5Qrcode === 'undefined') {
                    return reject(new Error('QR library not loaded.'));
                }
                var formats = (typeof Html5QrcodeSupportedFormats !== 'undefined')
                    ? [Html5QrcodeSupportedFormats.QR_CODE]
                    : undefined;
                var temp = new Html5Qrcode(containerId, {
                    formatsToSupport: formats,
                    verbose: false,
                    experimentalFeatures: { useBarCodeDetectorIfSupported: true }
                });
                temp.scanFile(target, false)
                    .then(function (txt) {
                        try { temp.clear(); } catch (e) {}
                        resolve(txt);
                    })
                    .catch(function (err) {
                        if (target !== file) {
                            temp.scanFile(file, false)
                                .then(function (txt2) {
                                    try { temp.clear(); } catch (e) {}
                                    resolve(txt2);
                                })
                                .catch(function (err2) {
                                    try { temp.clear(); } catch (e) {}
                                    reject(err2);
                                });
                        } else {
                            try { temp.clear(); } catch (e) {}
                            reject(err);
                        }
                    });
            }

            function canvasFallback() {
                var reader = new FileReader();
                reader.onload = function (ev) {
                    var img = new Image();
                    img.onload = function () {
                        var maxDim = 1280;
                        var scale = Math.min(1, maxDim / Math.max(img.width, img.height));
                        var w = Math.max(1, Math.round(img.width * scale));
                        var h = Math.max(1, Math.round(img.height * scale));
                        var canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        var ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);

                        if (typeof global.BarcodeDetector !== 'undefined') {
                            try {
                                var det = new global.BarcodeDetector({ formats: ['qr_code'] });
                                det.detect(canvas).then(function (codes) {
                                    if (codes && codes.length && codes[0].rawValue) {
                                        return resolve(codes[0].rawValue);
                                    }
                                    canvas.toBlob(function (b) { runHtml5Scan(b || file); }, 'image/jpeg', 0.92);
                                }).catch(function () {
                                    canvas.toBlob(function (b) { runHtml5Scan(b || file); }, 'image/jpeg', 0.92);
                                });
                                return;
                            } catch (e) {}
                        }
                        canvas.toBlob(function (b) { runHtml5Scan(b || file); }, 'image/jpeg', 0.92);
                    };
                    img.onerror = function () { runHtml5Scan(file); };
                    img.src = ev.target.result;
                };
                reader.onerror = function () { runHtml5Scan(file); };
                reader.readAsDataURL(file);
            }

            if (typeof global.BarcodeDetector !== 'undefined' && typeof global.createImageBitmap === 'function') {
                try {
                    var detector = new global.BarcodeDetector({ formats: ['qr_code'] });
                    global.createImageBitmap(file).then(function (bitmap) {
                        return detector.detect(bitmap).then(function (codes) {
                            if (bitmap.close) bitmap.close();
                            if (codes && codes.length && codes[0].rawValue) {
                                return resolve(codes[0].rawValue);
                            }
                            canvasFallback();
                        });
                    }).catch(canvasFallback);
                    return;
                } catch (e) {}
            }
            canvasFallback();
        });
    }

    function postVerifyJson(url, payload, csrfToken) {
        var params = new URLSearchParams();
        Object.keys(payload).forEach(function (k) {
            if (payload[k] !== undefined && payload[k] !== null) {
                params.append(k, String(payload[k]));
            }
        });
        if (csrfToken) params.append('csrf_token', csrfToken);

        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || ''
            },
            body: params.toString()
        }).then(function (res) {
            return res.text().then(function (txt) {
                var data = null;
                try { data = JSON.parse(txt); } catch (e) {}
                if (!data) {
                    throw new Error('Server returned HTTP ' + res.status + '. Please refresh and try again.');
                }
                return data;
            });
        });
    }

    function createController(opts) {
        var containerId = opts.containerId;
        var focusWrapperId = opts.focusWrapperId || null;
        var torchBtnId = opts.torchBtnId || null;
        var cooldownMs = opts.cooldownMs || 2600;
        var onStatus = opts.onStatus || function () {};
        var onError = opts.onError || function () {};
        var onVerify = opts.onVerify;

        var scanner = null;
        var activeTrack = null;
        var isTorchOn = false;
        var isVerifying = false;
        var cooldownUntil = 0;
        var lastCode = '';
        var lastScanAt = 0;
        var resumeTimer = null;

        function setTorchVisible(visible) {
            if (!torchBtnId) return;
            var btn = document.getElementById(torchBtnId);
            if (btn) btn.style.display = visible ? 'inline-flex' : 'none';
        }

        function enhanceVideo() {
            var el = document.getElementById(containerId);
            if (!el) return;
            var video = el.querySelector('video');
            if (!video) return;
            video.setAttribute('playsinline', 'true');
            video.setAttribute('webkit-playsinline', 'true');
            video.muted = true;

            if (video.srcObject && video.srcObject.getVideoTracks) {
                var tracks = video.srcObject.getVideoTracks();
                if (tracks && tracks.length) {
                    activeTrack = tracks[0];
                    var caps = typeof activeTrack.getCapabilities === 'function' ? activeTrack.getCapabilities() : null;
                    if (caps) {
                        var adv = {};
                        if (caps.focusMode && caps.focusMode.indexOf('continuous') !== -1) adv.focusMode = 'continuous';
                        if (caps.exposureMode && caps.exposureMode.indexOf('continuous') !== -1) adv.exposureMode = 'continuous';
                        if (Object.keys(adv).length && activeTrack.applyConstraints) {
                            activeTrack.applyConstraints({ advanced: [adv] }).catch(function () {});
                        }
                        setTorchVisible(!!caps.torch);
                    }
                }
            }
        }

        if (focusWrapperId) {
            var wrap = document.getElementById(focusWrapperId);
            if (wrap && !wrap.dataset.scannerFocusBound) {
                wrap.dataset.scannerFocusBound = 'true';
                wrap.addEventListener('click', function (e) {
                    if (!activeTrack || typeof activeTrack.applyConstraints !== 'function') return;
                    var rect = wrap.getBoundingClientRect();
                    var caps = typeof activeTrack.getCapabilities === 'function' ? activeTrack.getCapabilities() : null;
                    var adv = {};
                    if (caps && caps.pointsOfInterest) {
                        adv.pointsOfInterest = [{
                            x: Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width)),
                            y: Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height))
                        }];
                    }
                    if (caps && caps.focusMode && caps.focusMode.indexOf('continuous') !== -1) adv.focusMode = 'continuous';
                    if (Object.keys(adv).length) activeTrack.applyConstraints({ advanced: [adv] }).catch(function () {});
                });
            }
        }

        function submitCode(rawCode, fromCamera) {
            var code = extractTicketCode(rawCode);
            if (!code) return Promise.resolve();

            var now = Date.now();
            if (isVerifying) return Promise.resolve();
            if (fromCamera && now < cooldownUntil) return Promise.resolve();
            if (fromCamera && code === lastCode && (now - lastScanAt) < 4500) return Promise.resolve();

            isVerifying = true;
            lastCode = code;
            lastScanAt = now;
            cooldownUntil = now + cooldownMs;
            unlockAudio();

            onStatus('Verifying ' + code + '...', 'info');

            return Promise.resolve(onVerify(code, !!fromCamera))
                .finally(function () {
                    isVerifying = false;
                    if (resumeTimer) clearTimeout(resumeTimer);
                    resumeTimer = setTimeout(function () {
                        cooldownUntil = 0;
                        onStatus('Ready — point camera at QR code', 'info');
                    }, cooldownMs);
                });
        }

        function stop() {
            if (resumeTimer) {
                clearTimeout(resumeTimer);
                resumeTimer = null;
            }
            if (activeTrack && isTorchOn && typeof activeTrack.applyConstraints === 'function') {
                activeTrack.applyConstraints({ advanced: [{ torch: false }] }).catch(function () {});
            }
            activeTrack = null;
            isTorchOn = false;
            setTorchVisible(false);

            if (!scanner) return;
            var inst = scanner;
            scanner = null;
            try {
                if (inst.isScanning) {
                    inst.stop().then(function () {
                        try { inst.clear(); } catch (e) {}
                    }).catch(function () {
                        try { inst.clear(); } catch (e) {}
                    });
                } else {
                    try { inst.clear(); } catch (e) {}
                }
            } catch (e) {}
        }

        function start() {
            stop();
            if (typeof Html5Qrcode === 'undefined') {
                onError('QR scanner library failed to load. Please refresh or use Manual Entry.');
                return;
            }

            var isSecure = global.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
            if (!isSecure && (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia)) {
                onError('Live camera requires HTTPS on mobile browsers. Use "Snap Photo / Upload QR" or Manual Entry.');
                return;
            }

            var formats = (typeof Html5QrcodeSupportedFormats !== 'undefined')
                ? [Html5QrcodeSupportedFormats.QR_CODE]
                : undefined;

            try {
                scanner = new Html5Qrcode(containerId, {
                    formatsToSupport: formats,
                    verbose: false,
                    experimentalFeatures: { useBarCodeDetectorIfSupported: false }
                });
            } catch (e) {
                onError('Could not initialize camera scanner: ' + e.message);
                scanner = null;
                return;
            }

            var config = {
                fps: 15,
                qrbox: function (vw, vh) {
                    var dimension = Math.min(vw || 300, vh || 300);
                    var box = Math.min(dimension, Math.max(190, Math.min(400, Math.floor(dimension * 0.88))));
                    return { width: box, height: box };
                }
            };

            onStatus('Starting camera...', 'info');

            var onScan = function (decodedText) {
                submitCode(decodedText, true);
            };
            var onReady = function () {
                enhanceVideo();
                onStatus('Ready — point camera at QR code', 'info');
            };
            var onFail = function (err) {
                var msg = (err && err.message) ? err.message : String(err || '');
                if (!isSecure) {
                    onError('Live camera requires HTTPS on mobile browsers. Use "Snap Photo / Upload QR" or Manual Entry.');
                } else if (msg.indexOf('NotAllowed') !== -1 || msg.indexOf('Permission') !== -1) {
                    onError('Camera permission denied. Allow camera access in browser settings or use "Snap Photo / Upload QR".');
                } else {
                    onError('Unable to start camera. Try "Snap Photo / Upload QR" or Manual Entry.');
                }
                stop();
            };

            var startWithParam = function (param) {
                var videoConstraints = {
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                };
                if (typeof param === 'string') {
                    videoConstraints.deviceId = { exact: param };
                } else if (param && param.facingMode) {
                    videoConstraints.facingMode = { ideal: param.facingMode };
                }

                var scanConfig = Object.assign({}, config, {
                    videoConstraints: videoConstraints
                });
                return scanner.start(param, scanConfig, onScan, function () {});
            };

            startWithParam({ facingMode: 'environment' })
                .catch(function () {
                    if (typeof Html5Qrcode.getCameras !== 'function') {
                        return Promise.reject();
                    }
                    return Html5Qrcode.getCameras().then(function (cams) {
                        var best = selectOptimalBackCamera(cams);
                        if (!best || !best.id) return Promise.reject();
                        return startWithParam(best.id);
                    });
                })
                .catch(function () {
                    return startWithParam({ facingMode: 'user' });
                })
                .then(onReady)
                .catch(onFail);
        }

        function resumeNow() {
            if (resumeTimer) {
                clearTimeout(resumeTimer);
                resumeTimer = null;
            }
            cooldownUntil = 0;
            lastCode = '';
            onStatus('Ready — point camera at QR code', 'info');
        }

        function toggleTorch() {
            if (!activeTrack || typeof activeTrack.applyConstraints !== 'function') return;
            isTorchOn = !isTorchOn;
            activeTrack.applyConstraints({ advanced: [{ torch: isTorchOn }] })
                .then(function () {
                    if (!torchBtnId) return;
                    var btn = document.getElementById(torchBtnId);
                    if (btn) {
                        btn.textContent = isTorchOn ? '🔦 Torch ON' : '⚡ Torch';
                        btn.style.background = isTorchOn ? '#f59e0b' : '';
                        btn.style.color = isTorchOn ? '#000000' : '';
                    }
                })
                .catch(function () { isTorchOn = false; });
        }

        function scanFile(file) {
            if (!file) return Promise.resolve();
            onStatus('Decoding QR from photo...', 'info');
            return decodeQrFromImageFile(file, containerId)
                .then(function (decoded) {
                    return submitCode(decoded, false);
                });
        }

        return {
            start: start,
            stop: stop,
            resumeNow: resumeNow,
            toggleTorch: toggleTorch,
            scanFile: scanFile,
            submitCode: submitCode
        };
    }

    global.EventlyyScanner = {
        extractTicketCode: extractTicketCode,
        playSound: playSound,
        vibrate: vibrate,
        unlockAudio: unlockAudio,
        postVerifyJson: postVerifyJson,
        createController: createController
    };
})(window);
