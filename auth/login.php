<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['id_user'])) {
    header('Location: ../pages/home.php');
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? "");
    $password = $_POST['password'] ?? "";

    // Basic validation
    if ($username === "" || $password === "") {
        $error = "Please enter your username and password.";
    } else {
        // Check if username exists
        $query = mysqli_prepare(
            $conn,
            "SELECT id_user, username, password, name FROM user WHERE username = ?"
        );

        mysqli_stmt_bind_param($query, "s", $username);
        mysqli_stmt_execute($query);

        $result = mysqli_stmt_get_result($query);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password'])) {
            // Password is correct, set session variables

            session_regenerate_id(true); // Regenerate session ID for security

            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = $user['name'];

            header('Location: ../pages/home.php');
            exit();
        } else {
            $error = "Invalid username or password.";
        }
        mysqli_stmt_close($query);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Vieboo </title>

    <link rel="stylesheet" href="../css/auth.css">
</head>
<body class="auth-page">
    <main class="auth-container">

        <div class="auth-logo">
            <span class="logo-icon">▤</span>
            <span>Vieboo</span>
        </div>

        <div class="auth-heading">
            <h1>Welcome Back</h1>
            <p>Continue your reading journey.</p>
        </div>

        <?php if (isset($_GET['registered'])): ?>
            <div class="auth-message success">
                Account created successfully. Please log in.
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="auth-message error">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="auth-form">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" 
                value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>" autocomplete="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>

                    <button type="button" class="password-toggle" data-target="password">Show</button>
                </div>
            </div>

            <button type="submit" class="auth-button">Log In</button>
        </form>

        <p class="auth-switch">Don't have an account? <a href="../auth/register.php">Create one</a></p>
    </main>

    <script src="../js/auth.js"></script>
</body>
</html>

