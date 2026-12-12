(function () {
    'use strict';

    function initCustomerProfile() {
        var toggleButtons = document.querySelectorAll('[data-du-password-toggle]');
        toggleButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var targetId = button.getAttribute('data-du-password-toggle');
                if (!targetId) {
                    return;
                }

                var input = document.getElementById(targetId);
                if (!input) {
                    return;
                }

                var isCurrentlyPassword = input.type === 'password';
                input.type = isCurrentlyPassword ? 'text' : 'password';

                button.classList.toggle('is-visible', isCurrentlyPassword);
                button.setAttribute('aria-pressed', isCurrentlyPassword ? 'true' : 'false');
                button.setAttribute(
                    'aria-label',
                    isCurrentlyPassword ? 'Sembunyikan password' : 'Tampilkan password'
                );
            });
        });

        var closeButtons = document.querySelectorAll('[data-du-alert-close]');
        closeButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var alertEl = button.closest('[data-du-alert]');
                if (alertEl) {
                    alertEl.remove();
                }
            });
        });

        var avatarInput = document.querySelector('[data-du-avatar-input]');
        if (avatarInput) {
            var avatarPreview = document.querySelector('[data-du-avatar-preview]');
            var avatarInitials = document.querySelector('[data-du-avatar-initials]');
            var avatarFilename = document.querySelector('[data-du-avatar-filename]');
            var activeObjectUrl = null;

            avatarInput.addEventListener('change', function () {
                var file = avatarInput.files && avatarInput.files[0];
                if (!file) {
                    return;
                }

                if (avatarFilename) {
                    avatarFilename.textContent = file.name;
                }

                if (!file.type || !file.type.startsWith('image/')) {
                    return;
                }

                if (activeObjectUrl) {
                    URL.revokeObjectURL(activeObjectUrl);
                }

                activeObjectUrl = URL.createObjectURL(file);

                if (avatarPreview) {
                    avatarPreview.src = activeObjectUrl;
                    avatarPreview.hidden = false;
                }

                if (avatarInitials) {
                    avatarInitials.hidden = true;
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCustomerProfile);
    } else {
        initCustomerProfile();
    }
})();
