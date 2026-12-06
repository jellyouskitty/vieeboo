
const sortActivity = document.getElementById('sortActivity');

if (sortActivity) {
    sortActivity.addEventListener('change', function () {
        const params = new URLSearchParams(window.location.search);

        params.set('sort', this.value);

        window.location.search = params.toString();
    });
}