<?php
include "../config/db.php";
include "../includes/auth_check.php";

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $user_id = $_SESSION['user_id'];

    // Validation
    if (empty($title) || empty($content)) {
        $error = "Title and content are required.";
    } elseif (strlen($title) < 5) {
        $error = "Title must be at least 5 characters long.";
    } elseif (strlen($content) < 20) {
        $error = "Content must be at least 20 characters long.";
    } else {
        // Use prepared statement to insert article
        $stmt = $conn->prepare("INSERT INTO articles (user_id, title, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $title, $content);

        if ($stmt->execute()) {
            $success = "Article published successfully!";
            // Clear form
            $title = "";
            $content = "";
        } else {
            $error = "Error publishing article. Please try again.";
        }
        $stmt->close();
    }
}
?>
<?php include "../includes/header.php"; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h2 class="mb-4"> Add New Article</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="title" class="form-label">Article Title</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($title ?? ''); ?>" placeholder="Enter article title" required>
                        <small class="text-muted">Minimum 5 characters</small>
                    </div>

                    <div class="mb-3">
                        <label for="content" class="form-label">Article Content</label>
                        <textarea class="form-control" id="content" name="content" rows="8" placeholder="Write your article content here..." required><?php echo htmlspecialchars($content ?? ''); ?></textarea>
                        <small class="text-muted">Minimum 20 characters</small>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="list.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Publish Article</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
