
document.addEventListener('click', function (event) {

    const confirmElement = event.target.closest('[data-confirm]');

    if (!confirmElement) return;

    const message = confirmElement.dataset.confirm;

    if (!confirm(message)) {
        event.preventDefault();
    }

});
