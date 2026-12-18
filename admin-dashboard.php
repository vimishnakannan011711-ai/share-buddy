<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ShareBuddy</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="dashboard-page admin-dashboard-page">
    <?php include __DIR__ . "/../header.php"; ?>

    <div class="dashboard-shell">
        <aside class="dashboard-sidebar">
            <p class="sidebar-label">ADMINISTRATION</p>
            <nav class="dashboard-nav" aria-label="Admin dashboard navigation">
                <a class="dashboard-nav-link<?php echo $adminSection === "overview" ? " is-current" : ""; ?>" href="index.php?section=overview"<?php echo $adminSection === "overview" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9632;</span>Overview
                </a>
                <a class="dashboard-nav-link<?php echo $adminSection === "users" ? " is-current" : ""; ?>" href="index.php?section=users"<?php echo $adminSection === "users" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9787;</span>Users &amp; admins
                </a>
                <a class="dashboard-nav-link<?php echo $adminSection === "items" ? " is-current" : ""; ?>" href="index.php?section=items"<?php echo $adminSection === "items" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9633;</span>Items
                </a>
                <a class="dashboard-nav-link<?php echo $adminSection === "requests" ? " is-current" : ""; ?>" href="index.php?section=requests"<?php echo $adminSection === "requests" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#8634;</span>Requests
                </a>
                <a class="dashboard-nav-link<?php echo $adminSection === "categories" ? " is-current" : ""; ?>" href="index.php?section=categories"<?php echo $adminSection === "categories" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9776;</span>Categories
                </a>
                <a class="dashboard-nav-link<?php echo $adminSection === "reports" ? " is-current" : ""; ?>" href="index.php?section=reports"<?php echo $adminSection === "reports" ? ' aria-current="page"' : ""; ?>>
                    <span class="dashboard-nav-icon" aria-hidden="true">&#9872;</span>Reports
                </a>
            </nav>
            <div class="sidebar-community">
                <span class="sidebar-community-mark" aria-hidden="true">&#9881;</span>
                <strong>Administrator access</strong>
                <p>Changes here affect the ShareBuddy community.</p>
            </div>
        </aside>

        <main class="dashboard-main admin-main admin-main-<?php echo dashboardEscape($adminSection); ?>" id="admin-content">
            <div class="dashboard-topline">
                <div>
                    <p class="dashboard-date"><?php echo dashboardEscape($today); ?> &middot; ADMINISTRATION</p>
                    <h1><?php echo $adminSection === "overview" ? "Welcome, " . dashboardEscape($fullName) : dashboardEscape($adminSectionHeading); ?></h1>
                    <p class="dashboard-intro"><?php echo dashboardEscape($adminSectionIntro); ?></p>
                </div>
                <span class="admin-role-badge">Administrator</span>
            </div>

            <?php if ($dashboardMessage !== ""): ?>
                <p class="admin-feedback" role="status"><?php echo dashboardEscape($dashboardMessage); ?></p>
            <?php endif; ?>

            <?php if ($adminSection === "overview"): ?>
            <section class="admin-hero">
                <div>
                    <span>SHAREBUDDY CONTROL CENTER</span>
                    <h2>Keep your community<br>sharing with confidence.</h2>
                    <p>Review new listings, support students, and keep borrowing activity on track.</p>
                </div>
                <div class="admin-hero-mark" aria-hidden="true">&#10022;</div>
            </section>

            <section class="dashboard-stats admin-stats" aria-label="ShareBuddy administration overview">
                <article class="stat-card">
                    <span class="stat-icon stat-icon-green" aria-hidden="true">&#9787;</span>
                    <div><p>Student accounts</p><strong><?php echo (int) $adminStats["students"]; ?></strong></div>
                    <span class="stat-caption">in the community</span>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-icon-amber" aria-hidden="true">&#9633;</span>
                    <div><p>Items to review</p><strong><?php echo (int) $adminStats["pending_items"]; ?></strong></div>
                    <span class="stat-caption">pending moderation</span>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-icon-sage" aria-hidden="true">&#8634;</span>
                    <div><p>Borrow requests</p><strong><?php echo (int) $adminStats["pending_requests"]; ?></strong></div>
                    <span class="stat-caption">awaiting a decision</span>
                </article>
                <article class="stat-card">
                    <span class="stat-icon stat-icon-plum" aria-hidden="true">&#9872;</span>
                    <div><p>Open reports</p><strong><?php echo (int) $adminStats["open_reports"]; ?></strong></div>
                    <span class="stat-caption">need attention</span>
                </article>
            </section>
            <?php endif; ?>

            <?php if ($adminSection === "users"): ?>
            <section class="dashboard-section admin-management-section" id="admin-users">
                <div class="section-heading section-heading-compact">
                    <div><span class="section-eyebrow">COMMUNITY</span><h2>Student accounts</h2></div>
                </div>
                <?php if ($adminUsersResult->num_rows > 0): ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Student</th><th>Email</th><th>Joined</th><th>Account</th><th>Update</th></tr></thead>
                            <tbody>
                            <?php while ($adminUser = $adminUsersResult->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo dashboardEscape($adminUser["full_name"]); ?></td>
                                    <td><?php echo dashboardEscape($adminUser["email"]); ?></td>
                                    <td><?php echo dashboardEscape(date("M j, Y", strtotime($adminUser["created_at"]))); ?></td>
                                    <td><span class="status-badge status-<?php echo dashboardStatusClass($adminUser["account_status"]); ?>"><?php echo dashboardEscape(ucfirst($adminUser["account_status"])); ?></span></td>
                                    <td>
                                        <form method="POST" class="admin-inline-form">
                                            <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                                            <input type="hidden" name="admin_action" value="update_user_status">
                                            <input type="hidden" name="target_id" value="<?php echo (int) $adminUser["id"]; ?>">
                                            <select name="account_status" aria-label="Account status for <?php echo dashboardEscape($adminUser["full_name"]); ?>">
                                                <option value="active"<?php echo $adminUser["account_status"] === "active" ? " selected" : ""; ?>>Active</option>
                                                <option value="suspended"<?php echo $adminUser["account_status"] === "suspended" ? " selected" : ""; ?>>Suspended</option>
                                            </select>
                                            <button type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="admin-empty">No student accounts have registered yet.</p>
                <?php endif; ?>

                <form method="POST" action="index.php?section=users#admin-users" class="admin-create-admin">
                    <div class="admin-create-admin-heading">
                        <span class="section-eyebrow">ADMIN ACCESS</span>
                        <h3>Create an administrator</h3>
                        <p>Only an authenticated administrator can create another admin account.</p>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                    <input type="hidden" name="admin_action" value="create_admin">
                    <label>
                        Full name
                        <input type="text" name="admin_name" maxlength="100" autocomplete="name" required>
                    </label>
                    <label>
                        Email address
                        <input type="email" name="admin_email" maxlength="150" autocomplete="email" required>
                    </label>
                    <label>
                        Password
                        <input type="password" name="admin_password" minlength="8" autocomplete="new-password" required>
                    </label>
                    <label>
                        Confirm password
                        <input type="password" name="confirm_admin_password" minlength="8" autocomplete="new-password" required>
                    </label>
                    <button type="submit">Create admin account</button>
                </form>
            </section>
            <?php endif; ?>

            <?php if ($adminSection === "items"): ?>
            <section class="dashboard-section admin-management-section" id="admin-items">
                <?php include __DIR__ . "/admin-list-item-form.php"; ?>
                <div class="section-heading section-heading-compact">
                    <div><span class="section-eyebrow">LISTING MODERATION</span><h2>Manage items</h2></div>
                </div>
                <?php if ($adminItemsResult->num_rows > 0): ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table admin-items-table">
                            <thead><tr><th>Item</th><th>Owner</th><th>Moderation</th><th>Availability</th><th>Reason / save</th></tr></thead>
                            <tbody>
                            <?php while ($adminItem = $adminItemsResult->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo dashboardEscape($adminItem["title"]); ?></strong><small><?php echo dashboardEscape($adminItem["category_name"]); ?></small></td>
                                    <td><?php echo dashboardEscape($adminItem["owner_name"]); ?></td>
                                    <td colspan="3">
                                        <form method="POST" class="admin-item-form">
                                            <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                                            <input type="hidden" name="admin_action" value="update_item">
                                            <input type="hidden" name="target_id" value="<?php echo (int) $adminItem["id"]; ?>">
                                            <select name="moderation_status" aria-label="Moderation status for <?php echo dashboardEscape($adminItem["title"]); ?>">
                                                <?php foreach (array("pending", "approved", "rejected") as $itemStatus): ?>
                                                    <option value="<?php echo $itemStatus; ?>"<?php echo $adminItem["moderation_status"] === $itemStatus ? " selected" : ""; ?>><?php echo ucfirst($itemStatus); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select name="availability_status" aria-label="Availability for <?php echo dashboardEscape($adminItem["title"]); ?>">
                                                <?php foreach (array("available", "borrowed", "inactive") as $availability): ?>
                                                    <option value="<?php echo $availability; ?>"<?php echo $adminItem["availability_status"] === $availability ? " selected" : ""; ?>><?php echo ucfirst($availability); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="text" name="moderation_reason" value="<?php echo dashboardEscape($adminItem["moderation_reason"]); ?>" placeholder="Optional moderation note" aria-label="Moderation note for <?php echo dashboardEscape($adminItem["title"]); ?>">
                                            <button type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="admin-empty">There are no item listings yet.</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if ($adminSection === "requests"): ?>
            <section class="dashboard-section admin-management-section" id="admin-requests">
                <div class="section-heading section-heading-compact">
                    <div><span class="section-eyebrow">BORROWING</span><h2>Borrow requests</h2></div>
                </div>
                <?php if ($adminRequestsResult->num_rows > 0): ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Item</th><th>Borrower</th><th>Owner</th><th>Dates</th><th>Update status</th></tr></thead>
                            <tbody>
                            <?php while ($adminRequest = $adminRequestsResult->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo dashboardEscape($adminRequest["title"]); ?></td>
                                    <td><?php echo dashboardEscape($adminRequest["borrower_name"]); ?></td>
                                    <td><?php echo dashboardEscape($adminRequest["owner_name"]); ?></td>
                                    <td><?php echo dashboardEscape(date("M j", strtotime($adminRequest["borrow_date"])) . " - " . date("M j", strtotime($adminRequest["return_date"]))); ?></td>
                                    <td>
                                        <form method="POST" class="admin-inline-form">
                                            <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                                            <input type="hidden" name="admin_action" value="update_request">
                                            <input type="hidden" name="target_id" value="<?php echo (int) $adminRequest["id"]; ?>">
                                            <select name="request_status" aria-label="Request status for <?php echo dashboardEscape($adminRequest["title"]); ?>">
                                                <?php foreach (array("pending", "approved", "rejected", "active", "returned", "overdue") as $requestStatus): ?>
                                                    <option value="<?php echo $requestStatus; ?>"<?php echo $adminRequest["status"] === $requestStatus ? " selected" : ""; ?>><?php echo ucfirst($requestStatus); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="admin-empty">No borrowing requests have been submitted yet.</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if ($adminSection === "categories"): ?>
            <section class="dashboard-section admin-management-section" id="admin-categories">
                <div class="section-heading section-heading-compact">
                    <div><span class="section-eyebrow">DISCOVERY</span><h2>Manage categories</h2></div>
                </div>
                <form method="POST" class="admin-add-category">
                    <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                    <input type="hidden" name="admin_action" value="add_category">
                    <input type="text" name="category_name" maxlength="100" placeholder="New category name" required>
                    <button type="submit">Add category</button>
                </form>
                <div class="admin-category-list">
                    <?php while ($adminCategory = $adminCategoriesResult->fetch_assoc()): ?>
                        <form method="POST" class="admin-category-row">
                            <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                            <input type="hidden" name="target_id" value="<?php echo (int) $adminCategory["id"]; ?>">
                            <input type="text" name="category_name" maxlength="100" value="<?php echo dashboardEscape($adminCategory["name"]); ?>" aria-label="Category name">
                            <span><?php echo (int) $adminCategory["item_count"]; ?> items</span>
                            <button type="submit" name="admin_action" value="update_category">Save</button>
                            <?php if ((int) $adminCategory["item_count"] === 0): ?>
                                <button class="admin-delete-button" type="submit" name="admin_action" value="delete_category">Delete</button>
                            <?php endif; ?>
                        </form>
                    <?php endwhile; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($adminSection === "reports"): ?>
            <section class="dashboard-section admin-management-section" id="admin-reports">
                <div class="section-heading section-heading-compact">
                    <div><span class="section-eyebrow">COMMUNITY SAFETY</span><h2>Item reports</h2></div>
                </div>
                <?php if ($adminReportsResult->num_rows > 0): ?>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Item</th><th>Reported by</th><th>Reason</th><th>Status</th><th>Update</th></tr></thead>
                            <tbody>
                            <?php while ($adminReport = $adminReportsResult->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo dashboardEscape($adminReport["title"]); ?></td>
                                    <td><?php echo dashboardEscape($adminReport["reporter_name"]); ?></td>
                                    <td><?php echo dashboardEscape($adminReport["reason"]); ?></td>
                                    <td><span class="status-badge status-<?php echo dashboardStatusClass($adminReport["status"]); ?>"><?php echo dashboardEscape(ucfirst($adminReport["status"])); ?></span></td>
                                    <td>
                                        <form method="POST" class="admin-inline-form">
                                            <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
                                            <input type="hidden" name="admin_action" value="update_report">
                                            <input type="hidden" name="target_id" value="<?php echo (int) $adminReport["id"]; ?>">
                                            <select name="report_status" aria-label="Report status for <?php echo dashboardEscape($adminReport["title"]); ?>">
                                                <?php foreach (array("open", "reviewed", "resolved") as $reportStatus): ?>
                                                    <option value="<?php echo $reportStatus; ?>"<?php echo $adminReport["status"] === $reportStatus ? " selected" : ""; ?>><?php echo ucfirst($reportStatus); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="admin-empty">There are no item reports to review.</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <footer class="dashboard-footer">
                <span>&copy; <?php echo date("Y"); ?> ShareBuddy Administration</span>
                <span>Changes are recorded in the admin activity log.</span>
            </footer>
        </main>
    </div>
</body>
</html>
