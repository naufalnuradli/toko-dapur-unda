document.addEventListener('DOMContentLoaded', () => {
    try {
        const wrapper = document.querySelector('[data-du-admin-notif-wrapper]');
        if (!wrapper) {
            return;
        }

        const toggleBtn = wrapper.querySelector('[data-du-admin-notif-toggle]');
        const dropdown = wrapper.querySelector('[data-du-admin-notif-dropdown]');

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

        const markAllForm = wrapper.querySelector('[data-du-admin-notif-mark-all-form]');
        const markAllBtn = wrapper.querySelector('[data-du-admin-notif-mark-all-btn]');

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
                        throw new Error('Gagal menandai notifikasi admin');
                    }

                    const data = await response.json();
                    if (data && data.success) {
                        const badge = wrapper.querySelector('[data-du-admin-notif-badge]');
                        if (badge) {
                            badge.hidden = true;
                            badge.remove();
                        }

                        dropdown.querySelectorAll('.du-admin-notif-is-unread').forEach((item) => {
                            item.classList.remove('du-admin-notif-is-unread');
                        });

                        markAllForm.hidden = true;
                        toggleBtn.setAttribute('aria-label', 'Notifikasi Admin');
                    }
                } catch {
                    markAllBtn.disabled = false;
                }
            });
        }
    } catch {
        // Null-safe guard: pastikan script admin lain tidak pernah terganggu
    }
});
