<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_user'])) {
    header('Location: /auth/login.php');
    exit();
}

$pageTitle = $pageTitle ?? 'Home';
$activePage = $activePage ?? 'home';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | <?= htmlspecialchars($pageBrand ?? 'Vieboo') ?></title>

    <link rel="stylesheet" href="/book-tracker/css/style.css">
    <link rel="stylesheet" href="/book-tracker/css/components.css">
    <link rel="stylesheet" href="/book-tracker/css/responsive.css">
    
    <?php if (!empty($pageCss)): ?>
        <link rel="stylesheet" href="/book-tracker/css/<?= htmlspecialchars($pageCss); ?>">
    <?php endif; ?>

</head>
<body class="app-page">

    <div class="app-layout">