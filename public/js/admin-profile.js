(function () {
    'use strict';

    function initAdminProfile() {
        var toggleButtons = document.querySelectorAll('[data-ap-password-toggle]');
        toggleButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var targetId = button.getAttribute('data-ap-password-toggle');
                if (!targetId) {
                    return;
                }

                var input = document.getElementById(targetId);
                if (!input) {
                    return;
                }

                var isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';

                button.classList.toggle('is-visible', isPassword);
                button.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                button.setAttribute(
                    'aria-label',
                    isPassword ? 'Sembunyikan password' : 'Tampilkan password'
                );
            });
        });

        var closeButtons = document.querySelectorAll('[data-ap-alert-close]');
        closeButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var alertEl = button.closest('[data-ap-alert]');
                if (alertEl) {
                    alertEl.remove();
                }
            });
        });

        var avatarInput = document.querySelector('[data-ap-avatar-input]');
        var avatarPreview = document.querySelector('[data-ap-avatar-preview]');
        var avatarInitials = document.querySelector('[data-ap-avatar-initials]');
        var avatarFilename = document.querySelector('[data-ap-avatar-filename]');
        var removeAvatarInput = document.querySelector('[data-ap-remove-avatar-input]');
        var removeAvatarBtn = document.querySelector('[data-ap-remove-avatar-btn]');
        var defaultHintText = 'Format JPG, JPEG, PNG, atau WEBP (maks. 2 MB).';
        var originalAvatarSrc = avatarPreview ? avatarPreview.getAttribute('src') : '';
        var activeObjectUrl = null;

        if (avatarInput) {
            avatarInput.addEventListener('change', function () {
                var file = avatarInput.files && avatarInput.files[0];
                if (!file) {
                    return;
                }

                if (removeAvatarInput) {
                    removeAvatarInput.value = '0';
                }

                if (removeAvatarBtn) {
                    removeAvatarBtn.textContent = 'Hapus Foto Profil';
                }

                if (avatarFilename) {
                    avatarFilename.textContent = 'File dipilih: ' + file.name;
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

        if (removeAvatarBtn && removeAvatarInput) {
            removeAvatarBtn.addEventListener('click', function () {
                var isMarkedForRemoval = removeAvatarInput.value === '1';

                if (!isMarkedForRemoval) {
                    removeAvatarInput.value = '1';
                    if (avatarInput) {
                        avatarInput.value = '';
                    }
                    if (avatarPreview) {
                        avatarPreview.hidden = true;
                    }
                    if (avatarInitials) {
                        avatarInitials.hidden = false;
                    }
                    if (avatarFilename) {
                        avatarFilename.textContent = 'Foto profil akan dihapus setelah Anda klik Simpan Perubahan Profil.';
                    }
                    removeAvatarBtn.textContent = 'Urungkan Hapus Foto';
                } else {
                    removeAvatarInput.value = '0';
                    if (avatarPreview && originalAvatarSrc) {
                        avatarPreview.src = originalAvatarSrc;
                        avatarPreview.hidden = false;
                    }
                    if (avatarInitials && originalAvatarSrc) {
                        avatarInitials.hidden = true;
                    }
                    if (avatarFilename) {
                        avatarFilename.textContent = defaultHintText;
                    }
                    removeAvatarBtn.textContent = 'Hapus Foto Profil';
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminProfile);
    } else {
        initAdminProfile();
    }
})();
