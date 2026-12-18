<?php
session_start();
require_once "Connection.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $password = isset($_POST["password"]) ? $_POST["password"] : "";

    if ($email === "" || $password === "") {
        $message = "Please enter your email and password.";
    } else {
        $sql = "SELECT id, full_name, email, password_hash, role, account_status
                FROM users
                WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $passwordValid = false;
        $passwordMigrationFailed = false;

        if ($user && password_verify($password, $user["password_hash"])) {
            $passwordValid = true;
        } elseif ($user && $user["role"] === "admin") {
            $storedPassword = $user["password_hash"];
            $passwordInfo = password_get_info($storedPassword);

            if ((int) $passwordInfo["algo"] === 0 && hash_equals($storedPassword, $password)) {
                $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);

                if ($newPasswordHash === false) {
                    $passwordMigrationFailed = true;
                } else {
                    $migrationStmt = $conn->prepare(
                        "UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ?"
                    );

                    if (!$migrationStmt) {
                        error_log("Unable to prepare legacy admin password migration: " . $conn->error);
                        $passwordMigrationFailed = true;
                    } else {
                        $adminUserId = (int) $user["id"];
                        $migrationStmt->bind_param("sis", $newPasswordHash, $adminUserId, $storedPassword);
                        if ($migrationStmt->execute() && $migrationStmt->affected_rows === 1) {
                            $passwordValid = true;
                        } else {
                            error_log("Unable to migrate legacy admin password: " . $migrationStmt->error);
                            $passwordMigrationFailed = true;
                        }
                        $migrationStmt->close();
                    }
                }
            }
        }

        if ($passwordValid) {
            if ($user["account_status"] === "suspended") {
                $message = "This account has been suspended.";
            } else {
                session_regenerate_id(true);
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                header("Location: index.php");
                exit;
            }
        } elseif ($passwordMigrationFailed) {
            $message = "We couldn't securely update this administrator password. Please try again or contact the site administrator.";
        } else {
            $message = "Invalid email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ShareBuddy</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <?php include "header.php"; ?>

    <main class="auth-page">
        <div class="login-layout">
            <section class="login-story" aria-label="About ShareBuddy">
                <span class="login-eyebrow">SHARE MORE. WASTE LESS.</span>
                <h1>Good things are better when shared.</h1>
                <p>
                    Find useful things in your campus community, lend what you
                    no longer need, and make everyday student life a little easier.
                </p>
                <div class="story-note">
                    <span class="story-note-mark" aria-hidden="true">S</span>
                    <span>
                        <strong>Your campus, connected.</strong>
                        <small>A community built on sharing and reuse.</small>
                    </span>
                </div>
                <span class="story-decoration story-decoration-one" aria-hidden="true"></span>
                <span class="story-decoration story-decoration-two" aria-hidden="true"></span>
            </section>

            <section class="login-card">
                <div class="login-card-heading">
                    <span class="login-kicker">MEMBER ACCESS</span>
                    <h2>Welcome back</h2>
                    <p>Enter your details to sign in to your account.</p>
                </div>

                <?php if ($message !== ""): ?>
                    <p class="message" role="alert">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                    </p>
                <?php endif; ?>

                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            placeholder="you@university.edu"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button class="primary-button login-submit" type="submit">
                        Sign in
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </form>

                <p class="auth-footer">
                    New to ShareBuddy?
                    <a href="register.php">Create an account</a>
                </p>
                <div class="login-security">
                    <span aria-hidden="true">&#128274;</span>
                    Your account is protected and secure
                </div>
            </section>
        </div>
    </main>
</body>
</html>
