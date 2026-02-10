<?php
session_start();
include "config/db.php";

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
?>
<?php include "includes/header.php"; ?>

<h2 class="mb-4"> Welcome, <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>!</h2>

<div class="row mb-4">
    <div class="col-md-12">
        <a href="articles/add.php" class="btn btn-primary btn-lg">
             Write a New Article
        </a>
        <a href="articles/list.php" class="btn btn-outline-secondary btn-lg">
            View All Articles
        </a>
    </div>
</div>

<hr>

<h3 class="mb-4"> Latest Articles</h3>

<?php
$result = mysqli_query($conn, "
    SELECT articles.*, users.name, users.id as user_id
    FROM articles 
    JOIN users ON articles.user_id = users.id
    ORDER BY articles.created_at DESC
    LIMIT 6
");

if (mysqli_num_rows($result) > 0):
?>
    <div class="row">
        <?php while ($article = mysqli_fetch_assoc($result)): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 shadow-sm article-card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <a href="articles/edit.php?id=<?php echo $article['id']; ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($article['title']); ?>
                            </a>
                        </h5>
                        <p class="card-text text-muted">
                            <?php echo htmlspecialchars(substr($article['content'], 0, 120)) . "..."; ?>
                        </p>
                    </div>
                    <div class="card-footer bg-light">
                        <small class="text-muted d-block mb-2">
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
                        <small class="text-muted"> <?php echo $count['total']; ?> comments</small>
                    </div>
                    <div class="card-footer bg-light border-top">
                        <a href="articles/view.php?id=<?php echo $article['id']; ?>" class="btn btn-sm btn-info w-100">
                             View & Discuss
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">
        <p>No articles published yet.</p>
        <a href="articles/add.php" class="btn btn-primary">Start writing your first article</a>
    </div>
<?php endif; ?>

<?php include "includes/footer.php"; ?>
</html>
