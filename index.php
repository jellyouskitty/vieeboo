<?php
session_start();

if (isset($_SESSION['id_user'])) {
    header('Location: pages/home.php');
    exit();
} else {
    header('Location: auth/login.php');
    exit();
}
?>