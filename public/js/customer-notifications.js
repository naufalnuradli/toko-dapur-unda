document.addEventListener('DOMContentLoaded', () => {
    try {
        const wrapper = document.querySelector('[data-du-notif-wrapper]');
        if (!wrapper) {
            return;
        }

        const toggleBtn = wrapper.querySelector('[data-du-notif-toggle]');
        const dropdown = wrapper.querySelector('[data-du-notif-dropdown]');

        if (!toggleBtn || !dropdown) {
            return;
        }

        const closeDropdown = () => {
            dropdown.hidden = true;
            toggleBtn.setAttribute('aria-expanded', 'false');
        };

        const openDropdown = () => {
            dropdown.hidden = false;
            toggleBtn.setAttribute('aria-expanded', 'true');
        };

        toggleBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            if (dropdown.hidden) {
                openDropdown();
            } else {
                closeDropdown();
            }
        });

        document.addEventListener('click', (event) => {
            if (!dropdown.hidden && !wrapper.contains(event.target)) {
                closeDropdown();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !dropdown.hidden) {
                closeDropdown();
                toggleBtn.focus();
            }
        });

        // AJAX "Tandai semua sudah dibaca" di dropdown tanpa reload halaman
        const markAllForm = wrapper.querySelector('[data-du-notif-mark-all-form]');
        const markAllBtn = wrapper.querySelector('[data-du-notif-mark-all-btn]');

        if (markAllForm && markAllBtn) {
            markAllForm.addEventListener('submit', async (event) => {
                event.preventDefault();

                const csrfToken =
                    markAllForm.querySelector('input[name="_token"]')?.value ||
                    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                    '';

                markAllBtn.disabled = true;

                try {
                    const response = await fetch(markAllForm.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error('Gagal menandai notifikasi');
                    }

                    const data = await response.json();
                    if (data && data.success) {
                        const desktopBadge = wrapper.querySelector('[data-du-notif-badge]');
                        if (desktopBadge) {
                            desktopBadge.hidden = true;
                            desktopBadge.remove();
                        }

                        const mobileBadge = document.querySelector('[data-du-notif-mobile-badge]');
                        if (mobileBadge) {
                            mobileBadge.hidden = true;
                            mobileBadge.remove();
                        }

                        dropdown.querySelectorAll('.du-notif-is-unread').forEach((item) => {
                            item.classList.remove('du-notif-is-unread');
                        });

                        markAllForm.hidden = true;
                        toggleBtn.setAttribute('aria-label', 'Notifikasi');
                    }
                } catch {
                    markAllBtn.disabled = false;
                }
            });
        }
    } catch {
        // Null-safe guard: pastikan script header/katalog lain tidak pernah terganggu
    }
});
