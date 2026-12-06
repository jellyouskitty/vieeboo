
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

$sql = "
    SELECT
        id_user,
        username,
        name,
        profile_picture,
        created_at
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

$pageTitle = 'Setting';
$pageBrand = 'Viebook';
$activePage = 'setting';
$pageCss = 'setting.css';

$displayName = !empty($user['name'])
    ? $user['name']
    : $user['username'];

$initial = strtoupper(substr($displayName, 0, 1));

$profilePicture = null;

if (!empty($user['profile_picture'])) {
    $profilePicture = '/book-tracker/' . ltrim(
        $user['profile_picture'],
        '/'
    );
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="profile-page">

    <div class="profile-header">

        <a
            href="#"
            class="profile-back-button"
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

        <h1>Setting</h1>

    </div>

    <!-- User Profile Card -->
    <section class="profile-user-card">

        <div class="profile-user-picture">

            <?php if ($profilePicture): ?>

                <img
                    src="<?= htmlspecialchars($profilePicture); ?>"
                    alt="Profile picture"
                >

            <?php else: ?>

                <span>
                    <?= htmlspecialchars($initial); ?>
                </span>

            <?php endif; ?>

        </div>

        <div class="profile-user-info">

            <h2>
                <?= htmlspecialchars($displayName); ?>
            </h2>

            <p>
                @<?= htmlspecialchars($user['username']); ?>
            </p>

            <a
                href="/book-tracker/pages/profile.php"
                class="edit-profile-button"
            >
                Edit Profile
            </a>

        </div>

    </section>

    <!-- Account Section -->
    <section class="profile-section">

        <h2>Account</h2>

        <div class="profile-menu-card">

            <a
                href="/book-tracker/pages/account-setting.php"
                class="profile-menu-item"
            >

                <span class="profile-menu-text">
                    Account Setting
                </span>

                <span class="profile-menu-arrow">›</span>

            </a>

        </div>

    </section>

    <!-- Preferences Section -->
    <section class="profile-section">

        <h2>Preferences</h2>

        <div class="profile-menu-card">

            <div class="profile-menu-item">

                <span class="profile-menu-text">
                    Language
                </span>

                <span class="profile-menu-value">
                    English
                </span>

            </div>

        </div>

    </section>

    <!-- Support Section -->
    <section class="profile-section">

        <h2>Support</h2>

        <div class="profile-menu-card">

            <div class="profile-menu-item">

                <span class="profile-menu-text">
                    Help & Support
                </span>

                <span class="profile-menu-arrow">›</span>

            </div>

            <div class="profile-menu-divider"></div>

            <div class="profile-menu-item">

                <span class="profile-menu-text">
                    Feedback
                </span>

                <span class="profile-menu-arrow">›</span>

            </div>

        </div>

    </section>

    <!-- Sign Out -->
    <section class="profile-signout-section">

        <a
            href="/book-tracker/auth/logout.php"
            class="profile-signout-button"
        >
            <img
                src="/book-tracker/assets/icons/logout.svg"
                alt=""
            >

            <span>Log Out</span>
        </a>

    </section>

</div>

<script src="/book-tracker/js/profile.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>