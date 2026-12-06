document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // BOOK COVER FALLBACK
    // ==========================================

    const bookCovers = document.querySelectorAll(
        '.favorite-cover img, .activity-cover img'
    );

    bookCovers.forEach(function (cover) {

        cover.addEventListener('error', function () {

            const placeholder = document.createElement('div');
            placeholder.classList.add('cover-placeholder');

            const title = document.createElement('span');
            title.textContent = cover.alt || 'Book cover';

            placeholder.appendChild(title);
            cover.replaceWith(placeholder);

        });

    });


    // ==========================================
    // FAVORITE MODAL
    // ==========================================

    const favoriteModal = document.getElementById('favoriteModal');
    const favoriteSlotInput = document.getElementById('favoriteSlotInput');
    const favoriteBookSelect = document.getElementById('favoriteBookSelect');

    const favoriteCloseButton = document.getElementById('closeFavoriteModal');

    const favoriteTitle = document.getElementById('favoriteModalTitle');
    const favoriteDescription = document.getElementById('favoriteModalDescription');
    const favoriteSaveButton = document.getElementById('favoriteModalSave');


    function openFavoriteModal(button) {

        if (!favoriteModal || !favoriteSlotInput) return;

        const slotNumber = button.dataset.favoriteSlot;
        const currentBook = button.dataset.favoriteBook || '';

        favoriteSlotInput.value = slotNumber;

        // Reset selection so the user can choose again.
        if (favoriteBookSelect) {
            favoriteBookSelect.value = '';
        }

        if (currentBook !== '') {

            if (favoriteTitle) {
                favoriteTitle.textContent = 'Change Favorite Book';
            }

            if (favoriteDescription) {
                favoriteDescription.textContent =
                    'Choose another book to replace your current favorite.';
            }

            if (favoriteSaveButton) {
                favoriteSaveButton.textContent = 'Update Home';
            }

        } else {

            if (favoriteTitle) {
                favoriteTitle.textContent = 'Add a Favorite Book';
            }

            if (favoriteDescription) {
                favoriteDescription.textContent =
                    'Choose a book from your favorite collection to display on your Home page.';
            }

            if (favoriteSaveButton) {
                favoriteSaveButton.textContent = 'Add to Home';
            }

        }

        favoriteModal.classList.add('is-open');
        favoriteModal.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';
    }


    function closeFavoriteModal() {

        if (!favoriteModal) return;

        favoriteModal.classList.remove('is-open');
        favoriteModal.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';

    }


    document.querySelectorAll('[data-favorite-slot]').forEach(function (button) {

        button.addEventListener('click', function () {
            openFavoriteModal(button);
        });

    });


    if (favoriteCloseButton) {
        favoriteCloseButton.addEventListener('click', closeFavoriteModal);
    }


    if (favoriteModal) {

        favoriteModal.addEventListener('click', function (event) {

            if (event.target === favoriteModal) {
                closeFavoriteModal();
            }

        });

    }


    // ==========================================
    // RECENT ACTIVITY MODAL
    // ==========================================

    const activityModal = document.getElementById('activityModal');

    const activityCloseButton = document.getElementById('closeActivityModal');

    const activityModalImage = document.getElementById('activityModalImage');
    const activityModalPlaceholder = document.getElementById('activityModalPlaceholder');

    const activityModalTitle = document.getElementById('activityModalTitle');
    const activityModalAuthor = document.getElementById('activityModalAuthor');
    const activityModalStatus = document.getElementById('activityModalStatus');
    const activityModalRating = document.getElementById('activityModalRating');
    const activityModalNotes = document.getElementById('activityModalNotes');

    const activityModalEdit = document.getElementById('activityModalEdit');


    function openActivityModal(button) {

        if (!activityModal) return;

        const title = button.dataset.activityTitle || 'Untitled Book';
        const author = button.dataset.activityAuthor || 'Unknown author';
        const cover = button.dataset.activityCover || '';
        const rating = button.dataset.activityRating || '';
        const notes = button.dataset.activityNotes || '';
        const status = button.dataset.activityStatus || '';
        const editUrl = button.dataset.activityEdit || '';

        // Book title
        activityModalTitle.textContent = title;

        // Author
        activityModalAuthor.textContent = author;

        // Reading status
        activityModalStatus.textContent = status;

        // Rating
        if (rating !== '') {
            activityModalRating.textContent = '★ ' + rating + '/5';
        } else {
            activityModalRating.textContent = 'Not rated yet';
        }

        // Reading review
        if (notes.trim() !== '') {
            activityModalNotes.textContent = notes;
        } else {
            activityModalNotes.textContent = 'No reading review yet.';
        }

        // Book cover
        if (cover !== '') {

            activityModalImage.src = cover;
            activityModalImage.alt = title;
            activityModalImage.style.display = 'block';

            activityModalPlaceholder.style.display = 'none';

        } else {

            activityModalImage.removeAttribute('src');
            activityModalImage.style.display = 'none';

            activityModalPlaceholder.style.display = 'flex';
            activityModalPlaceholder.textContent = title;

        }

        // Edit button destination
        if (activityModalEdit) {
            activityModalEdit.dataset.editUrl = editUrl;
        }

        // Show modal
        activityModal.classList.add('is-open');
        activityModal.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';

    }


    function closeActivityModal() {

        if (!activityModal) return;

        activityModal.classList.remove('is-open');
        activityModal.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';

    }


    // Open modal when clicking a recent activity card
    document.querySelectorAll('.activity-card').forEach(function (card) {

        card.addEventListener('click', function () {
            openActivityModal(card);
        });

    });


    // Close button
    if (activityCloseButton) {
        activityCloseButton.addEventListener('click', closeActivityModal);
    }


    // Close when clicking outside
    if (activityModal) {

        activityModal.addEventListener('click', function (event) {

            if (event.target === activityModal) {
                closeActivityModal();
            }

        });

    }


    // Edit Book button
    if (activityModalEdit) {

        activityModalEdit.addEventListener('click', function () {

            const editUrl = activityModalEdit.dataset.editUrl;

            if (editUrl) {
                window.location.href = editUrl;
            }

        });

    }


    // ==========================================
    // CLOSE MODALS WITH ESCAPE
    // ==========================================

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {

            if (
                favoriteModal &&
                favoriteModal.classList.contains('is-open')
            ) {
                closeFavoriteModal();
            }

            if (
                activityModal &&
                activityModal.classList.contains('is-open')
            ) {
                closeActivityModal();
            }

        }

    });

});