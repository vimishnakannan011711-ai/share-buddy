<?php
/*
 * Dashboard map:
 * 1. Confirm the signed-in account and load its database role.
 * 2. Process admin-only form actions.
 * 3. Show the admin dashboard when role is "admin".
 * 4. Otherwise load and show the student dashboard.
 */
session_start();

// Only signed-in users can access either dashboard.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "Connection.php";

// Read the role from the database, not from a form or URL parameter.
$userId = (int) $_SESSION["user_id"];
$userStmt = $conn->prepare("SELECT full_name, role, account_status FROM users WHERE id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$currentUser = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$currentUser || $currentUser["account_status"] !== "active") {
    $_SESSION = array();
    session_destroy();
    header("Location: login.php");
    exit;
}

$_SESSION["full_name"] = $currentUser["full_name"];
$_SESSION["role"] = $currentUser["role"];
$isAdmin = $currentUser["role"] === "admin";
$fullName = trim($currentUser["full_name"]);

// Shared helpers used by both dashboard views.
function dashboardEscape($value)
{
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

function dashboardPostString($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : "";
}

function dashboardIsValidDate($value)
{
    if (!preg_match("/^\\d{4}-\\d{2}-\\d{2}$/", $value)) {
        return false;
    }

    $parts = explode("-", $value);
    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function dashboardStatusClass($status)
{
    $statusClasses = array(
        "pending" => "pending",
        "approved" => "approved",
        "active" => "active",
        "returned" => "returned",
        "rejected" => "rejected",
        "overdue" => "overdue",
        "available" => "available",
        "borrowed" => "borrowed",
        "inactive" => "inactive"
    );

    return isset($statusClasses[$status]) ? $statusClasses[$status] : "inactive";
}

if (!isset($_SESSION["dashboard_csrf_token"])) {
    $csrfStrong = false;
    $csrfBytes = openssl_random_pseudo_bytes(32, $csrfStrong);
    if ($csrfBytes === false || !$csrfStrong) {
        http_response_code(500);
        die("Unable to create a secure dashboard token.");
    }
    $_SESSION["dashboard_csrf_token"] = bin2hex($csrfBytes);
}

// Show a one-time message after an admin form is submitted.
if (isset($_SESSION["dashboard_message"])) {
    $dashboardMessage = $_SESSION["dashboard_message"];
    unset($_SESSION["dashboard_message"]);
} else {
    $dashboardMessage = "";
}

$adminSections = array("overview", "users", "items", "requests", "categories", "reports");
$adminSection = isset($_GET["section"]) && is_string($_GET["section"])
    ? $_GET["section"]
    : "overview";
if (!in_array($adminSection, $adminSections, true)) {
    $adminSection = "overview";
}

// Admin forms are handled here so students cannot perform admin actions.
if ($isAdmin && $_SERVER["REQUEST_METHOD"] === "POST") {
    $postedToken = dashboardPostString("csrf_token");
    if (!isset($_SESSION["dashboard_csrf_token"])
        || !hash_equals($_SESSION["dashboard_csrf_token"], $postedToken)) {
        http_response_code(403);
        die("Invalid dashboard request token.");
    }

    $action = dashboardPostString("admin_action");
    $targetId = (int) dashboardPostString("target_id");
    $successMessage = "";

    // Update a student's account status.
    if ($action === "update_user_status") {
        $status = dashboardPostString("account_status");
        if ($targetId <= 0 || !in_array($status, array("active", "suspended"), true)) {
            $dashboardMessage = "Choose a valid user and account status.";
        } else {
            $stmt = $conn->prepare(
                "UPDATE users SET account_status = ? WHERE id = ? AND role = 'student'"
            );
            $stmt->bind_param("si", $status, $targetId);
            $stmt->execute();
            $stmt->close();
            $successMessage = "Student account status updated.";
        }
    // Create admin accounts only through an authenticated admin session.
    } elseif ($action === "create_admin") {
        $adminName = trim(dashboardPostString("admin_name"));
        $adminEmail = trim(dashboardPostString("admin_email"));
        $adminPassword = dashboardPostString("admin_password");
        $confirmAdminPassword = dashboardPostString("confirm_admin_password");

        if ($adminName === "" || $adminEmail === "" || $adminPassword === "") {
            $dashboardMessage = "Complete all fields to create an administrator.";
        } elseif (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $dashboardMessage = "Enter a valid administrator email address.";
        } elseif ($adminPassword !== $confirmAdminPassword) {
            $dashboardMessage = "Administrator passwords do not match.";
        } elseif (strlen($adminPassword) < 8) {
            $dashboardMessage = "Administrator passwords must be at least 8 characters.";
        } else {
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->bind_param("s", $adminEmail);
            $checkStmt->execute();
            $checkStmt->store_result();
            $emailExists = $checkStmt->num_rows > 0;
            $checkStmt->close();

            if ($emailExists) {
                $dashboardMessage = "An account with that email already exists.";
            } else {
                $adminPasswordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
                $createStmt = $conn->prepare(
                    "INSERT INTO users (full_name, email, password_hash, role, account_status)
                    VALUES (?, ?, ?, 'admin', 'active')"
                );
                $createStmt->bind_param("sss", $adminName, $adminEmail, $adminPasswordHash);
                if ($createStmt->execute()) {
                    $targetId = (int) $createStmt->insert_id;
                    $successMessage = "Administrator account created.";
                } else {
                    $dashboardMessage = "Administrator account could not be created.";
                }
                $createStmt->close();
            }
        }
    // Moderate a listing and control its availability.
    } elseif ($action === "update_item") {
        $moderation = dashboardPostString("moderation_status");
        $availability = dashboardPostString("availability_status");
        $reason = trim(dashboardPostString("moderation_reason"));
        if ($targetId <= 0
            || !in_array($moderation, array("pending", "approved", "rejected"), true)
            || !in_array($availability, array("available", "borrowed", "inactive"), true)) {
            $dashboardMessage = "Choose valid listing and moderation statuses.";
        } else {
            $stmt = $conn->prepare(
                "UPDATE items SET moderation_status = ?, availability_status = ?, moderation_reason = ? WHERE id = ?"
            );
            $stmt->bind_param("sssi", $moderation, $availability, $reason, $targetId);
            $stmt->execute();
            $stmt->close();
            $successMessage = "Item listing updated.";
        }
    // Update a request and keep the item's availability in sync.
    } elseif ($action === "update_request") {
        $status = dashboardPostString("request_status");
        $allowedStatuses = array("pending", "approved", "rejected", "active", "returned", "overdue");
        if ($targetId <= 0 || !in_array($status, $allowedStatuses, true)) {
            $dashboardMessage = "Choose a valid borrowing request status.";
        } else {
            $requestStmt = $conn->prepare("SELECT item_id FROM borrow_requests WHERE id = ?");
            $requestStmt->bind_param("i", $targetId);
            $requestStmt->execute();
            $request = $requestStmt->get_result()->fetch_assoc();
            $requestStmt->close();

            if (!$request) {
                $dashboardMessage = "That borrowing request could not be found.";
            } else {
                $itemId = (int) $request["item_id"];
                $conn->begin_transaction();
                $stmt = $conn->prepare(
                    "UPDATE borrow_requests
                    SET status = ?,
                        actual_return_date = IF(? = 'returned', CURDATE(), actual_return_date)
                    WHERE id = ?"
                );
                $stmt->bind_param("ssi", $status, $status, $targetId);
                $stmt->execute();
                $stmt->close();

                if (in_array($status, array("approved", "active", "overdue"), true)) {
                    $itemStmt = $conn->prepare(
                        "UPDATE items SET availability_status = 'borrowed' WHERE id = ?"
                    );
                    $itemStmt->bind_param("i", $itemId);
                    $itemStmt->execute();
                    $itemStmt->close();
                } elseif (in_array($status, array("returned", "rejected"), true)) {
                    $otherStmt = $conn->prepare(
                        "SELECT COUNT(*) AS total FROM borrow_requests
                        WHERE item_id = ? AND id <> ?
                        AND status IN ('approved', 'active', 'overdue')"
                    );
                    $otherStmt->bind_param("ii", $itemId, $targetId);
                    $otherStmt->execute();
                    $otherRequests = $otherStmt->get_result()->fetch_assoc();
                    $otherStmt->close();

                    if ((int) $otherRequests["total"] === 0) {
                        $itemStmt = $conn->prepare(
                            "UPDATE items SET availability_status = 'available' WHERE id = ?"
                        );
                        $itemStmt->bind_param("i", $itemId);
                        $itemStmt->execute();
                        $itemStmt->close();
                    }
                }

                $conn->commit();
                $successMessage = "Borrowing request status updated.";
            }
        }
    // Review reports and manage item categories.
    } elseif ($action === "update_report") {
        $status = dashboardPostString("report_status");
        if ($targetId <= 0 || !in_array($status, array("open", "reviewed", "resolved"), true)) {
            $dashboardMessage = "Choose a valid report status.";
        } else {
            $stmt = $conn->prepare("UPDATE reports SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $targetId);
            $stmt->execute();
            $stmt->close();
            $successMessage = "Report status updated.";
        }
    } elseif ($action === "add_category") {
        $categoryName = trim(dashboardPostString("category_name"));
        if ($categoryName === "" || strlen($categoryName) > 100) {
            $dashboardMessage = "Enter a category name up to 100 characters long.";
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $categoryName);
            if ($stmt->execute()) {
                $successMessage = "Category added.";
            } else {
                $dashboardMessage = "That category already exists or could not be added.";
            }
            $stmt->close();
        }
    } elseif ($action === "update_category") {
        $categoryName = trim(dashboardPostString("category_name"));
        if ($targetId <= 0 || $categoryName === "" || strlen($categoryName) > 100) {
            $dashboardMessage = "Enter a valid category name up to 100 characters long.";
        } else {
            $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $categoryName, $targetId);
            if ($stmt->execute()) {
                $successMessage = "Category updated.";
            } else {
                $dashboardMessage = "That category name already exists or could not be saved.";
            }
            $stmt->close();
        }
    } elseif ($action === "delete_category") {
        if ($targetId <= 0) {
            $dashboardMessage = "Choose a valid category.";
        } else {
            $checkStmt = $conn->prepare("SELECT COUNT(*) AS total FROM items WHERE category_id = ?");
            $checkStmt->bind_param("i", $targetId);
            $checkStmt->execute();
            $categoryUse = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ((int) $categoryUse["total"] > 0) {
                $dashboardMessage = "Categories with listed items cannot be deleted.";
            } else {
                $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->bind_param("i", $targetId);
                $stmt->execute();
                $stmt->close();
                $successMessage = "Category deleted.";
            }
        }
    }

    if ($successMessage !== "") {
        $activityAction = $action;
        $activityTypes = array(
            "update_user_status" => "user",
            "create_admin" => "user",
            "update_item" => "item",
            "update_request" => "borrow_request",
            "update_report" => "report",
            "add_category" => "category",
            "update_category" => "category",
            "delete_category" => "category"
        );
        $activityTarget = isset($activityTypes[$action]) ? $activityTypes[$action] : "unknown";
        $activityStmt = $conn->prepare(
            "INSERT INTO admin_activity (admin_id, action, target_type, target_id, details)
            VALUES (?, ?, ?, ?, ?)"
        );
        $activityStmt->bind_param(
            "issis",
            $userId,
            $activityAction,
            $activityTarget,
            $targetId,
            $successMessage
        );
        $activityStmt->execute();
        $activityStmt->close();
        $dashboardMessage = $successMessage;
    }

    $_SESSION["dashboard_message"] = $dashboardMessage;
    $adminActionSections = array(
        "update_user_status" => "users",
        "create_admin" => "users",
        "update_item" => "items",
        "update_request" => "requests",
        "update_report" => "reports",
        "add_category" => "categories",
        "update_category" => "categories",
        "delete_category" => "categories"
    );
    $redirectSection = isset($adminActionSections[$action])
        ? $adminActionSections[$action]
        : "overview";
    header("Location: index.php?section=" . $redirectSection . "#admin-" . $redirectSection);
    exit;
}

// Students can request available items directly from their dashboard.
if (!$isAdmin && $_SERVER["REQUEST_METHOD"] === "POST") {
    $postedToken = dashboardPostString("csrf_token");
    if (!isset($_SESSION["dashboard_csrf_token"])
        || !hash_equals($_SESSION["dashboard_csrf_token"], $postedToken)) {
        http_response_code(403);
        die("Invalid dashboard request token.");
    }

    $message = "";
    $action = dashboardPostString("student_action");
    $itemId = (int) dashboardPostString("item_id");
    $borrowDate = dashboardPostString("borrow_date");
    $returnDate = dashboardPostString("return_date");
    $todayDate = date("Y-m-d");

    if ($action !== "request_item" || $itemId <= 0) {
        $message = "That item request is not valid.";
    } elseif (!dashboardIsValidDate($borrowDate)
        || !dashboardIsValidDate($returnDate)
        || $borrowDate < $todayDate
        || $returnDate < $borrowDate) {
        $message = "Choose valid borrowing dates. The return date must be on or after the borrow date.";
    } else {
        $conn->begin_transaction();

        $itemStmt = $conn->prepare(
            "SELECT id, owner_id, title FROM items
            WHERE id = ? AND owner_id <> ?
                AND moderation_status = 'approved'
                AND availability_status = 'available'
            FOR UPDATE"
        );
        $itemStmt->bind_param("ii", $itemId, $userId);
        $itemStmt->execute();
        $item = $itemStmt->get_result()->fetch_assoc();
        $itemStmt->close();

        if (!$item) {
            $conn->rollback();
            $message = "That item is no longer available to request.";
        } else {
            $conflictStmt = $conn->prepare(
                "SELECT COUNT(*) AS total FROM borrow_requests
                WHERE item_id = ?
                    AND status IN ('pending', 'approved', 'active', 'overdue')
                    AND borrow_date <= ?
                    AND return_date >= ?"
            );
            $conflictStmt->bind_param("iss", $itemId, $returnDate, $borrowDate);
            $conflictStmt->execute();
            $conflict = $conflictStmt->get_result()->fetch_assoc();
            $conflictStmt->close();

            if ((int) $conflict["total"] > 0) {
                $conn->rollback();
                $message = "Those dates overlap an existing request for this item. Please choose different dates.";
            } else {
                $requestStmt = $conn->prepare(
                    "INSERT INTO borrow_requests
                    (item_id, borrower_id, borrow_date, return_date, status)
                    VALUES (?, ?, ?, ?, 'pending')"
                );
                $requestStmt->bind_param("iiss", $itemId, $userId, $borrowDate, $returnDate);

                if ($requestStmt->execute()) {
                    $requestId = (int) $requestStmt->insert_id;
                    $requestStmt->close();

                    $notificationMessage = substr($fullName, 0, 60)
                        . " requested to borrow "
                        . substr($item["title"], 0, 140)
                        . ".";
                    $notificationStmt = $conn->prepare(
                        "INSERT INTO notifications (user_id, request_id, message)
                        VALUES (?, ?, ?)"
                    );
                    $ownerId = (int) $item["owner_id"];
                    $notificationStmt->bind_param(
                        "iis",
                        $ownerId,
                        $requestId,
                        $notificationMessage
                    );

                    if ($notificationStmt->execute()) {
                        $conn->commit();
                        $message = "Your request was sent to the item owner.";
                    } else {
                        $conn->rollback();
                        $message = "Your request could not be sent. Please try again.";
                    }
                    $notificationStmt->close();
                } else {
                    $requestStmt->close();
                    $conn->rollback();
                    $message = "Your request could not be sent. Please try again.";
                }
            }
        }
    }

    $_SESSION["dashboard_message"] = $message;
    header("Location: index.php?section=discover#discover");
    exit;
}

// Admin dashboard: load management data and render the admin view.
if ($isAdmin) {
    if ($adminSection === "overview") {
        $adminStatsSql = "SELECT
            (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
            (SELECT COUNT(*) FROM items WHERE moderation_status = 'pending') AS pending_items,
            (SELECT COUNT(*) FROM borrow_requests WHERE status = 'pending') AS pending_requests,
            (SELECT COUNT(*) FROM reports WHERE status = 'open') AS open_reports";
        $adminStats = $conn->query($adminStatsSql)->fetch_assoc();
    } elseif ($adminSection === "users") {
        $adminUsersResult = $conn->query(
            "SELECT id, full_name, email, account_status, created_at
            FROM users WHERE role = 'student'
            ORDER BY created_at DESC"
        );
    } elseif ($adminSection === "items") {
        $adminItemsResult = $conn->query(
            "SELECT i.id, i.title, i.moderation_status, i.availability_status,
                i.moderation_reason, c.name AS category_name, u.full_name AS owner_name
            FROM items i
            INNER JOIN categories c ON c.id = i.category_id
            INNER JOIN users u ON u.id = i.owner_id
            ORDER BY (i.moderation_status = 'pending') DESC, i.created_at DESC"
        );
    } elseif ($adminSection === "requests") {
        $adminRequestsResult = $conn->query(
            "SELECT br.id, br.status, br.borrow_date, br.return_date,
                i.title, borrower.full_name AS borrower_name, owner.full_name AS owner_name
            FROM borrow_requests br
            INNER JOIN items i ON i.id = br.item_id
            INNER JOIN users borrower ON borrower.id = br.borrower_id
            INNER JOIN users owner ON owner.id = i.owner_id
            ORDER BY (br.status = 'pending') DESC, br.updated_at DESC"
        );
    } elseif ($adminSection === "categories") {
        $adminCategoriesResult = $conn->query(
            "SELECT c.id, c.name, COUNT(i.id) AS item_count
            FROM categories c
            LEFT JOIN items i ON i.category_id = c.id
            GROUP BY c.id, c.name ORDER BY c.name"
        );
    } elseif ($adminSection === "reports") {
        $adminReportsResult = $conn->query(
            "SELECT r.id, r.reason, r.details, r.status, r.created_at,
                i.title, u.full_name AS reporter_name
            FROM reports r
            INNER JOIN items i ON i.id = r.item_id
            INNER JOIN users u ON u.id = r.reporter_id
            ORDER BY (r.status = 'open') DESC, r.created_at DESC"
        );
    }

    $today = date("l, F j");
    $adminSectionHeadings = array(
        "overview" => "Your administration overview",
        "users" => "Manage community accounts",
        "items" => "Review item listings",
        "requests" => "Borrowing requests",
        "categories" => "Manage categories",
        "reports" => "Community reports"
    );
    $adminSectionIntros = array(
        "overview" => "A clear view of the ShareBuddy community and what needs attention.",
        "users" => "Manage student access and create trusted administrator accounts.",
        "items" => "Review listings and keep item availability up to date.",
        "requests" => "Track borrowing activity and update request statuses.",
        "categories" => "Keep item discovery organized for students.",
        "reports" => "Review community reports and record their resolution."
    );
    $adminSectionHeading = $adminSectionHeadings[$adminSection];
    $adminSectionIntro = $adminSectionIntros[$adminSection];
    include __DIR__ . "/views/admin-dashboard.php";
    exit;
}

// Student dashboard: load personal activity and available items.
$firstName = explode(" ", $fullName);
$firstName = $firstName[0];
$hour = (int) date("G");
$greeting = $hour < 12 ? "Good morning" : ($hour < 18 ? "Good afternoon" : "Good evening");
$searchTerm = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$categoryFilter = isset($_GET["category"]) ? (int) $_GET["category"] : 0;
$activeSection = isset($_GET["section"]) && is_string($_GET["section"])
    ? $_GET["section"]
    : "overview";
$dashboardSections = array("overview", "discover", "borrowing", "listings");
if (!in_array($activeSection, $dashboardSections, true)) {
    $activeSection = "overview";
}
$sectionHeadings = array(
    "overview" => "Your ShareBuddy overview",
    "discover" => "Discover items",
    "borrowing" => "My borrowing",
    "listings" => "My listings"
);
$sectionIntros = array(
    "overview" => "A little sharing goes a long way. Here's your campus, at a glance.",
    "discover" => "Find useful things shared by students around you.",
    "borrowing" => "Keep track of the items you've asked to borrow.",
    "listings" => "Track your approved borrowings and the items you've shared."
);
$sectionHeading = $sectionHeadings[$activeSection];
$sectionIntro = $sectionIntros[$activeSection];
$today = date("l, F j");
$todayDate = date("Y-m-d");
$defaultReturnDate = date("Y-m-d", strtotime("+7 days"));

$statsSql = "SELECT
    (SELECT COUNT(*) FROM items
        WHERE moderation_status = 'approved'
        AND availability_status = 'available'
        AND owner_id <> ?) AS available_items,
    (SELECT COUNT(*) FROM borrow_requests
        WHERE borrower_id = ? AND status = 'pending') AS pending_requests,
    (SELECT COUNT(*) FROM borrow_requests
        WHERE borrower_id = ? AND status IN ('approved', 'active', 'overdue')) AS current_loans,
    (SELECT COUNT(*) FROM items
        WHERE owner_id = ?) AS my_listings";
$statsStmt = $conn->prepare($statsSql);
$statsStmt->bind_param("iiii", $userId, $userId, $userId, $userId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

$categoriesSql = "SELECT c.id, c.name, COUNT(i.id) AS item_count
    FROM categories c
    LEFT JOIN items i
        ON i.category_id = c.id
        AND i.moderation_status = 'approved'
        AND i.availability_status = 'available'
        AND i.owner_id <> ?
    GROUP BY c.id, c.name
    ORDER BY c.name";
$categoriesStmt = $conn->prepare($categoriesSql);
$categoriesStmt->bind_param("i", $userId);
$categoriesStmt->execute();
$categoriesResult = $categoriesStmt->get_result();
$categories = array();
while ($category = $categoriesResult->fetch_assoc()) {
    $categories[] = $category;
}
$categoriesStmt->close();

$itemsSql = "SELECT i.id, i.title, i.description, i.condition_status,
        i.image, i.created_at, c.name AS category_name, u.full_name AS owner_name
    FROM items i
    INNER JOIN categories c ON c.id = i.category_id
    INNER JOIN users u ON u.id = i.owner_id
    WHERE i.moderation_status = 'approved'
        AND i.availability_status = 'available'
        AND i.owner_id <> ?
        AND (? = '' OR i.title LIKE CONCAT('%', ?, '%')
            OR i.description LIKE CONCAT('%', ?, '%')
            OR c.name LIKE CONCAT('%', ?, '%'))
        AND (? = 0 OR i.category_id = ?)
    ORDER BY i.created_at DESC
    LIMIT 6";
$itemsStmt = $conn->prepare($itemsSql);
$itemsStmt->bind_param(
    "issssii",
    $userId,
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $searchTerm,
    $categoryFilter,
    $categoryFilter
);
$itemsStmt->execute();
$itemsResult = $itemsStmt->get_result();
$items = array();
while ($item = $itemsResult->fetch_assoc()) {
    $items[] = $item;
}
$itemsStmt->close();

$requestsSql = "SELECT br.id, br.status, br.borrow_date, br.return_date,
        br.updated_at, i.title, u.full_name AS owner_name
    FROM borrow_requests br
    INNER JOIN items i ON i.id = br.item_id
    INNER JOIN users u ON u.id = i.owner_id
    WHERE br.borrower_id = ?
    ORDER BY (br.status IN ('approved', 'active', 'overdue')) DESC, br.updated_at DESC";
$requestsStmt = $conn->prepare($requestsSql);
$requestsStmt->bind_param("i", $userId);
$requestsStmt->execute();
$requestsResult = $requestsStmt->get_result();
$requests = array();
while ($request = $requestsResult->fetch_assoc()) {
    $requests[] = $request;
}
$requestsStmt->close();

$borrowedItems = array();
foreach ($requests as $request) {
    if (in_array($request["status"], array("approved", "active", "overdue"), true)) {
        $borrowedItems[] = $request;
    }
}

$listingsSql = "SELECT i.id, i.title, i.availability_status,
        i.moderation_status, c.name AS category_name
    FROM items i
    INNER JOIN categories c ON c.id = i.category_id
    WHERE i.owner_id = ?
    ORDER BY i.created_at DESC";
$listingsStmt = $conn->prepare($listingsSql);
$listingsStmt->bind_param("i", $userId);
$listingsStmt->execute();
$listingsResult = $listingsStmt->get_result();
$myListings = array();
while ($listing = $listingsResult->fetch_assoc()) {
    $myListings[] = $listing;
}
$listingsStmt->close();

include __DIR__ . "/views/student-dashboard.php";