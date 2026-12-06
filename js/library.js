
document.addEventListener('DOMContentLoaded', function () {

    const sortSelect = document.getElementById('sortBooks');

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {

            const params = new URLSearchParams(window.location.search);

            params.set('sort', this.value);

            window.location.search = params.toString();

        });
    }

});