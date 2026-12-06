import QrScanner from 'qr-scanner';

/**
 * Komponen Alpine untuk halaman Stasiun Scan.
 *
 * Tiga jalur masuk, semuanya berujung ke $wire.submitCode(kode, metode):
 *  - kamera        : qr-scanner membaca frame video
 *  - scanner fisik : bekerja seperti keyboard, mengetik kode lalu Enter dengan sangat cepat
 *  - ketik manual  : petugas mengetik sendiri
 *
 * Scanner fisik dibedakan dari ketikan manual lewat kecepatan: rata-rata jeda antar
 * karakter di bawah ~40 ms mustahil dicapai manusia.
 */
export default () => ({
    cameraOn: false,
    cameraError: '',
    manual: '',
    scanner: null,
    lastDecoded: '',
    lastDecodedAt: 0,
    keyTimes: [],
    audio: null,

    init() {
        window.addEventListener('scan-feedback', (e) => this.onFeedback(e.detail?.type ?? e.detail?.[0]?.type));
        this.$nextTick(() => this.focusInput());
    },

    destroy() {
        this.stopCamera();
    },

    focusInput() {
        this.$refs.codeInput?.focus();
    },

    // --- Input keyboard (scanner fisik & manual) ---------------------------------

    onKeydown(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            this.submitTyped();

            return;
        }

        if (event.key.length === 1) {
            this.keyTimes.push(performance.now());
        }
    },

    submitTyped() {
        const code = this.manual.trim();

        if (!code) {
            return;
        }

        const gaps = this.keyTimes.slice(1).map((t, i) => t - this.keyTimes[i]);
        const avg = gaps.length ? gaps.reduce((a, b) => a + b, 0) / gaps.length : Infinity;
        const method = code.length >= 6 && avg < 40 ? 'scanner' : 'manual';

        this.keyTimes = [];
        this.manual = '';
        this.send(code, method);
    },

    // --- Kamera ------------------------------------------------------------------

    async toggleCamera() {
        if (this.cameraOn) {
            this.stopCamera();

            return;
        }

        this.cameraError = '';

        if (!(await QrScanner.hasCamera())) {
            this.cameraError = 'Kamera tidak ditemukan di perangkat ini.';

            return;
        }

        try {
            this.scanner = new QrScanner(this.$refs.video, (result) => this.onDecoded(result.data), {
                preferredCamera: 'environment',
                highlightScanRegion: true,
                highlightCodeOutline: true,
                maxScansPerSecond: 5,
                returnDetailedScanResult: true,
            });

            await this.scanner.start();
            this.cameraOn = true;
        } catch (error) {
            this.scanner?.destroy();
            this.scanner = null;
            this.cameraError = String(error).includes('NotAllowed')
                ? 'Izin kamera ditolak. Izinkan kamera di pengaturan browser.'
                : 'Kamera tidak bisa dibuka. Pastikan halaman dibuka lewat HTTPS atau localhost.';
        }
    },

    stopCamera() {
        this.scanner?.stop();
        this.scanner?.destroy();
        this.scanner = null;
        this.cameraOn = false;
    },

    onDecoded(code) {
        const now = Date.now();

        // Label yang tetap di depan kamera terbaca berkali-kali; abaikan pengulangan cepat.
        if (code === this.lastDecoded && now - this.lastDecodedAt < 3000) {
            return;
        }

        this.lastDecoded = code;
        this.lastDecodedAt = now;
        this.send(code, 'camera');
    },

    // --- Kirim ke server & umpan balik -------------------------------------------

    send(code, method) {
        this.$wire.submitCode(code, method);
    },

    onFeedback(type) {
        this.beep(type);
        navigator.vibrate?.(type === 'success' ? 60 : [120, 60, 120]);
        this.focusInput();
    },

    beep(type) {
        try {
            this.audio ??= new (window.AudioContext || window.webkitAudioContext)();

            const tones = { success: [880, 0.12], warning: [660, 0.25], duplicate: [520, 0.2], error: [220, 0.4] };
            const [freq, dur] = tones[type] ?? tones.error;
            const osc = this.audio.createOscillator();
            const gain = this.audio.createGain();

            osc.frequency.value = freq;
            gain.gain.value = 0.15;
            osc.connect(gain).connect(this.audio.destination);
            osc.start();
            osc.stop(this.audio.currentTime + dur);
        } catch {
            // Bunyi hanyalah pelengkap; abaikan bila browser menolak.
        }
    },
});
