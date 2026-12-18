<?php
require_once "Connection.php";
session_start();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName = isset($_POST["full_name"]) ? trim($_POST["full_name"]) : "";
    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $studentId = isset($_POST["student_id"]) ? trim($_POST["student_id"]) : "";
    $password = isset($_POST["password"]) ? $_POST["password"] : "";
    $confirmPassword = isset($_POST["confirm_password"]) ? $_POST["confirm_password"] : "";

    if ($fullName === "" || $email === "" || $password === "") {
        $message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } elseif ($password !== $confirmPassword) {
        $message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "This email is already registered.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users
                    (full_name, email, student_id, password_hash, role)
                    VALUES (?, ?, ?, ?, 'student')";
            $insert = $conn->prepare($sql);
            $insert->bind_param(
                "ssss",
                $fullName,
                $email,
                $studentId,
                $passwordHash
            );

            if ($insert->execute()) {
                header("Location: login.php");
                exit;
            } else {
                $message = "Registration failed. Please try again.";
            }
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - ShareBuddy</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="register-page">
    <?php include "header.php"; ?>

    <main class="auth-page">
        <div class="register-layout">
            <section class="register-story" aria-label="Why join ShareBuddy">
                <span class="register-orbit register-orbit-one" aria-hidden="true"></span>
                <span class="register-orbit register-orbit-two" aria-hidden="true"></span>
                <div class="register-story-content">
                    <span class="register-eyebrow">A BETTER WAY TO CAMPUS</span>
                    <h1>Borrow a little.<br>Give a lot.</h1>
                    <p>
                        The things you need are already in your community.
                        Find them, share yours, and make campus life more
                        thoughtful together.
                    </p>

                    <div class="register-benefits">
                        <div class="register-benefit">
                            <span aria-hidden="true">&#10003;</span>
                            <span>Discover useful items nearby</span>
                        </div>
                        <div class="register-benefit">
                            <span aria-hidden="true">&#10003;</span>
                            <span>Save money by borrowing</span>
                        </div>
                        <div class="register-benefit">
                            <span aria-hidden="true">&#10003;</span>
                            <span>Help good things get reused</span>
                        </div>
                    </div>

                    <div class="community-note">
                        <div class="community-avatars" aria-hidden="true">
                            <span>S</span><span>B</span><span>U</span>
                        </div>
                        <p><strong>Made for your campus.</strong><br>Better when we share.</p>
                    </div>
                </div>
            </section>

            <section class="register-card">
                <div class="register-heading">
                    <span class="register-kicker">JOIN THE COMMUNITY</span>
                    <h2>Create your account</h2>
                    <p>It only takes a minute to get started.</p>
                </div>

                <?php if ($message !== ""): ?>
                    <p class="message" role="alert">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                    </p>
                <?php endif; ?>

                <form method="POST" class="register-form">
                    <div class="register-fields">
                        <div class="form-group">
                            <label for="full_name">Full name</label>
                            <input
                                id="full_name"
                                type="text"
                                name="full_name"
                                placeholder="Your name"
                                autocomplete="name"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="student_id">Student ID <span>(optional)</span></label>
                            <input
                                id="student_id"
                                type="text"
                                name="student_id"
                                placeholder="Your student ID"
                                autocomplete="off"
                            >
                        </div>

                        <div class="form-group register-field-wide">
                            <label for="email">University email</label>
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
                                placeholder="At least 6 characters"
                                autocomplete="new-password"
                                minlength="6"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm password</label>
                            <input
                                id="confirm_password"
                                type="password"
                                name="confirm_password"
                                placeholder="Enter it again"
                                autocomplete="new-password"
                                required
                            >
                        </div>
                    </div>

                    <button class="primary-button register-submit" type="submit">
                        Create my account
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </form>

                <p class="register-login">
                    Already part of ShareBuddy?
                    <a href="login.php">Sign in</a>
                </p>
                <p class="register-footnote">
                    By joining, you're helping make sharing the smarter choice.
                </p>
            </section>
        </div>
    </main>
</body>
</html>
