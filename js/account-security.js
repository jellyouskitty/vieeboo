
document.querySelectorAll('[data-toggle]').forEach(function (button) {

    button.addEventListener('click', function () {

        const inputId = this.dataset.toggle;
        const input = document.getElementById(inputId);

        if (!input) return;

        if (input.type === 'password') {
            input.type = 'text';
            this.textContent = 'Hide';
        } else {
            input.type = 'password';
            this.textContent = 'Show';
        }

    });

});