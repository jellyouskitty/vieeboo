
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user'])) {
    header('Location: /book-tracker/auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$idUser = (int) $_SESSION['id_user'];
$error = '';

function deleteProfilePicture($picturePath)
{
    if (empty($picturePath)) {
        return;
    }

    $uploadDirectory = realpath(
        __DIR__ . '/../uploads/profiles/'
    );

    if (!$uploadDirectory) {
        return;
    }

    $fileName = basename($picturePath);
    $filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;

    if (is_file($filePath)) {
        unlink($filePath);
    }
}

// Get user data
$sql = "
    SELECT username, name, profile_picture
    FROM user
    WHERE id_user = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $idUser);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    session_destroy();
    header('Location: /book-tracker/auth/login.php');
    exit();
}

// Save original picture before processing changes
$oldProfilePicture = $user['profile_picture'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');

    $profilePicture = $oldProfilePicture;

    $removePicture = (
        ($_POST['remove_profile_picture'] ?? '0') === '1'
    );

    // Validate name and username
    if ($username === '') {
        $error = 'Username cannot be empty.';
    } elseif (strlen($username) > 50) {
        $error = 'Username must not exceed 50 characters.';
    } elseif (strlen($name) > 100) {
        $error = 'Name must not exceed 100 characters.';
    }

    // Check username uniqueness
    if ($error === '') {

        $checkSql = "
            SELECT id_user
            FROM user
            WHERE username = ?
            AND id_user != ?
            LIMIT 1
        ";

        $checkStmt = mysqli_prepare($conn, $checkSql);

        mysqli_stmt_bind_param(
            $checkStmt,
            "si",
            $username,
            $idUser
        );

        mysqli_stmt_execute($checkStmt);

        $checkResult = mysqli_stmt_get_result($checkStmt);

        if (mysqli_num_rows($checkResult) > 0) {
            $error = 'Username is already taken.';
        }

        mysqli_stmt_close($checkStmt);
    }

    // Remove picture only when Save Changes is submitted
    if ($error === '' && $removePicture) {

        $profilePicture = null;

    }

    // Upload new picture if user did not request removal
    elseif (
        $error === '' &&
        isset($_FILES['profile_picture']) &&
        $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {

            $error = 'Failed to upload profile picture.';

        } elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {

            $error = 'Profile picture must not exceed 2 MB.';

        } else {

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

            $mimeType = finfo_file(
                $fileInfo,
                $_FILES['profile_picture']['tmp_name']
            );

            finfo_close($fileInfo);

            if (!isset($allowedTypes[$mimeType])) {

                $error = 'Only JPG, PNG, and WEBP files are allowed.';

            } else {

                $uploadDirectory = __DIR__ . '/../uploads/profiles/';

                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0775, true);
                }

                $extension = $allowedTypes[$mimeType];

                $fileName = 'profile_' . $idUser . '_' .
                    time() . '.' . $extension;

                $destination = $uploadDirectory . $fileName;

                if (
                    move_uploaded_file(
                        $_FILES['profile_picture']['tmp_name'],
                        $destination
                    )
                ) {

                    $profilePicture = 'uploads/profiles/' . $fileName;

                } else {

                    $error = 'Could not save profile picture.';

                }
            }
        }
    }

    // Update database
    if ($error === '') {

        $updateSql = "
            UPDATE user
            SET username = ?, name = ?, profile_picture = ?
            WHERE id_user = ?
        ";

        $updateStmt = mysqli_prepare($conn, $updateSql);

        mysqli_stmt_bind_param(
            $updateStmt,
            "sssi",
            $username,
            $name,
            $profilePicture,
            $idUser
        );

        if (mysqli_stmt_execute($updateStmt)) {

            $_SESSION['username'] = $username;
            $_SESSION['name'] = $name;

            mysqli_stmt_close($updateStmt);

            // Delete old picture only after database update succeeds
            if (
                !empty($oldProfilePicture) &&
                $oldProfilePicture !== $profilePicture
            ) {
                deleteProfilePicture($oldProfilePicture);
            }

            header(
                'Location: /book-tracker/pages/setting.php?updated=1'
            );

            exit();

        } else {

            $error = 'Failed to update profile.';

            mysqli_stmt_close($updateStmt);

        }
    }

    // Keep form values if validation fails
    $user['name'] = $name;
    $user['username'] = $username;
    $user['profile_picture'] = $profilePicture;
}

// Page settings
$pageTitle = 'Profile';
$pageBrand = 'Profile';
$activePage = 'profile';
$pageCss = 'edit-profile.css';

$displayName = !empty($user['name'])
    ? $user['name']
    : $user['username'];

$initial = strtoupper(substr($displayName, 0, 1));

$profilePictureUrl = null;

if (!empty($user['profile_picture'])) {
    $profilePictureUrl = '/book-tracker/' . ltrim(
        $user['profile_picture'],
        '/'
    );
}

$hasSavedPicture = !empty($oldProfilePicture);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="edit-profile-page">

    <div class="edit-profile-header">

        <a
            href="#"
            class="edit-profile-back"
            data-back-button
            aria-label="Go back"
        >
            <img
                src="/book-tracker/assets/icons/chevron-left.svg"
                class="desktop-back-icon"
                alt=""
            >

            <img
                src="/book-tracker/assets/icons/arrow-left.svg"
                class="mobile-back-icon"
                alt=""
            >
        </a>

        <h1>Profile</h1>

    </div>

    <?php if ($error !== ''): ?>

        <div class="profile-message error-message">
            <?= htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <form
        action=""
        method="POST"
        enctype="multipart/form-data"
        class="edit-profile-form"
    >

        <div class="edit-profile-picture-section">

            <div
                class="edit-profile-picture"
                id="profilePreview"
                data-initial="<?= htmlspecialchars($initial); ?>"
            >

                <?php if ($profilePictureUrl): ?>

                    <img
                        src="<?= htmlspecialchars($profilePictureUrl); ?>"
                        alt="Profile picture"
                    >

                <?php else: ?>

                    <span>
                        <?= htmlspecialchars($initial); ?>
                    </span>

                <?php endif; ?>

            </div>

            <label
                for="profile_picture"
                class="change-picture-button"
            >
                Change Photo
            </label>

            <input
                type="file"
                name="profile_picture"
                id="profile_picture"
                accept="image/jpeg,image/png,image/webp"
                hidden
            >

            <?php if ($hasSavedPicture): ?>

                <input
                    type="hidden"
                    name="remove_profile_picture"
                    id="removeProfilePicture"
                    value="<?= $profilePictureUrl ? '0' : '1'; ?>"
                >

                <button
                    type="button"
                    id="removePhotoButton"
                    class="remove-picture-button"
                >
                    <?= $profilePictureUrl ? 'Remove Photo' : 'Cancel Remove'; ?>
                </button>

            <?php endif; ?>

            <p class="picture-hint">
                JPG, PNG, or WEBP. Maximum 2 MB.
            </p>

        </div>

        <div class="edit-profile-fields">

            <div class="edit-profile-field">

                <label for="name">Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars($user['name'] ?? ''); ?>"
                    maxlength="100"
                    placeholder="Enter your name"
                >

            </div>

            <div class="edit-profile-field">

                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($user['username']); ?>"
                    maxlength="50"
                    required
                    placeholder="Enter your username"
                >

            </div>

        </div>

        <div class="edit-profile-actions">

            <a
                href="/book-tracker/pages/setting.php"
                class="cancel-profile-button"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="save-profile-button"
            >
                Save Changes
            </button>

        </div>

    </form>

</div>

<script src="/book-tracker/js/edit-profile.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>