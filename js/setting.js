const profileBackButton = document.querySelector('[data-back-button]');

if (profileBackButton) {
    profileBackButton.addEventListener('click', function (event) {
        event.preventDefault();

        const previousPage = document.referrer;

        if (previousPage) {
            try {
                const previousUrl = new URL(previousPage);

                if (previousUrl.origin === window.location.origin) {
                    window.history.back();
                    return;
                }
            } catch (error) {
                // Use fallback if previous URL is invalid
            }
        }

        window.location.href = '/book-tracker/pages/home.php';
    });
}