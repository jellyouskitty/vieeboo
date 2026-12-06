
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

    $oldUsername = trim($_POST['old_username'] ?? '');
    $newUsername = trim($_POST['new_username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $oldUsername === '' ||
        $newUsername === '' ||
        $password === ''
    ) {
        $error = 'Please fill in all fields.';

    } elseif ($oldUsername !== $user['username']) {
        $error = 'Old username is incorrect.';

    } elseif (strlen($newUsername) > 50) {
        $error = 'New username must not exceed 50 characters.';

    } elseif ($newUsername === $oldUsername) {
        $error = 'New username must be different from old username.';

    } elseif (!password_verify($password, $user['password'])) {
        $error = 'Password is incorrect.';

    } else {

        $checkStmt = mysqli_prepare(
            $conn,
            "SELECT id_user FROM user WHERE username = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($checkStmt, "s", $newUsername);
        mysqli_stmt_execute($checkStmt);

        $checkResult = mysqli_stmt_get_result($checkStmt);

        if (mysqli_num_rows($checkResult) > 0) {
            $error = 'Username is already taken.';
        }

        mysqli_stmt_close($checkStmt);
    }

    if ($error === '') {

        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE user SET username = ? WHERE id_user = ?"
        );

        mysqli_stmt_bind_param(
            $updateStmt,
            "si",
            $newUsername,
            $idUser
        );

        if (mysqli_stmt_execute($updateStmt)) {

            $_SESSION['username'] = $newUsername;

            mysqli_stmt_close($updateStmt);

            header('Location: /book-tracker/pages/setting.php?username_changed=1');
            exit();

        } else {
            $error = 'Failed to change username.';
            mysqli_stmt_close($updateStmt);
        }
    }
}

$pageTitle = 'Change Username';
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

        <h1>Change Username</h1>

    </div>

    <div class="account-security-card">

        <p class="account-security-description">
            Enter your current username, your new username,
            and your account password to confirm the change.
        </p>

        <?php if ($error !== ''): ?>

            <div class="security-message error">
                <?= htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="" class="account-security-form">

            <div class="security-field">

                <label for="old_username">Old Username</label>

                <input
                    type="text"
                    id="old_username"
                    name="old_username"
                    value="<?= htmlspecialchars($_POST['old_username'] ?? $user['username']); ?>"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="security-field">

                <label for="new_username">New Username</label>

                <input
                    type="text"
                    id="new_username"
                    name="new_username"
                    value="<?= htmlspecialchars($_POST['new_username'] ?? ''); ?>"
                    maxlength="50"
                    autocomplete="off"
                    required
                >

            </div>

            <div class="security-field">

                <label for="password">Password</label>

                <div class="security-password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >

                    <button type="button" data-toggle="password">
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
