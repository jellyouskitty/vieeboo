<?php
$activePage = $activePage ?? 'home';

require_once __DIR__ . '/../config/database.php';

$idUser = (int) ($_SESSION['id_user'] ?? 0);

$userSql = "
    SELECT username, name, profile_picture
    FROM user
    WHERE id_user = ?
    LIMIT 1
";

$userStmt = mysqli_prepare($conn, $userSql);
mysqli_stmt_bind_param($userStmt, "i", $idUser);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$navbarUser = mysqli_fetch_assoc($userResult);

mysqli_stmt_close($userStmt);

$currentUser = !empty($navbarUser['name'])
    ? $navbarUser['name']
    : ($navbarUser['username'] ?? 'Reader');

$initial = strtoupper(substr($currentUser, 0, 1));

$profilePictureUrl = null;

if (!empty($navbarUser['profile_picture'])) {
    $profilePictureUrl = '/book-tracker/' . ltrim(
        $navbarUser['profile_picture'],
        '/'
    );
}

$navigation = [
    [
        'name' => 'Home',
        'page' => 'home',
        'url' => '/book-tracker/pages/home.php',
        'icon' => 'home'
    ],
    [
        'name' => 'Library',
        'page' => 'library',
        'url' => '/book-tracker/pages/library.php',
        'icon' => 'library'
    ],
    [
        'name' => 'Add Book',
        'page' => 'add-book',
        'url' => '/book-tracker/pages/add-book.php',
        'icon' => 'addbook'
    ],
    [
        'name' => 'Activity',
        'page' => 'activity',
        'url' => '/book-tracker/pages/activity.php',
        'icon' => 'activity'
    ],
    [
        'name' => 'Profile',
        'page' => 'profile',
        'url' => '/book-tracker/pages/setting.php',
        'icon' => 'profile'
    ]
];
?>

<!-- sidebar -->
<aside class="sidebar" id="sidebar">

    <div class="sidebar-header">

        <button
            type="button"
            class="sidebar-logo-trigger"
            id="sidebarToggle"
            aria-label="Toggle sidebar"
        >
            <img
                src="/book-tracker/assets/icons/sidebar2.svg"
                class="sidebar-logo-icon"
                id="sidebarLogo"
                alt="Viebook"
            >
        </button>

        <span class="sidebar-brand">Vieboo</span>

    </div>

    <nav class="sidebar-nav">

        <?php foreach ($navigation as $item): ?>

            <?php
            $isSetting = $item['page'] === 'profile';

            $sidebarPage = $isSetting ? 'setting' : $item['page'];

            $sidebarUrl = $item['url'];

            $sidebarName = $isSetting ? 'Setting' : $item['name'];

            $sidebarIcon = $isSetting ? 'setting' : $item['icon'];

            $isActive = ($activePage === $sidebarPage);

            $iconNumber = $isActive ? '2' : '1';
            ?>

            <a
                href="<?= htmlspecialchars($sidebarUrl); ?>"
                class="sidebar-link <?= $isActive ? 'active' : ''; ?>"
                title="<?= htmlspecialchars($sidebarName); ?>"
            >

                <img
                    src="/book-tracker/assets/icons/<?= $sidebarIcon . $iconNumber; ?>.svg"
                    class="nav-icon nav-icon-<?= $sidebarIcon; ?>"
                    alt=""
                >

                <span class="nav-label">
                    <?= htmlspecialchars($sidebarName); ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <a
            href="/book-tracker/pages/profile.php"
            class="sidebar-user"
        >

            <span class="user-avatar">

                <?php if ($profilePictureUrl): ?>

                    <img
                        src="<?= htmlspecialchars($profilePictureUrl); ?>"
                        alt="Profile picture"
                    >

                <?php else: ?>

                    <?= htmlspecialchars($initial); ?>

                <?php endif; ?>

            </span>

            <span class="user-name">
                <?= htmlspecialchars($currentUser); ?>
            </span>

        </a>

        <a
            href="/book-tracker/auth/logout.php"
            class="sidebar-logout"
        >
            <img
                src="/book-tracker/assets/icons/logout.svg"
                alt=""
            >

            <span class="logout-label">Log Out</span>

        </a>

    </div>

</aside>


<!-- mobile nav -->
    <nav class="mobile-nav">

        <?php foreach ($navigation as $item): ?>

            <?php
            $isProfile = $item['page'] === 'profile';

            $mobilePage = $isProfile ? 'setting' : $item['page'];

            $isActive = ($activePage === $mobilePage);

            $iconNumber = $isActive ? '2' : '1';

            $mobileUrl = $item['url'];
            ?>

            <a
                href="<?= htmlspecialchars($mobileUrl); ?>"
                class="mobile-nav-link <?= $isActive ? 'active' : ''; ?>"
                title="<?= htmlspecialchars($item['name']); ?>"
            >

                <?php if ($isProfile && $profilePictureUrl): ?>

                    <img
                        src="<?= htmlspecialchars($profilePictureUrl); ?>"
                        class="mobile-profile-avatar"
                        alt="Profile"
                    >

                <?php else: ?>

                    <img
                        src="/book-tracker/assets/icons/<?= $item['icon'] . $iconNumber; ?>.svg"
                        class="nav-icon nav-icon-<?= $item['icon']; ?> mobile-nav-icon"
                        alt="<?= htmlspecialchars($item['name']); ?>"
                    >

                <?php endif; ?>

                <span class="mobile-nav-label">
                    <?= htmlspecialchars($item['name']); ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

<!-- main page -->
<main class="main-content">