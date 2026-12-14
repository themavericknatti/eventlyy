/*
 * Shared QR camera and image scanner for host, admin, and security check-in.
 */
(function (global) {
    'use strict';

    var audioContext = null;

    function getAudioContext() {
        if (!audioContext) {
            var AudioContextClass = global.AudioContext || global.webkitAudioContext;
            if (AudioContextClass) audioContext = new AudioContextClass();
        }
        if (audioContext && audioContext.state === 'suspended') {
            audioContext.resume().catch(function () {});
        }
        return audioContext;
    }

    function playSound(type) {
        try {
            var context = getAudioContext();
            if (!context) return;
            var now = context.currentTime;
            var oscillator = context.createOscillator();
            var gain = context.createGain();
            var tones = type === 'success' ? [587.33, 880] : (type === 'duplicate' ? [220, 180] : [145, 85]);

            oscillator.type = type === 'success' ? 'sine' : 'sawtooth';
            oscillator.frequency.setValueAtTime(tones[0], now);
            if (tones[1]) oscillator.frequency.setValueAtTime(tones[1], now + 0.12);
            gain.gain.setValueAtTime(0.2, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.3);
            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start(now);
            oscillator.stop(now + 0.3);
        } catch (error) {
            // Audio feedback is optional; camera and verification must continue.
        }
    }

    function vibrate(type) {
        if (!navigator.vibrate) return;
        if (type === 'success') navigator.vibrate([110, 50, 110]);
        else if (type === 'duplicate') navigator.vibrate([220, 90, 220]);
        else navigator.vibrate([320]);
    }

    function extractTicketCode(rawValue) {
        if (!rawValue) return '';
        var value = String(rawValue).trim();
        var urlMatch = value.match(/(?:ticket\/|qr\/|pass\/|code=)([A-Za-z0-9\-_]+)/i);
        if (urlMatch && urlMatch[1]) return urlMatch[1].trim();

        if (value.charAt(0) === '{' && value.charAt(value.length - 1) === '}') {
            try {
                var parsed = JSON.parse(value);
                var code = parsed.ticket_code || parsed.code || parsed.id;
                if (code) return String(code).trim();
            } catch (error) {
                return value;
            }
        }
        return value;
    }

    function postVerifyJson(url, payload, csrfToken) {
        var params = new URLSearchParams();
        Object.keys(payload).forEach(function (key) {
            if (payload[key] !== undefined && payload[key] !== null) {
                params.append(key, String(payload[key]));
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
        }).then(function (response) {
            return response.text().then(function (text) {
                try {
                    return JSON.parse(text);
                } catch (error) {
                    throw new Error('Server returned HTTP ' + response.status + '. Please refresh and try again.');
                }
            });
        });
    }

    function createController(options) {
        var containerId = options.containerId;
        var torchButtonId = options.torchBtnId || null;
        var onStatus = options.onStatus || function () {};
        var onError = options.onError || function () {};
        var onVerify = options.onVerify;
        var initialMarkup = '';
        var controls = null;
        var video = null;
        var activeTrack = null;
        var isStarting = false;
        var isVerifying = false;
        var torchEnabled = false;
        var lastCameraCode = '';
        var runId = 0;
        var container = document.getElementById(containerId);
        if (container) initialMarkup = container.innerHTML;

        function setTorchButton(visible) {
            if (!torchButtonId) return;
            var button = document.getElementById(torchButtonId);
            if (button) button.style.display = visible ? 'inline-flex' : 'none';
        }

        function restoreContainer() {
            if (video && video.srcObject && video.srcObject.getTracks) {
                video.srcObject.getTracks().forEach(function (track) {
                    track.stop();
                });
            }
            video = null;
            activeTrack = null;
            if (container) container.innerHTML = initialMarkup;
            setTorchButton(false);
            torchEnabled = false;
        }

        function cameraErrorMessage(error) {
            if (!global.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                return 'Live camera access requires HTTPS. Use photo upload or manual entry instead.';
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                return 'This browser does not support camera access. Use photo upload or manual entry instead.';
            }
            if (error && (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError')) {
                return 'Camera access was denied. Allow camera access in browser settings, then tap Retry Camera.';
            }
            if (error && error.name === 'NotFoundError') {
                return 'No camera was found on this device. Use photo upload or manual entry instead.';
            }
            if (error && error.name === 'NotReadableError') {
                return 'The camera is busy in another app. Close other camera apps and try again.';
            }
            return 'Could not start the camera. Check browser permissions and try again, or use photo upload or manual entry.';
        }

        function prepareVideo() {
            if (!container) throw new Error('Scanner preview is unavailable.');
            container.innerHTML = '';
            video = document.createElement('video');
            video.autoplay = true;
            video.muted = true;
            video.playsInline = true;
            video.setAttribute('playsinline', '');
            video.setAttribute('webkit-playsinline', '');
            video.setAttribute('aria-label', 'Live QR code camera preview');
            video.style.display = 'block';
            video.style.width = '100%';
            video.style.height = '320px';
            video.style.objectFit = 'cover';
            container.appendChild(video);
        }

        function configureTrack() {
            if (!video || !video.srcObject || !video.srcObject.getVideoTracks) return;
            var tracks = video.srcObject.getVideoTracks();
            if (!tracks.length) return;
            activeTrack = tracks[0];

            if (typeof activeTrack.getCapabilities !== 'function') return;
            var capabilities = activeTrack.getCapabilities();
            setTorchButton(!!capabilities.torch);

            var advanced = {};
            if (capabilities.focusMode && capabilities.focusMode.indexOf('continuous') !== -1) {
                advanced.focusMode = 'continuous';
            }
            if (capabilities.exposureMode && capabilities.exposureMode.indexOf('continuous') !== -1) {
                advanced.exposureMode = 'continuous';
            }
            if (Object.keys(advanced).length && activeTrack.applyConstraints) {
                activeTrack.applyConstraints({ advanced: [advanced] }).catch(function () {});
            }
        }

        function submitCode(rawCode, fromCamera) {
            var code = extractTicketCode(rawCode);
            if (!code || isVerifying) return Promise.resolve();
            if (fromCamera && code === lastCameraCode) return Promise.resolve();

            if (fromCamera) lastCameraCode = code;
            isVerifying = true;
            onStatus('Verifying ' + code + '...', 'info');

            return Promise.resolve().then(function () {
                return onVerify(code, !!fromCamera);
            }).finally(function () {
                isVerifying = false;
            });
        }

        function handleDecoded(result) {
            if (!result) return;
            submitCode(result.getText(), true).catch(function (error) {
                onError(error.message || 'Ticket verification failed.');
            });
        }

        function start() {
            if (isStarting || controls) return Promise.resolve();
            if (!global.ZXingBrowser || !global.ZXingBrowser.BrowserQRCodeReader) {
                onError('QR scanner failed to load. Refresh the page or use manual entry.');
                return Promise.resolve();
            }
            if (!global.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                onError(cameraErrorMessage());
                return Promise.resolve();
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                onError(cameraErrorMessage());
                return Promise.resolve();
            }

            var currentRun = ++runId;
            isStarting = true;
            onStatus('Starting camera...', 'info');

            try {
                prepareVideo();
                var reader = new global.ZXingBrowser.BrowserQRCodeReader(undefined, {
                    delayBetweenScanAttempts: 250,
                    delayBetweenScanSuccess: 250
                });
            } catch (error) {
                isStarting = false;
                restoreContainer();
                onError(error.message || 'Could not initialize the QR scanner.');
                return Promise.resolve();
            }

            var constraints = {
                audio: false,
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                }
            };

            return reader.decodeFromConstraints(constraints, video, function (result) {
                handleDecoded(result);
            }).then(function (cameraControls) {
                if (currentRun !== runId) {
                    cameraControls.stop();
                    return;
                }
                controls = cameraControls;
                isStarting = false;
                try {
                    configureTrack();
                } catch (error) {
                    activeTrack = null;
                    setTorchButton(false);
                }
                onStatus('Ready — point camera at QR code', 'info');
            }).catch(function (error) {
                if (currentRun !== runId) return;
                isStarting = false;
                controls = null;
                restoreContainer();
                onError(cameraErrorMessage(error));
            });
        }

        function stop() {
            runId++;
            isStarting = false;
            if (activeTrack && torchEnabled && activeTrack.applyConstraints) {
                activeTrack.applyConstraints({ advanced: [{ torch: false }] }).catch(function () {});
            }
            if (controls) {
                controls.stop();
                controls = null;
            }
            restoreContainer();
        }

        function toggleTorch() {
            if (!activeTrack || !activeTrack.applyConstraints) return;
            var nextState = !torchEnabled;
            activeTrack.applyConstraints({ advanced: [{ torch: nextState }] }).then(function () {
                torchEnabled = nextState;
                var button = torchButtonId ? document.getElementById(torchButtonId) : null;
                if (button) {
                    button.textContent = torchEnabled ? '🔦 Torch ON' : '⚡ Torch';
                    button.style.background = torchEnabled ? '#f59e0b' : '';
                    button.style.color = torchEnabled ? '#000000' : '';
                }
            }).catch(function () {
                onStatus('Torch is not available on this camera.', 'error');
            });
        }

        function scanFile(file) {
            if (!file) return Promise.resolve();
            if (!global.ZXingBrowser || !global.ZXingBrowser.BrowserQRCodeReader) {
                return Promise.reject(new Error('QR scanner failed to load.'));
            }

            onStatus('Decoding QR from photo...', 'info');
            var objectUrl = URL.createObjectURL(file);
            var image = new Image();
            var imageReader = new global.ZXingBrowser.BrowserQRCodeReader();

            return new Promise(function (resolve, reject) {
                image.onload = function () {
                    imageReader.decodeFromImageElement(image)
                        .then(function (result) {
                            resolve(result.getText());
                        })
                        .catch(reject)
                        .finally(function () {
                            URL.revokeObjectURL(objectUrl);
                        });
                };
                image.onerror = function () {
                    URL.revokeObjectURL(objectUrl);
                    reject(new Error('The selected image could not be opened.'));
                };
                image.src = objectUrl;
            }).then(function (decoded) {
                return submitCode(decoded, false);
            });
        }

        return {
            start: start,
            stop: stop,
            resumeNow: function () {
                lastCameraCode = '';
                onStatus('Ready — point camera at QR code', 'info');
            },
            toggleTorch: toggleTorch,
            scanFile: scanFile,
            submitCode: submitCode
        };
    }

    document.addEventListener('touchstart', getAudioContext, { once: true, passive: true });
    document.addEventListener('click', getAudioContext, { once: true });

    global.EventlyyScanner = {
        extractTicketCode: extractTicketCode,
        playSound: playSound,
        vibrate: vibrate,
        unlockAudio: getAudioContext,
        postVerifyJson: postVerifyJson,
        createController: createController
    };
})(window);
