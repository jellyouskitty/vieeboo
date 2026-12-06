
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user'])) {
    header('Location: /book-tracker/auth/login.php');
    exit();
}

$pageTitle = 'Account Setting';
$pageBrand = 'Profile';
$activePage = 'setting';
$pageCss = 'setting.css';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="profile-page">

    <div class="profile-header">

        <a
            href="/book-tracker/pages/setting.php"
            class="profile-back-button"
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

        <h1>Account Setting</h1>

    </div>

    <section class="profile-section">

        <h2>Account Security</h2>

        <div class="profile-menu-card">

            <a
                href="/book-tracker/pages/change-password.php"
                class="profile-menu-item"
            >

                <span class="profile-menu-text">
                    Change Password
                </span>

                <span class="profile-menu-arrow">›</span>

            </a>

            <div class="profile-menu-divider"></div>

            <a
                href="/book-tracker/pages/change-username.php"
                class="profile-menu-item"
            >

                <span class="profile-menu-text">
                    Change Username
                </span>

                <span class="profile-menu-arrow">›</span>

            </a>

        </div>

    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>