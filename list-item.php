<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "Connection.php";

$userId = (int) $_SESSION["user_id"];
$userStmt = $conn->prepare(
    "SELECT role, account_status FROM users WHERE id = ?"
);

if (!$userStmt) {
    error_log("Unable to check item listing permissions: " . $conn->error);
    http_response_code(500);
    die("Unable to verify administrator access.");
}

$userStmt->bind_param("i", $userId);
if (!$userStmt->execute()) {
    error_log("Unable to load item listing account: " . $userStmt->error);
    $userStmt->close();
    http_response_code(500);
    die("Unable to verify administrator access.");
}
$currentUser = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$currentUser || $currentUser["account_status"] !== "active") {
    $_SESSION = array();
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($currentUser["role"] !== "admin") {
    http_response_code(403);
    die("Only administrators can list items for the campus library.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php?section=items");
    exit;
}

$postedToken = isset($_POST["csrf_token"]) && is_string($_POST["csrf_token"])
    ? $_POST["csrf_token"]
    : "";
if (!isset($_SESSION["dashboard_csrf_token"])
    || !hash_equals($_SESSION["dashboard_csrf_token"], $postedToken)) {
    http_response_code(403);
    die("Invalid dashboard request token.");
}

$readPostString = function ($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : "";
};
$redirectWithMessage = function ($message) {
    $_SESSION["dashboard_message"] = $message;
    header("Location: index.php?section=items#admin-items");
    exit;
};

$title = $readPostString("item_title");
$description = $readPostString("item_description");
$categoryInput = isset($_POST["category_id"]) && is_string($_POST["category_id"])
    ? $_POST["category_id"]
    : "";
$categoryId = ctype_digit($categoryInput) ? (int) $categoryInput : 0;
$condition = $readPostString("condition_status");
$estimatedValue = $readPostString("estimated_value");
$imagePath = "";
$imageTempPath = "";
$imageExtension = "";
$validConditions = array("new", "good", "fair", "poor");

if ($title === "" || strlen($title) > 150) {
    $redirectWithMessage("Enter an item title up to 150 characters long.");
}
if ($description === "" || strlen($description) > 60000) {
    $redirectWithMessage("Enter an item description up to 60,000 characters long.");
}
if ($categoryId <= 0) {
    $redirectWithMessage("Choose a category for this item.");
}
if (!in_array($condition, $validConditions, true)) {
    $redirectWithMessage("Choose a valid item condition.");
}
if ($estimatedValue !== "" && !preg_match("/^\\d{1,8}(?:\\.\\d{1,2})?$/", $estimatedValue)) {
    $redirectWithMessage("Enter an estimated value of 99,999,999.99 or less, with up to 2 decimal places.");
}

if (isset($_FILES["item_image"]) && is_array($_FILES["item_image"])) {
    $uploadedFile = $_FILES["item_image"];
    $uploadError = isset($uploadedFile["error"]) ? $uploadedFile["error"] : UPLOAD_ERR_NO_FILE;

    if ($uploadError !== UPLOAD_ERR_NO_FILE && $uploadError !== UPLOAD_ERR_OK) {
        $redirectWithMessage("The image upload failed. Please try a smaller image.");
    } elseif ($uploadError === UPLOAD_ERR_OK) {
        $imageTempPath = isset($uploadedFile["tmp_name"]) && is_string($uploadedFile["tmp_name"])
            ? $uploadedFile["tmp_name"]
            : "";

        if ($imageTempPath === "" || !is_uploaded_file($imageTempPath)) {
            $redirectWithMessage("The uploaded image could not be verified.");
        }

        $imageSize = filesize($imageTempPath);
        if ($imageSize === false || $imageSize <= 0 || $imageSize > 2 * 1024 * 1024) {
            $redirectWithMessage("Choose an image smaller than 2 MB.");
        }

        if (!function_exists("finfo_open")) {
            error_log("PHP Fileinfo is required to validate item image uploads.");
            $redirectWithMessage("Image uploads are temporarily unavailable.");
        }

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($fileInfo === false) {
            error_log("Unable to initialize Fileinfo for item image upload.");
            $redirectWithMessage("Image uploads are temporarily unavailable.");
        }
        $detectedMime = finfo_file($fileInfo, $imageTempPath);
        finfo_close($fileInfo);

        $imageInfo = getimagesize($imageTempPath);
        $allowedImageTypes = array(
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/gif" => "gif"
        );

        if ($detectedMime === false
            || !isset($allowedImageTypes[$detectedMime])
            || !is_array($imageInfo)
            || !isset($imageInfo["mime"])
            || $imageInfo["mime"] !== $detectedMime) {
            $redirectWithMessage("Upload a valid JPEG, PNG, or GIF image.");
        }

        $imageExtension = $allowedImageTypes[$detectedMime];
    }
}

$conn->begin_transaction();
$categoryStmt = $conn->prepare("SELECT id FROM categories WHERE id = ? FOR UPDATE");
if (!$categoryStmt) {
    $conn->rollback();
    error_log("Unable to prepare item category check: " . $conn->error);
    $redirectWithMessage("The item could not be listed. Please try again.");
}

$categoryStmt->bind_param("i", $categoryId);
$categoryExecuted = $categoryStmt->execute();
$categoryResult = $categoryExecuted ? $categoryStmt->get_result() : false;
$categoryExists = $categoryResult && $categoryResult->num_rows > 0;
$categoryStmtError = $categoryStmt->error;
$categoryStmt->close();

if (!$categoryExecuted) {
    $conn->rollback();
    error_log("Unable to check item category: " . $categoryStmtError);
    $redirectWithMessage("The item could not be listed. Please try again.");
}

if (!$categoryExists) {
    $conn->rollback();
    $redirectWithMessage("That item category does not exist. Choose a valid category.");
}

$uploadedImageAbsolutePath = "";
$removeUploadedImage = function () use (&$uploadedImageAbsolutePath) {
    if ($uploadedImageAbsolutePath !== ""
        && is_file($uploadedImageAbsolutePath)
        && !unlink($uploadedImageAbsolutePath)) {
        error_log("Unable to remove failed item image upload: " . $uploadedImageAbsolutePath);
    }
};

if ($imageTempPath !== "") {
    $imageDirectory = __DIR__ . DIRECTORY_SEPARATOR . "uploads"
        . DIRECTORY_SEPARATOR . "items";

    if (!is_dir($imageDirectory)
        && !mkdir($imageDirectory, 0755, true)
        && !is_dir($imageDirectory)) {
        $conn->rollback();
        error_log("Unable to create item image upload directory: " . $imageDirectory);
        $redirectWithMessage("The image could not be saved. Please contact the site administrator.");
    }
    if (!is_writable($imageDirectory)) {
        $conn->rollback();
        error_log("Item image upload directory is not writable: " . $imageDirectory);
        $redirectWithMessage("The image could not be saved. Please contact the site administrator.");
    }

    $randomBytes = openssl_random_pseudo_bytes(16, $randomIsStrong);
    if ($randomBytes === false || !$randomIsStrong) {
        $conn->rollback();
        error_log("Unable to create a secure item image filename.");
        $redirectWithMessage("The image could not be saved. Please try again.");
    }

    $imageFilename = bin2hex($randomBytes) . "." . $imageExtension;
    $uploadedImageAbsolutePath = $imageDirectory . DIRECTORY_SEPARATOR . $imageFilename;
    if (!move_uploaded_file($imageTempPath, $uploadedImageAbsolutePath)) {
        $uploadedImageAbsolutePath = "";
        $conn->rollback();
        error_log("Unable to move uploaded item image into storage.");
        $redirectWithMessage("The image could not be saved. Please try again.");
    }

    $imagePath = "uploads/items/" . $imageFilename;
}

$createItemStmt = $conn->prepare(
    "INSERT INTO items
    (owner_id, category_id, title, description, condition_status, image,
        estimated_value, availability_status, moderation_status)
    VALUES (?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), 'available', 'approved')"
);

