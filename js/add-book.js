
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // COVER IMAGE PREVIEW
    // =====================================

    const coverInput = document.getElementById('cover_image');
    const coverPreview = document.getElementById('coverPreview');
    const previewImage = document.getElementById('previewImage');
    const coverPlaceholder = document.getElementById('coverPlaceholder');

    if (coverInput) {
        coverInput.addEventListener('change', function () {
            const file = this.files[0];

            if (!file) {
                coverPreview.style.display = 'none';
                coverPlaceholder.style.display = 'flex';
                previewImage.src = '';
                return;
            }

            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (
                !allowedTypes.includes(file.type) ||
                file.size > 2 * 1024 * 1024
            ) {
                alert(
                    !allowedTypes.includes(file.type)
                        ? 'Please select a JPG, PNG, or WEBP image.'
                        : 'Cover image must not exceed 2 MB.'
                );

                this.value = '';
                coverPreview.style.display = 'none';
                coverPlaceholder.style.display = 'flex';
                previewImage.src = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {
                previewImage.src = event.target.result;
                coverPlaceholder.style.display = 'none';
                coverPreview.style.display = 'block';
            };

            reader.readAsDataURL(file);
        });
    }


    // =====================================
    // FIVE-STAR RATING WITH HALF STARS
    // =====================================

    const ratingPicker = document.getElementById('ratingPicker');
    const ratingSelect = document.getElementById('rating');
    const starsContainer = document.querySelector('.rating-stars');
    const ratingValue = document.getElementById('ratingValue');

    if (ratingPicker && ratingSelect && starsContainer) {

        let currentRating = parseFloat(
            ratingSelect.value ||
            ratingPicker.dataset.rating ||
            '0'
        ) || 0;

        const iconBase = '/book-tracker/assets/icons/';

        function renderRating() {

            starsContainer.innerHTML = '';

            // Maksimal 5 bintang
            for (let i = 1; i <= 5; i++) {

                const star = document.createElement('button');

                star.type = 'button';
                star.className = 'rating-star';
                star.setAttribute(
                    'aria-label',
                    i + ' stars'
                );

                const img = document.createElement('img');

                const fraction = currentRating - (i - 1);

                if (fraction >= 1) {
                    img.src = iconBase + 'star-full.svg';
                } else if (fraction >= 0.5) {
                    img.src = iconBase + 'star-half.svg';
                } else {
                    img.src = iconBase + 'star.svg';
                }

                img.alt = '';

                star.appendChild(img);

                // Klik kiri = setengah bintang
                // Klik kanan = bintang penuh
                star.addEventListener('click', function (event) {

                    const bounds = star.getBoundingClientRect();

                    const isHalf =
                        (event.clientX - bounds.left) <
                        bounds.width / 2;

                    currentRating = isHalf
                        ? i - 0.5
                        : i;

                    ratingSelect.value =
                        currentRating.toFixed(1);

                    ratingValue.textContent =
                        currentRating.toFixed(1) + ' / 5';

                    renderRating();
                });

                starsContainer.appendChild(star);
            }

            ratingValue.textContent = currentRating > 0
                ? currentRating.toFixed(1) + ' / 5'
                : '0 / 5';
        }

        if (currentRating > 0) {
            ratingSelect.value = currentRating.toFixed(1);
        }

        renderRating();
    }


    // =====================================
    // BACK BUTTON
    // =====================================

    document.querySelectorAll('[data-back-button]').forEach(function (button) {

        button.addEventListener('click', function (event) {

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
                    // Gunakan halaman Home sebagai fallback
                }
            }

            window.location.href =
                '/book-tracker/pages/home.php';

        });

    });

});