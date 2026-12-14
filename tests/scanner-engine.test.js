const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const engineSource = fs.readFileSync(
    path.join(__dirname, '..', 'public', 'assets', 'js', 'scanner-engine.js'),
    'utf8'
);

function createScannerEnvironment(decodeResult) {
    const calls = [];
    const statuses = [];
    const errors = [];
    let containerMarkup = '<p>Camera prompt</p>';
    let callback;
    let streamStopped = false;
    let controlsStopped = false;
    const objectUrls = [];

    const track = {
        stop() {
            streamStopped = true;
        },
        getCapabilities() {
            return {};
        }
    };
    const container = {
        get innerHTML() {
            return containerMarkup;
        },
        set innerHTML(value) {
            containerMarkup = value;
        },
        appendChild() {}
    };

    class VideoElement {
        constructor() {
            this.style = {};
            this.attributes = {};
            this.srcObject = null;
        }

        setAttribute(name, value) {
            this.attributes[name] = value;
        }
    }

    class BrowserQRCodeReader {
        decodeFromImageElement() {
            return Promise.resolve({ getText: () => 'https://events.example/ticket/EV-789/qr' });
        }

        decodeFromConstraints(constraints, video, resultCallback) {
            callback = resultCallback;
            video.srcObject = {
                getTracks() {
                    return [track];
                },
                getVideoTracks() {
                    return [track];
                }
            };
            calls.push({ type: 'constraints', constraints });
            if (decodeResult instanceof Error) return Promise.reject(decodeResult);
            return Promise.resolve({
                stop() {
                    controlsStopped = true;
                }
            });
        }
    }

    const document = {
        addEventListener() {},
        getElementById(id) {
            return id === 'preview' ? container : null;
        },
        createElement(tag) {
            return tag === 'video' ? new VideoElement() : {};
        }
    };
    const context = {
        document,
        location: { hostname: 'events.example' },
        navigator: { mediaDevices: { getUserMedia() {} } },
        URL: {
            createObjectURL(file) {
                const url = 'blob:scanner-test';
                objectUrls.push({ file, url });
                return url;
            },
            revokeObjectURL(url) {
                objectUrls.push({ revoked: url });
            }
        },
        URLSearchParams,
        Promise,
        Date,
        JSON,
        Object,
        String,
        Error,
        console,
        isSecureContext: true,
        ZXingBrowser: { BrowserQRCodeReader },
        setTimeout,
        clearTimeout
    };
    context.Image = class ImageElement {
        set src(value) {
            this.source = value;
            setTimeout(() => this.onload(), 0);
        }
    };
    context.window = context;
    vm.runInNewContext(engineSource, context);

    const controller = context.EventlyyScanner.createController({
        containerId: 'preview',
        onStatus(message) {
            statuses.push(message);
        },
        onError(message) {
            errors.push(message);
        },
        onVerify(code, fromCamera) {
            calls.push({ type: 'verify', code, fromCamera });
            return Promise.resolve();
        }
    });

    return {
        calls,
        statuses,
        errors,
        controller,
        extractTicketCode: context.EventlyyScanner.extractTicketCode,
        getMarkup: () => containerMarkup,
        getReaderCallback: () => callback,
        objectUrls,
        wasStreamStopped: () => streamStopped,
        wereControlsStopped: () => controlsStopped
    };
}

test('extracts ticket codes from QR URLs and JSON payloads', () => {
    const env = createScannerEnvironment();
    assert.equal(env.extractTicketCode('https://events.example/ticket/EV-123/qr'), 'EV-123');
    assert.equal(env.extractTicketCode('{"ticket_code":"EV-456"}'), 'EV-456');
});

test('starts a rear camera, verifies unique scans, and stops its stream', async () => {
    const env = createScannerEnvironment();
    await env.controller.start();

    assert.equal(env.calls[0].constraints.video.facingMode.ideal, 'environment');
    const decode = env.getReaderCallback();
    decode({ getText: () => 'https://events.example/ticket/EV-123/qr' });
    await new Promise((resolve) => setTimeout(resolve, 0));
    decode({ getText: () => 'https://events.example/ticket/EV-123/qr' });
    decode({ getText: () => 'https://events.example/ticket/EV-456/qr' });
    await new Promise((resolve) => setTimeout(resolve, 0));
    env.controller.resumeNow();
    decode({ getText: () => 'https://events.example/ticket/EV-123/qr' });
    await new Promise((resolve) => setTimeout(resolve, 0));

    assert.deepEqual(
        env.calls.filter((call) => call.type === 'verify').map((call) => call.code),
        ['EV-123', 'EV-456', 'EV-123']
    );
    env.controller.stop();
    assert.equal(env.wasStreamStopped(), true);
    assert.equal(env.wereControlsStopped(), true);
    assert.equal(env.getMarkup(), '<p>Camera prompt</p>');
});

test('decodes an uploaded photo and submits its ticket code', async () => {
    const env = createScannerEnvironment();
    await env.controller.scanFile({ name: 'ticket.png' });

    const verification = env.calls.find((call) => call.type === 'verify');
    assert.deepEqual(verification, { type: 'verify', code: 'EV-789', fromCamera: false });
    assert.equal(env.objectUrls[1].revoked, 'blob:scanner-test');
});

test('reports permission failures and restores the camera prompt', async () => {
    const denied = new Error('Permission denied');
    denied.name = 'NotAllowedError';
    const env = createScannerEnvironment(denied);
    await env.controller.start();

    assert.match(env.errors[0], /Camera access was denied/);
    assert.equal(env.getMarkup(), '<p>Camera prompt</p>');
});
