<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ShareBuddy</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="dashboard-page">
    <?php include __DIR__ . "/../header.php"; ?>

    <div class="dashboard-shell">
        <aside class="dashboard-sidebar">
            <p class="sidebar-label">YOUR SPACE</p>
            <nav class="dashboard-nav" aria-label="Dashboard navigation">
                <a class="dashboard-nav-link<?php echo $activeSection === "overview" ? " is-current" : ""; ?>" href="index.php?section=overview"<?php echo $activeSection === "overview" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9632;</span>
                    Overview
                </a>
                <a class="dashboard-nav-link<?php echo $activeSection === "discover" ? " is-current" : ""; ?>" href="index.php?section=discover"<?php echo $activeSection === "discover" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9906;</span>
                    Discover items
                </a>
                <a class="dashboard-nav-link<?php echo $activeSection === "borrowing" ? " is-current" : ""; ?>" href="index.php?section=borrowing"<?php echo $activeSection === "borrowing" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#8634;</span>
                    My borrowing
                </a>
                <a class="dashboard-nav-link<?php echo $activeSection === "listings" ? " is-current" : ""; ?>" href="index.php?section=listings"<?php echo $activeSection === "listings" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9633;</span>
                    My listings
                </a>
            </nav>
            <div class="sidebar-community">
                <span class="sidebar-community-mark" aria-hidden="true">&#10022;</span>
                <strong>Share what you can.</strong>
                <p>Every shared item helps make campus more sustainable.</p>
            </div>
        </aside>

        <main class="dashboard-main dashboard-main-<?php echo dashboardEscape($activeSection); ?>" id="<?php echo dashboardEscape($activeSection); ?>">
            <div class="dashboard-topline">
                <div>
                    <p class="dashboard-date"><?php echo dashboardEscape($today); ?></p>
                    <h1><?php echo $activeSection === "overview" ? dashboardEscape($greeting) . ", " . dashboardEscape($firstName) : dashboardEscape($sectionHeading); ?></h1>
                    <p class="dashboard-intro"><?php echo dashboardEscape($sectionIntro); ?></p>
                </div>
                <a class="dashboard-profile" href="index.php?section=listings" aria-label="View your listings">
                    <span class="profile-avatar"><?php echo dashboardEscape(strtoupper(substr($firstName, 0, 1))); ?></span>
                    <span class="profile-name"><?php echo dashboardEscape($firstName); ?></span>
                    <span class="profile-chevron" aria-hidden="true">&#8964;</span>
                </a>
            </div>

            <?php if ($dashboardMessage !== ""): ?>
                <p class="student-feedback" role="status">
                    <?php echo dashboardEscape($dashboardMessage); ?>
                </p>
            <?php endif; ?>

            <?php if ($activeSection === "overview"): ?>
            <section class="dashboard-hero">
                <div class="hero-copy">
                    <span class="hero-eyebrow">SHARE MORE. WASTE LESS.</span>
                    <h2>Find something useful.<br>Pass something on.</h2>
                    <p>Great finds are already around you. Explore items shared by students on your campus.</p>
                    <a class="hero-button" href="index.php?section=discover">Explore available items <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="hero-art" aria-hidden="true">
                    <div class="hero-art-circle"></div>
                    <div class="hero-art-card hero-art-card-back"></div>
                    <div class="hero-art-card hero-art-card-front">
                        <span class="hero-art-spark">&#10022;</span>
                        <span class="hero-art-leaf"></span>
                    </div>
                    <span class="hero-art-dot hero-art-dot-one"></span>
                    <span class="hero-art-dot hero-art-dot-two"></span>
                </div>
            </section>

            <section class="dashboard-stats" aria-label="Your ShareBuddy overview">
                <article class="stat-card">
                    <span class="stat-icon stat-icon-green" aria-hidden="true">&#9633;</span>
                    <div><p>Available to explore</p><strong><?php echo (int) $stats["available_items"]; ?></strong></div>
                    <span class="stat-caption">shared items</span>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-icon-amber" aria-hidden="true">&#9203;</span>
                    <div><p>Pending requests</p><strong><?php echo (int) $stats["pending_requests"]; ?></strong></div>
                    <span class="stat-caption">awaiting a response</span>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-icon-sage" aria-hidden="true">&#8634;</span>
                    <div><p>Currently borrowing</p><strong><?php echo (int) $stats["current_loans"]; ?></strong></div>
                    <span class="stat-caption">items with you</span>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-icon-plum" aria-hidden="true">&#9734;</span>
                    <div><p>Your listings</p><strong><?php echo (int) $stats["my_listings"]; ?></strong></div>
                    <span class="stat-caption">items you've shared</span>
                </article>
            </section>
            <?php endif; ?>

            <?php if ($activeSection === "discover"): ?>
            <section class="dashboard-section discover-section" id="discover">
                <div class="section-heading">
                    <div>
                        <span class="section-eyebrow">GOOD FINDS, CLOSE BY</span>
                        <h2>Discover items</h2>
                        <p>Browse what other students are sharing.</p>
                    </div>
                </div>
                <div class="discovery-tools">
                    <form class="dashboard-search" method="GET" action="index.php">
                        <input type="hidden" name="section" value="discover">
                        <label class="sr-only" for="dashboard-search">Search items</label>
                        <span aria-hidden="true">&#9906;</span>
                        <input
                            id="dashboard-search"
                            type="search"
                            name="q"
                            value="<?php echo dashboardEscape($searchTerm); ?>"
                            placeholder="Search books, electronics, and more..."
                        >
                        <?php if ($categoryFilter > 0): ?>
                            <input type="hidden" name="category" value="<?php echo $categoryFilter; ?>">
                        <?php endif; ?>
                        <button type="submit">Search</button>
                    </form>
                </div>

                <div class="marketplace-layout">
                    <aside class="marketplace-filter-panel">
                        <div class="filter-panel-heading">
                            <span class="section-eyebrow">BROWSE</span>
                            <h3>Categories</h3>
                        </div>
                        <div class="marketplace-category-list" aria-label="Filter by category">
                            <a class="marketplace-category<?php echo $categoryFilter === 0 ? " is-selected" : ""; ?>"
                                href="index.php?section=discover#discover">
                                <span>All items</span>
                                <span class="category-count"><?php echo (int) $stats["available_items"]; ?></span>
                            </a>
                            <?php foreach ($categories as $category): ?>
                                <a
                                    class="marketplace-category<?php echo $categoryFilter === (int) $category["id"] ? " is-selected" : ""; ?>"
                                    href="index.php?section=discover&amp;category=<?php echo (int) $category["id"]; ?>#discover"
                                >
                                    <span><?php echo dashboardEscape($category["name"]); ?></span>
                                    <span class="category-count"><?php echo (int) $category["item_count"]; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="filter-panel-note">
                            <span aria-hidden="true">&#10003;</span>
                            <p>Every item here is approved and ready to request.</p>
                        </div>
                    </aside>

                    <div class="marketplace-results">
                        <div class="marketplace-results-heading">
                            <div>
                                <span class="section-eyebrow">SHARED BY YOUR CAMPUS</span>
                                <h3><?php echo $searchTerm !== "" ? "Search results" : "Available items"; ?></h3>
                            </div>
                            <span class="results-count"><?php echo count($items); ?> shown</span>
                        </div>
                        <?php if (count($items) > 0): ?>
                            <div class="item-grid">
                                <?php foreach ($items as $item): ?>
                                    <?php
                                    $imagePath = trim($item["image"]);
                                    $safeImagePath = $imagePath !== ""
                                        && strpos($imagePath, "..") === false
                                        && preg_match("~^[a-zA-Z0-9/_\\-.]+$~", $imagePath);
                                    ?>
                                    <article class="item-card">
                                        <div class="item-image<?php echo $safeImagePath ? " has-image" : ""; ?>">
                                            <?php if ($safeImagePath): ?>
                                                <img src="<?php echo dashboardEscape($imagePath); ?>" alt="<?php echo dashboardEscape($item["title"]); ?>" loading="lazy">
                                            <?php else: ?>
                                                <span class="item-placeholder-icon" aria-hidden="true">&#9633;</span>
                                                <span class="item-placeholder-label"><?php echo dashboardEscape($item["category_name"]); ?></span>
                                            <?php endif; ?>
                                            <span class="item-available">Available</span>
                                        </div>
                                        <div class="item-card-content">
                                            <div class="item-card-meta">
                                                <span><?php echo dashboardEscape($item["category_name"]); ?></span>
                                                <span><?php echo dashboardEscape(ucfirst($item["condition_status"])); ?> condition</span>
                                            </div>
                                            <h3><?php echo dashboardEscape($item["title"]); ?></h3>
                                            <p class="item-description">
                                                <?php
                                                $description = trim($item["description"]);
                                                if (strlen($description) > 100) {
                                                    $description = substr($description, 0, 97) . "...";
                                                }
                                                echo dashboardEscape($description);
                                                ?>
                                            </p>
                                            <div class="item-card-footer">
                                                <span class="item-owner-avatar" aria-hidden="true">
                                                    <?php echo dashboardEscape(strtoupper(substr(trim($item["owner_name"]), 0, 1))); ?>
                                                </span>
                                                <span>Shared by <strong><?php echo dashboardEscape($item["owner_name"]); ?></strong></span>
                                            </div>
                                            <details class="item-request">
                                                <summary>Request to borrow</summary>
                                                <form method="POST" action="index.php?section=discover#discover" class="item-request-form">
                                                    <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                                                    <input type="hidden" name="student_action" value="request_item">
                                                    <input type="hidden" name="item_id" value="<?php echo (int) $item["id"]; ?>">
                                                    <label>
                                                        Borrow date
                                                        <input type="date" name="borrow_date" min="<?php echo dashboardEscape($todayDate); ?>" value="<?php echo dashboardEscape($todayDate); ?>" required>
                                                    </label>
                                                    <label>
                                                        Return date
                                                        <input type="date" name="return_date" min="<?php echo dashboardEscape($todayDate); ?>" value="<?php echo dashboardEscape($defaultReturnDate); ?>" required>
                                                    </label>
                                                    <button type="submit">Send request</button>
                                                    <p>The owner will review your request.</p>
                                                </form>
                                            </details>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="dashboard-empty">
                                <span aria-hidden="true">&#9906;</span>
                                <h3><?php echo $searchTerm !== "" || $categoryFilter > 0 ? "No items found" : "Your campus collection is just getting started"; ?></h3>
                                <p>
                                    <?php if ($searchTerm !== "" || $categoryFilter > 0): ?>
                                        Try a different search or category to find what you need.
                                    <?php else: ?>
                                        There aren't any available listings to show right now. Check back soon for new shared items.
                                    <?php endif; ?>
                                </p>
                                <?php if ($searchTerm !== "" || $categoryFilter > 0): ?>
                                    <a href="index.php?section=discover">Clear filters</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($activeSection === "borrowing"): ?>
                <section class="dashboard-section activity-section dashboard-tab-panel" id="borrowing">
                    <div class="section-heading section-heading-compact">
                        <div>
                            <span class="section-eyebrow">STAY IN THE LOOP</span>
                            <h2>Borrowing activity</h2>
                        </div>
                    </div>
                    <?php if (count($requests) > 0): ?>
                        <div class="activity-list">
                            <?php foreach ($requests as $request): ?>
                                <article class="activity-row">
                                    <span class="activity-icon" aria-hidden="true">&#8634;</span>
                                    <div class="activity-details">
                                        <strong><?php echo dashboardEscape($request["title"]); ?></strong>
                                        <span>From <?php echo dashboardEscape($request["owner_name"]); ?></span>
                                        <small><?php echo dashboardEscape(date("M j", strtotime($request["borrow_date"]))); ?> – <?php echo dashboardEscape(date("M j", strtotime($request["return_date"]))); ?></small>
                                    </div>
                                    <span class="status-badge status-<?php echo dashboardStatusClass($request["status"]); ?>">
                                        <?php echo dashboardEscape(ucfirst($request["status"])); ?>
                                    </span>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="section-empty">
                            <p>You haven’t requested an item yet.</p>
                            <a href="index.php?section=discover">Find something to borrow <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    <?php endif; ?>
                </section>
            <?php elseif ($activeSection === "listings"): ?>

                <section class="dashboard-section listings-section dashboard-tab-panel" id="my-listings">
                    <div class="section-heading section-heading-compact">
                        <div>
                            <span class="section-eyebrow">YOUR SHAREBUDDY SPACE</span>
                            <h2>Your items and borrowings</h2>
                        </div>
                    </div>

                    <nav class="my-listings-shortcuts" aria-label="My listings shortcuts">
                        <a class="my-listings-shortcut" href="#borrowed-items">
                            <span>Borrowed items</span>
                            <strong><?php echo (int) $stats["current_loans"]; ?></strong>
                        </a>
                        <a class="my-listings-shortcut" href="#shared-items">
                            <span>My shared items</span>
                            <strong><?php echo (int) $stats["my_listings"]; ?></strong>
                        </a>
                        <a class="my-listings-action my-listings-action-primary" href="index.php?section=discover">
                            <span aria-hidden="true">&#9906;</span>
                            Browse items
                        </a>
                        <a class="my-listings-action my-listings-action-secondary" href="index.php?section=borrowing">
                            <span aria-hidden="true">&#8634;</span>
                            View requests
                        </a>
                    </nav>

                    <div class="my-listings-subsection" id="borrowed-items">
                        <div class="my-listings-subheading">
                            <div>
                                <span class="section-eyebrow">RETURN TRACKER</span>
                                <h3>Items you're borrowing</h3>
                            </div>
                            <span class="my-listings-count"><?php echo count($borrowedItems); ?> active</span>
                        </div>
                        <?php if (count($borrowedItems) > 0): ?>
                            <div class="activity-list">
                                <?php foreach ($borrowedItems as $borrowedItem): ?>
                                    <article class="activity-row">
                                        <span class="activity-icon" aria-hidden="true">&#8634;</span>
                                        <div class="activity-details">
                                            <strong><?php echo dashboardEscape($borrowedItem["title"]); ?></strong>
                                            <span>From <?php echo dashboardEscape($borrowedItem["owner_name"]); ?></span>
                                            <small><?php echo dashboardEscape(date("M j", strtotime($borrowedItem["borrow_date"]))); ?> – <?php echo dashboardEscape(date("M j, Y", strtotime($borrowedItem["return_date"]))); ?></small>
                                            <?php if (in_array($borrowedItem["status"], array("approved", "active"), true)): ?>
                                                <div class="borrowing-return-countdown">
                                                    <span>Time left to return</span>
                                                    <strong class="return-countdown" data-return-date="<?php echo dashboardEscape($borrowedItem["return_date"]); ?>">
                                                        Return by <?php echo dashboardEscape(date("M j, Y", strtotime($borrowedItem["return_date"]))); ?>
                                                    </strong>
                                                </div>
                                            <?php else: ?>
                                                <div class="borrowing-return-countdown is-expired">
                                                    <span>Return status</span>
                                                    <strong>Return date passed</strong>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <span class="status-badge status-<?php echo dashboardStatusClass($borrowedItem["status"]); ?>">
                                            <?php echo dashboardEscape(ucfirst($borrowedItem["status"])); ?>
                                        </span>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="listings-empty-state">
                                <span class="listings-empty-icon" aria-hidden="true">&#8634;</span>
                                <div>
                                    <strong>No approved borrowings yet</strong>
                                    <p>Your return timers will appear here after an admin approves a request.</p>
                                </div>
                                <nav class="listings-empty-actions" aria-label="Borrowing options">
                                    <a class="my-listings-empty-button my-listings-empty-button-primary" href="index.php?section=discover">Browse items <span aria-hidden="true">&rarr;</span></a>
                                    <a class="my-listings-empty-button" href="index.php?section=borrowing">View requests <span aria-hidden="true">&rarr;</span></a>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="my-listings-subsection" id="shared-items">
                        <div class="my-listings-subheading">
                            <div>
                                <span class="section-eyebrow">YOUR CONTRIBUTION</span>
                                <h3>Items you've shared</h3>
                            </div>
                            <span class="my-listings-count"><?php echo (int) $stats["my_listings"]; ?> listed</span>
                        </div>
                        <?php if (count($myListings) > 0): ?>
                        <div class="my-listing-list">
                            <?php foreach ($myListings as $listing): ?>
                                <?php
                                $listingStatus = $listing["moderation_status"] === "approved"
                                    ? $listing["availability_status"]
                                    : $listing["moderation_status"];
                                ?>
                                <article class="my-listing-row">
                                    <span class="listing-mini-icon" aria-hidden="true">&#9633;</span>
                                    <div class="my-listing-details">
                                        <strong><?php echo dashboardEscape($listing["title"]); ?></strong>
                                        <span><?php echo dashboardEscape($listing["category_name"]); ?></span>
                                    </div>
                                    <span class="status-badge status-<?php echo dashboardStatusClass($listingStatus); ?>">
                                        <?php echo dashboardEscape(ucfirst($listingStatus)); ?>
                                    </span>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                            <div class="listings-empty-state">
                                <span class="listings-empty-icon" aria-hidden="true">&#9633;</span>
                                <div>
                                    <strong>No items listed under your account yet</strong>
                                    <p>Browse the campus collection or check your borrowing requests while your shared items are being set up.</p>
                                </div>
                                <nav class="listings-empty-actions" aria-label="Listing options">
                                    <a class="my-listings-empty-button my-listings-empty-button-primary" href="index.php?section=discover">Browse items <span aria-hidden="true">&rarr;</span></a>
                                    <a class="my-listings-empty-button" href="index.php?section=borrowing">View requests <span aria-hidden="true">&rarr;</span></a>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
                <script>
                (function () {
                    var countdowns = document.querySelectorAll(".return-countdown[data-return-date]");
                    if (!countdowns.length) {
                        return;
                    }

                    function updateCountdowns() {
                        var now = new Date().getTime();

                        for (var i = 0; i < countdowns.length; i++) {
                            var countdown = countdowns[i];
                            var dateParts = countdown.getAttribute("data-return-date").split("-");
                            var deadline = new Date(
                                Number(dateParts[0]),
                                Number(dateParts[1]) - 1,
                                Number(dateParts[2]) + 1
                            ).getTime();
                            var remaining = deadline - now;
                            var countdownPanel = countdown.parentNode;

                            if (remaining <= 0) {
                                countdown.textContent = "Return date passed";
                                countdownPanel.classList.add("is-expired");
                                continue;
                            }

                            var days = Math.floor(remaining / 86400000);
                            var hours = Math.floor((remaining % 86400000) / 3600000);
                            var minutes = Math.floor((remaining % 3600000) / 60000);
                            var seconds = Math.floor((remaining % 60000) / 1000);
                            var timeLeft = days > 0 ? days + "d " : "";
                            timeLeft += (hours < 10 ? "0" : "") + hours + "h ";
                            timeLeft += (minutes < 10 ? "0" : "") + minutes + "m ";
                            timeLeft += (seconds < 10 ? "0" : "") + seconds + "s";
                            countdown.textContent = timeLeft;
                        }
                    }

                    updateCountdowns();
                    window.setInterval(updateCountdowns, 1000);
                })();
                </script>
            <?php endif; ?>

            <footer class="dashboard-footer">
                <span>&copy; <?php echo date("Y"); ?> ShareBuddy</span>
                <span>Small acts of sharing make a big difference.</span>
            </footer>
        </main>
    </div>
</body>
</html>
