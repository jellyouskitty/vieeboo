
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // COVER PREVIEW
    // =====================================

    const coverInput = document.getElementById('cover_image');
    const coverPreview = document.getElementById('editCoverPreview');
    const coverPlaceholder = document.getElementById('editCoverPlaceholder');

    if (coverInput && coverPreview && coverPlaceholder) {

        coverInput.addEventListener('change', function () {

            const file = this.files[0];

            if (!file) {
                return;
            }

            const allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (!allowedTypes.includes(file.type)) {
                alert('Please select a JPG, PNG, or WEBP image.');
                this.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Cover image must not exceed 2 MB.');
                this.value = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {
                coverPreview.src = event.target.result;
                coverPreview.style.display = 'block';
                coverPlaceholder.style.display = 'none';
            };

            reader.readAsDataURL(file);

        });
    }


    // =====================================
    // RATING WITH HALF STARS
    // =====================================

    const ratingPicker = document.getElementById('editRatingPicker');
    const ratingSelect = document.getElementById('rating');
    const starsContainer = document.querySelector('.edit-rating-stars');
    const ratingValue = document.getElementById('editRatingValue');

    if (ratingPicker && ratingSelect && starsContainer && ratingValue) {

        let currentRating = parseFloat(
            ratingSelect.value ||
            ratingPicker.dataset.rating ||
            '0'
        ) || 0;

        const iconBase = '/book-tracker/assets/icons/';

        function renderRating() {

            starsContainer.innerHTML = '';

            for (let i = 1; i <= 5; i++) {

                const star = document.createElement('button');

                star.type = 'button';
                star.className = 'edit-rating-star';
                star.setAttribute('aria-label', i + ' stars');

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

                star.addEventListener('click', function (event) {

                    const bounds = star.getBoundingClientRect();

                    const isHalf =
                        (event.clientX - bounds.left) < bounds.width / 2;

                    currentRating = isHalf ? i - 0.5 : i;

                    ratingSelect.value = currentRating.toFixed(1);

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

        renderRating();
    }


    // =====================================
    // BACK BUTTON
    // =====================================

    document.querySelectorAll('[data-back-button]').forEach(function (button) {

        button.addEventListener('click', function (event) {
            event.preventDefault();

            if (document.referrer) {

                try {
                    const previousUrl = new URL(document.referrer);

                    if (previousUrl.origin === window.location.origin) {
                        window.history.back();
                        return;
                    }

                } catch (error) {
                    // Fallback below
                }
            }

            window.location.href = '/book-tracker/pages/library.php';
        });

    });

});
