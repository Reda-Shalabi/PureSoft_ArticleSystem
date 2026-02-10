<?php
include "../config/db.php";
include "../includes/auth_check.php";

$error = "";
$success = "";

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $article_id = (int)$_POST['article_id'];
    
    // Verify ownership
    $stmt = $conn->prepare("SELECT user_id FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $article = $result->fetch_assoc();
    $stmt->close();

    if ($article && $article['user_id'] == $_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM articles WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $article_id, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $success = "Article deleted successfully!";
        } else {
            $error = "Error deleting article.";
        }
        $stmt->close();
    } else {
        $error = "You can only delete your own articles.";
    }
}

// Fetch all articles with user information
$articles_query = "
    SELECT articles.*, users.name 
    FROM articles 
    JOIN users ON articles.user_id = users.id
    ORDER BY articles.created_at DESC
";
$articles_result = mysqli_query($conn, $articles_query);
?>
<?php include "../includes/header.php"; ?>

<h2 class="mb-4"> All Articles</h2>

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

<?php if (mysqli_num_rows($articles_result) > 0): ?>
    <div class="row">
        <?php while ($article = mysqli_fetch_assoc($articles_result)): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($article['title']); ?></h5>
                        <p class="card-text text-muted"><?php echo htmlspecialchars(substr($article['content'], 0, 100)) . "..."; ?></p>
                        <small class="d-block mb-3">
                             <strong><?php echo htmlspecialchars($article['name']); ?></strong><br>
                             <?php echo date('M d, Y', strtotime($article['created_at'])); ?>
                        </small>
                    </div>
                    <div class="card-footer bg-light">
                    <small class="d-block mb-2">
                         <strong><?php echo htmlspecialchars($article['name']); ?></strong>
                    </small>
                    <small class="text-muted d-block mb-2">
                        <?php echo date('M d, Y', strtotime($article['created_at'])); ?>
                    </small>
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM comments WHERE article_id = ?");
                    $stmt->bind_param("i", $article['id']);
                    $stmt->execute();
                    $count = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    ?>
                    <small class="text-muted d-block"> <?php echo $count['total']; ?> comments</small>
                </div>
                <div class="card-footer bg-light border-top d-flex gap-2">
                    <a href="view.php?id=<?php echo $article['id']; ?>" class="btn btn-sm btn-info flex-grow-1">
                         View & Comments
                    </a>
                    <a href="edit.php?id=<?php echo $article['id']; ?>" class="btn btn-sm btn-primary flex-grow-1">
                         Edit
                    </a>
                    <?php if ($article['user_id'] == $_SESSION['user_id']): ?>
                        <form method="POST" action="" style="flex-grow:1;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger w-100" onclick="return confirm('Are you sure?');">
                                 Delete
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        No articles found. <a href="add.php">Create your first article</a>
    </div>
<?php endif; ?>

<?php include "../includes/footer.php"; ?>
