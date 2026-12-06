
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
$success = '';

$stmt = mysqli_prepare(
    $conn,
    "SELECT username, password FROM user WHERE id_user = ? LIMIT 1"
);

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (
        $username === '' ||
        $oldPassword === '' ||
        $newPassword === '' ||
        $confirmPassword === ''
    ) {
        $error = 'Please fill in all fields.';

    } elseif ($username !== $user['username']) {
        $error = 'Username does not match your account.';

    } elseif (!password_verify($oldPassword, $user['password'])) {
        $error = 'Old password is incorrect.';

    } elseif (strlen($newPassword) < 8) {
        $error = 'New password must contain at least 8 characters.';

    } elseif (!preg_match('/[A-Z]/', $newPassword)) {
        $error = 'New password must contain at least one uppercase letter.';

    } elseif (!preg_match('/[0-9]/', $newPassword)) {
        $error = 'New password must contain at least one number.';

    } elseif (!preg_match('/[^A-Za-z0-9]/', $newPassword)) {
        $error = 'New password must contain at least one symbol.';

    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';

    } elseif (password_verify($newPassword, $user['password'])) {
        $error = 'New password must be different from your old password.';

    } else {

        $hashedPassword = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE user SET password = ? WHERE id_user = ?"
        );

        mysqli_stmt_bind_param(
            $updateStmt,
            "si",
            $hashedPassword,
            $idUser
        );

        if (mysqli_stmt_execute($updateStmt)) {
            mysqli_stmt_close($updateStmt);

            header('Location: /book-tracker/pages/setting.php?password_changed=1');
            exit();

        } else {
            $error = 'Failed to change password.';
            mysqli_stmt_close($updateStmt);
        }
    }
}

$pageTitle = 'Change Password';
$pageBrand = 'Profile';
$activePage = 'setting';
$pageCss = 'account-security.css';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="account-security-page">

    <div class="account-security-header">

        <a href="/book-tracker/pages/setting.php"
           class="account-security-back">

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

        <h1>Change Password</h1>

    </div>

    <div class="account-security-card">

        <p class="account-security-description">
            Enter your current password and choose a new password
            for your account.
        </p>

        <?php if ($error !== ''): ?>

            <div class="security-message error">
                <?= htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="" class="account-security-form">

            <div class="security-field">

                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? $user['username']); ?>"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="security-field">

                <label for="old_password">Old Password</label>

                <div class="security-password-wrapper">

                    <input
                        type="password"
                        id="old_password"
                        name="old_password"
                        autocomplete="current-password"
                        required
                    >

                    <button type="button" data-toggle="old_password">
                        Show
                    </button>

                </div>

            </div>

            <div class="security-field">

                <label for="new_password">New Password</label>

                <div class="security-password-wrapper">

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        autocomplete="new-password"
                        required
                    >

                    <button type="button" data-toggle="new_password">
                        Show
                    </button>

                </div>

            </div>

            <div class="security-field">

                <label for="confirm_password">Confirm New Password</label>

                <div class="security-password-wrapper">

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        autocomplete="new-password"
                        required
                    >

                    <button type="button" data-toggle="confirm_password">
                        Show
                    </button>

                </div>

            </div>

            <div class="security-actions">

                <a
                    href="/book-tracker/pages/setting.php"
                    class="security-cancel-button"
                >
                    Cancel
                </a>

                <button type="submit" class="security-save-button">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

<script src="/book-tracker/js/account-security.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