if (!$createItemStmt) {
    $conn->rollback();
    $removeUploadedImage();
    error_log("Unable to prepare admin item listing: " . $conn->error);
    $redirectWithMessage("The item could not be listed. Please try again.");
}

$createItemStmt->bind_param(
    "iisssss",
    $userId,
    $categoryId,
    $title,
    $description,
    $condition,
    $imagePath,
    $estimatedValue
);

if (!$createItemStmt->execute()) {
    error_log("Unable to save admin item listing: " . $createItemStmt->error);
    $createItemStmt->close();
    $conn->rollback();
    $removeUploadedImage();
    $redirectWithMessage("The item could not be listed. Please try again.");
}

$itemId = (int) $createItemStmt->insert_id;
$createItemStmt->close();

$activityAction = "create_item";
$activityType = "item";
$activityDetails = "Listed item for students to borrow.";
$activityStmt = $conn->prepare(
    "INSERT INTO admin_activity (admin_id, action, target_type, target_id, details)
    VALUES (?, ?, ?, ?, ?)"
);

if (!$activityStmt) {
    error_log("Unable to prepare item listing activity log: " . $conn->error);
    $conn->rollback();
    $removeUploadedImage();
    $redirectWithMessage("The item could not be listed. Please try again.");
}

$activityStmt->bind_param(
    "issis",
    $userId,
    $activityAction,
    $activityType,
    $itemId,
    $activityDetails
);

if (!$activityStmt->execute()) {
    error_log("Unable to record admin item listing: " . $activityStmt->error);
    $activityStmt->close();
    $conn->rollback();
    $removeUploadedImage();
    $redirectWithMessage("The item could not be listed. Please try again.");
}

$activityStmt->close();
if (!$conn->commit()) {
    error_log("Unable to commit admin item listing: " . $conn->error);
    $conn->rollback();
    $removeUploadedImage();
    $redirectWithMessage("The item could not be listed. Please try again.");
}
$redirectWithMessage("Item listed and available for students to borrow.");
