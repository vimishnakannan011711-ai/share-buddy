<?php
$itemCategoriesResult = $conn->query("SELECT id, name FROM categories ORDER BY name");
if (!$itemCategoriesResult) {
    error_log("Unable to load categories for admin item listing: " . $conn->error);
    http_response_code(500);
    die("Unable to load item categories.");
}
?>
<form method="POST" action="list-item.php" enctype="multipart/form-data" class="admin-list-item-form">
    <div class="admin-list-item-heading">
        <span class="section-eyebrow">ADD TO THE CAMPUS LIBRARY</span>
        <h2>List a borrowable item</h2>
        <p>New items are published as approved and available. Students can request them from Discover.</p>
    </div>
    <input type="hidden" name="csrf_token" value="<?php echo dashboardEscape($_SESSION["dashboard_csrf_token"]); ?>">
    <label>
        Item name
        <input type="text" name="item_title" maxlength="150" placeholder="e.g. Scientific calculator" required>
    </label>
    <label>
        Category
        <select name="category_id" required<?php echo $itemCategoriesResult->num_rows === 0 ? " disabled" : ""; ?>>
            <option value="">Choose a category</option>
            <?php while ($itemCategory = $itemCategoriesResult->fetch_assoc()): ?>
                <option value="<?php echo (int) $itemCategory["id"]; ?>"><?php echo dashboardEscape($itemCategory["name"]); ?></option>
            <?php endwhile; ?>
        </select>
    </label>
    <label>
        Item condition
        <select name="condition_status" required>
            <option value="new">New</option>
            <option value="good" selected>Good</option>
            <option value="fair">Fair</option>
            <option value="poor">Poor</option>
        </select>
    </label>
    <label>
        Estimated value <span>(optional)</span>
        <input type="number" name="estimated_value" min="0" max="99999999.99" step="0.01" placeholder="0.00">
    </label>
    <label class="admin-list-item-wide">
        Description
        <textarea name="item_description" maxlength="60000" rows="4" placeholder="Describe the item and any borrowing details students should know." required></textarea>
    </label>
    <div class="admin-list-item-wide admin-upload-field">
        <span class="admin-upload-label">Item image <span>(optional)</span></span>
        <label class="admin-image-dropzone" id="admin-image-dropzone" for="admin-item-image">
            <span class="admin-image-upload-icon" aria-hidden="true">&#8593;</span>
            <span class="admin-image-upload-copy">
                <strong>Choose an image or drag it here</strong>
                <small>JPEG, PNG, or GIF &middot; Up to 2 MB</small>
            </span>
            <span class="admin-image-filename" id="admin-image-filename">No image selected</span>
            <input id="admin-item-image" type="file" name="item_image" accept="image/jpeg,image/png,image/gif" aria-label="Choose an image to upload">
        </label>
    </div>
    <?php if ($itemCategoriesResult->num_rows === 0): ?>
        <p class="admin-list-item-note">Create a category in the Categories tab before listing an item.</p>
    <?php endif; ?>
    <button type="submit"<?php echo $itemCategoriesResult->num_rows === 0 ? " disabled" : ""; ?>>Publish item</button>
</form>
<script>
(function () {
    var input = document.getElementById("admin-item-image");
    var dropzone = document.getElementById("admin-image-dropzone");
    var filename = document.getElementById("admin-image-filename");

    input.addEventListener("change", function () {
        if (input.files && input.files.length > 0) {
            filename.textContent = input.files[0].name;
            dropzone.classList.add("is-selected");
        } else {
            filename.textContent = "No image selected";
            dropzone.classList.remove("is-selected");
        }
    });
})();
</script>
