<header class="site-header">
    <div class="header-container">
        <a class="brand" href="index.php" aria-label="ShareBuddy home">
            <span class="brand-mark">S</span>
            <span>
                <strong>ShareBuddy</strong>
                <small>University Sharing Library</small>
            </span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">
            <?php if (isset($_SESSION["user_id"])): ?>
                <span class="welcome-text">
                    Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
                </span>
                <a class="nav-link" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="nav-link" href="login.php">Login</a>
                <a class="nav-button" href="register.php">Sign Up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
