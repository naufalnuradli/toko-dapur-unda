(() => {
    const root = document.querySelector('[data-qris-root]');
    if (!root) {
        return;
    }

    const statusUrl = root.dataset.statusUrl;
    const ordersUrl = root.dataset.ordersUrl || '/pesanan';
    const expiresAtRaw = root.dataset.expiresAt || '';
    const isInitiallyExpired = root.dataset.initialExpired === 'true';

    const statusBanner = root.querySelector('[data-qris-status]');
    const checkButton = root.querySelector('[data-qris-check-btn]');
    const countdownElement = root.querySelector('[data-qris-countdown]');
    const downloadButton = root.querySelector('[data-qris-download-btn]');
    const downloadLabel = root.querySelector('[data-qris-download-label]');

    const POLL_INTERVAL_MS = 4000;
    let pollTimerId = null;
    let countdownTimerId = null;
    let isChecking = false;
    let isFinished = isInitiallyExpired;

    function setBanner(type, message) {
        if (!statusBanner) {
            return;
        }

        statusBanner.classList.remove('is-pending', 'is-paid', 'is-error');
        statusBanner.classList.add(type);
        statusBanner.textContent = message;
    }

    function stopTimers() {
        if (pollTimerId !== null) {
            window.clearInterval(pollTimerId);
            pollTimerId = null;
        }

        if (countdownTimerId !== null) {
            window.clearInterval(countdownTimerId);
            countdownTimerId = null;
        }
    }

    function updateCountdown() {
        if (!countdownElement || !expiresAtRaw) {
            return;
        }

        const expiresAtMs = Date.parse(expiresAtRaw);
        if (Number.isNaN(expiresAtMs)) {
            return;
        }

        const diffSeconds = Math.max(0, Math.floor((expiresAtMs - Date.now()) / 1000));
        const minutes = Math.floor(diffSeconds / 60);
        const seconds = diffSeconds % 60;
        countdownElement.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

        if (diffSeconds <= 0 && !isFinished) {
            isFinished = true;
            stopTimers();
            if (checkButton) {
                checkButton.disabled = true;
            }
            setBanner('is-error', 'Batas waktu pembayaran telah berakhir. Silakan buat pesanan baru jika ingin mengulang.');
        }
    }

    async function checkPaymentStatus(isManual = false) {
        if (!statusUrl || isChecking || isFinished) {
            return;
        }

        isChecking = true;
        if (checkButton && isManual) {
            checkButton.disabled = true;
            checkButton.textContent = 'Memeriksa Status…';
        }

        try {
            const response = await fetch(statusUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                if (isManual) {
                    setBanner('is-error', 'Gagal memeriksa status pembayaran. Coba beberapa saat lagi.');
                }
                return;
            }

            const result = await response.json();

            if (result.is_paid) {
                isFinished = true;
                stopTimers();
                if (checkButton) {
                    checkButton.disabled = true;
                    checkButton.textContent = 'Pembayaran Lunas';
                }
                setBanner('is-paid', 'Pembayaran QRIS berhasil dikonfirmasi! Mengalihkan ke halaman pesanan Anda…');

                const targetUrl = typeof result.redirect_url === 'string' && result.redirect_url !== ''
                    ? result.redirect_url
                    : ordersUrl;

                window.setTimeout(() => {
                    window.location.assign(targetUrl);
                }, 900);

                return;
            }

            if (result.is_expired) {
                isFinished = true;
                stopTimers();
                if (checkButton) {
                    checkButton.disabled = true;
                }
                setBanner('is-error', 'Pembayaran kedaluwarsa atau dibatalkan oleh sistem pembayaran.');

                return;
            }

            if (isManual) {
                if (result.check_failed) {
                    setBanner('is-pending', 'Sedang menunggu sinkronisasi dengan Midtrans. Kami akan mencoba lagi otomatis.');
                } else {
                    setBanner('is-pending', 'Pembayaran belum terdeteksi. Pastikan transfer QRIS sudah berhasil lalu coba kembali.');
                }
            }
        } catch {
            if (isManual) {
                setBanner('is-error', 'Koneksi terganggu saat memeriksa status pembayaran.');
            }
        } finally {
            isChecking = false;
            if (checkButton && !isFinished) {
                checkButton.disabled = false;
                checkButton.textContent = 'Cek Status Pembayaran';
            }
        }
    }

    if (checkButton) {
        checkButton.addEventListener('click', () => {
            void checkPaymentStatus(true);
        });
    }

    if (downloadButton) {
        let downloadResetTimerId = null;

        downloadButton.addEventListener('click', () => {
            if (!downloadLabel) {
                return;
            }

            downloadLabel.textContent = 'Mengunduh…';

            if (downloadResetTimerId !== null) {
                window.clearTimeout(downloadResetTimerId);
            }

            downloadResetTimerId = window.setTimeout(() => {
                downloadLabel.textContent = 'Unduh Kode QR';
                downloadResetTimerId = null;
            }, 1500);
        });
    }

    if (expiresAtRaw) {
        updateCountdown();
        if (!isFinished) {
            countdownTimerId = window.setInterval(updateCountdown, 1000);
        }
    }

    if (!isFinished) {
        pollTimerId = window.setInterval(() => {
            void checkPaymentStatus(false);
        }, POLL_INTERVAL_MS);
    }
})();
