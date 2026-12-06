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
    $confirm_password = $_POST['confirm_password'] ?? "";

    // Basic validation
    if ($username === "" || $password === "" || $confirm_password === "") {
        $error = "Please fill in all fields.";
    } elseif (strlen($username) > 50) {
        $error = "Username must not exceed 50 characters.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number.";
    } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $error = "Password must contain at least one symbol.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if username already exists
        $check = mysqli_prepare(
            $conn,
            "SELECT id_user FROM user WHERE username = ?"
        );
        mysqli_stmt_bind_param($check, "s", $username);
        mysqli_stmt_execute($check);
        $result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result) > 0) {
            $error = "Username already taken.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user into the database
            $query = mysqli_prepare(
                $conn,
                "INSERT INTO user (username, password) VALUES (?, ?)"
            );
            mysqli_stmt_bind_param($query, "ss", $username, $hashed_password);

            if (mysqli_stmt_execute($query)) {
                header('Location: ../auth/login.php?registered=1');
                exit();

            } else {
                $error = "Registration failed. Please try again.";
            }
            mysqli_stmt_close($query);
        }
        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Vieboo </title>

    <link rel="stylesheet" href="../css/auth.css">
</head>
<body class="auth-page">

    <main class="auth-container">

        <div class="auth-logo">
            <span class="logo-icon">▤</span>
            <span>Vieboo</span>
        </div>

        <div class="auth-heading">
            <h1>Create an Account</h1>
            <p>Start building your personal bookshelf.</p>
        </div>

        <?php if ($error != ""): ?>
            <div class="auth-message error">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="auth-form">

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" required maxlength="50" 
                value="<?= htmlspecialchars($username ?? ''); ?>" autocomplete="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Create a password" autocomplete="new-password" required>

                    <button type="button" class="password-toggle" data-target="password">Show</button>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" autocomplete="new-password" required>

                    <button type="button" class="password-toggle" data-target="confirm_password">Show</button>
                </div>
            </div>

            <button type="submit" class="auth-button">Create Account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="../auth/login.php">Log in</a></p>
    </main>
    
    <script src="../js/auth.js"></script>
</body>
</html>