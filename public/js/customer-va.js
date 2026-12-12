(() => {
    const root = document.querySelector('[data-va-root]');
    if (!root) {
        return;
    }

    const statusUrl = root.dataset.statusUrl;
    const ordersUrl = root.dataset.ordersUrl || '/pesanan';
    const expiresAtRaw = root.dataset.expiresAt || '';
    const isInitiallyExpired = root.dataset.initialExpired === 'true';

    const statusBanner = root.querySelector('[data-va-status]');
    const checkButton = root.querySelector('[data-va-check-btn]');
    const countdownElement = root.querySelector('[data-va-countdown]');
    const copyButton = root.querySelector('[data-va-copy-btn]');
    const copyLabel = root.querySelector('[data-va-copy-label]');
    const guideTabs = Array.from(root.querySelectorAll('[data-va-guide-tab]'));
    const guidePanels = Array.from(root.querySelectorAll('[data-va-guide-panel]'));

    const POLL_INTERVAL_MS = 4000;
    let pollTimerId = null;
    let countdownTimerId = null;
    let copyResetTimerId = null;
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

    async function copyVaNumber() {
        if (!copyButton) {
            return;
        }

        const vaNumber = (copyButton.dataset.vaNumber || '').replace(/\s+/g, '');
        if (!vaNumber) {
            return;
        }

        try {
            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                await navigator.clipboard.writeText(vaNumber);
            } else {
                const textarea = document.createElement('textarea');
                textarea.value = vaNumber;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'absolute';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
            }

            copyButton.classList.add('is-copied');
            if (copyLabel) {
                copyLabel.textContent = 'Tersalin';
            }

            if (copyResetTimerId !== null) {
                window.clearTimeout(copyResetTimerId);
            }
            copyResetTimerId = window.setTimeout(() => {
                copyButton.classList.remove('is-copied');
                if (copyLabel) {
                    copyLabel.textContent = 'Salin Nomor VA';
                }
            }, 2000);
        } catch {
            // Ignore clipboard errors in restricted contexts.
        }
    }

    function activateGuideTab(targetKey) {
        guideTabs.forEach((tab) => {
            const isMatch = tab.dataset.vaGuideTab === targetKey;
            tab.classList.toggle('is-active', isMatch);
            tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });

        guidePanels.forEach((panel) => {
            const isMatch = panel.dataset.vaGuidePanel === targetKey;
            panel.hidden = !isMatch;
        });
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
                setBanner('is-paid', 'Pembayaran BRI Virtual Account berhasil dikonfirmasi! Mengalihkan ke halaman pesanan Anda…');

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
                    setBanner('is-pending', 'Pembayaran belum terdeteksi. Pastikan transfer BRI Virtual Account sudah berhasil lalu coba kembali.');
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

    if (copyButton) {
        copyButton.addEventListener('click', () => {
            void copyVaNumber();
        });
    }

    guideTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const targetKey = tab.dataset.vaGuideTab;
            if (targetKey) {
                activateGuideTab(targetKey);
            }
        });
    });

    if (checkButton) {
        checkButton.addEventListener('click', () => {
            void checkPaymentStatus(true);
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
