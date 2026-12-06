
const profileInput = document.getElementById('profile_picture');
const profilePreview = document.getElementById('profilePreview');

const removePhotoButton = document.getElementById('removePhotoButton');
const removeProfilePicture = document.getElementById('removeProfilePicture');

const initial = profilePreview
    ? profilePreview.dataset.initial
    : '';

let currentPreview = profilePreview
    ? profilePreview.innerHTML
    : '';


// Preview selected profile picture
if (profileInput && profilePreview) {

    profileInput.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) return;

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Only JPG, PNG, and WEBP files are allowed.');
            this.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert('Profile picture must not exceed 2 MB.');
            this.value = '';
            return;
        }

        // Cancel pending removal when selecting a new photo
        if (removeProfilePicture) {
            removeProfilePicture.value = '0';
        }

        if (removePhotoButton) {
            removePhotoButton.textContent = 'Remove Photo';
        }

        const imageUrl = URL.createObjectURL(file);

        profilePreview.innerHTML = '';

        const image = document.createElement('img');

        image.src = imageUrl;
        image.alt = 'Profile picture preview';

        profilePreview.appendChild(image);

        currentPreview = profilePreview.innerHTML;

    });

}


// Remove Photo / Cancel Remove
if (
    removePhotoButton &&
    removeProfilePicture &&
    profilePreview
) {

    removePhotoButton.addEventListener('click', function () {

        if (removeProfilePicture.value === '0') {

            // Mark photo for removal
            removeProfilePicture.value = '1';

            // Show initial instead of photo
            profilePreview.innerHTML = '';

            const initialElement = document.createElement('span');

            initialElement.textContent = initial;

            profilePreview.appendChild(initialElement);

            removePhotoButton.textContent = 'Cancel Remove';

        } else {

            // Cancel pending removal
            removeProfilePicture.value = '0';

            // Restore previous preview
            profilePreview.innerHTML = currentPreview;

            removePhotoButton.textContent = 'Remove Photo';

        }

    });

}


// Back button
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
                // Use fallback
            }

        }

        window.location.href = '/book-tracker/pages/setting.php';

    });

}