document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const passwordInput = document.getElementById(button.getAttribute('aria-controls'));

        if (!(passwordInput instanceof HTMLInputElement)) {
            return;
        }

        const isVisible = passwordInput.type === 'text';
        const shouldShowPassword = !isVisible;

        passwordInput.type = shouldShowPassword ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(shouldShowPassword));
        button.setAttribute('aria-label', shouldShowPassword ? 'Sembunyikan password' : 'Tampilkan password');
        button.dataset.visible = String(shouldShowPassword);
    });
});
