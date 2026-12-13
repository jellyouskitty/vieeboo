// Show atau Hide Password
document.addEventListener('click', function (event) {
    const button = event.target.closest('.password-toggle');

    if (!button) {
        return;
    }

    const targetId = button.dataset.target;
    const passwordInput = document.getElementById(targetId);

    if (!passwordInput) {
        return;
    }

    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        button.textContent = 'Hide';
    } else {
        passwordInput.type = 'password';
        button.textContent = 'Show';
    }
});