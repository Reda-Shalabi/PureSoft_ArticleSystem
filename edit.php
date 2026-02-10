<?php
include "../config/db.php";
include "../includes/auth_check.php";

$error = "";
$article = null;

if (!isset($_GET['id']) || empty($_GET['id'])) {
    $error = "Article not found.";
} else {
    $article_id = (int)$_GET['id'];
    
    // Fetch article using prepared statement
    $stmt = $conn->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $article = $result->fetch_assoc();
    $stmt->close();

    if (!$article) {
        $error = "Article not found.";
    } elseif ($article['user_id'] != $_SESSION['user_id']) {
        $error = "You can only edit your own articles.";
    }
}

$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$error && $article) {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $article_id = (int)$_POST['article_id'];

    // Validation
    if (empty($title) || empty($content)) {
        $error = "Title and content are required.";
    } elseif (strlen($title) < 5) {
        $error = "Title must be at least 5 characters long.";
    } elseif (strlen($content) < 20) {
        $error = "Content must be at least 20 characters long.";
    } else {
        // Update article using prepared statement
        $stmt = $conn->prepare("UPDATE articles SET title = ?, content = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ssii", $title, $content, $article_id, $_SESSION['user_id']);

        if ($stmt->execute()) {
            $success = "Article updated successfully!";
            // Update article variable
            $article['title'] = $title;
            $article['content'] = $content;
        } else {
            $error = "Error updating article. Please try again.";
        }
        $stmt->close();
    }
}
?>
<?php include "../includes/header.php"; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h2 class="mb-4"> Edit Article</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($article && !$error): ?>
            <div class="card shadow">
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">

                        <div class="mb-3">
                            <label for="title" class="form-label">Article Title</label>
                            <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($article['title']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Article Content</label>
                            <textarea class="form-control" id="content" name="content" rows="8" required><?php echo htmlspecialchars($article['content']); ?></textarea>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="list.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update Article</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
