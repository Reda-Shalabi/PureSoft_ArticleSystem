<?php
include "../config/db.php";
include "../includes/auth_check.php";

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: list.php");
    exit();
}

$article_id = (int)$_GET['id'];

// Fetch article
$stmt = $conn->prepare("
    SELECT articles.*, users.name, users.id as author_id
    FROM articles 
    JOIN users ON articles.user_id = users.id
    WHERE articles.id = ?
");
$stmt->bind_param("i", $article_id);
$stmt->execute();
$result = $stmt->get_result();
$article = $result->fetch_assoc();
$stmt->close();

if (!$article) {
    header("Location: list.php");
    exit();
}

// Check if user is article owner
$is_owner = ($article['author_id'] == $_SESSION['user_id']);

// Function to recursively display nested comments
function displayComments($conn, $article_id, $parent_comment_id = null, $level = 0, $current_user_id = 0, $article_author_id = 0) {
    if ($parent_comment_id) {
        $stmt = $conn->prepare("
            SELECT comments.*, users.name
            FROM comments
            JOIN users ON comments.user_id = users.id
            WHERE comments.article_id = ? AND comments.parent_comment_id = ?
            ORDER BY comments.created_at ASC
        ");
        $stmt->bind_param("ii", $article_id, $parent_comment_id);
    } else {
        $stmt = $conn->prepare("
            SELECT comments.*, users.name
            FROM comments
            JOIN users ON comments.user_id = users.id
            WHERE comments.article_id = ? AND comments.parent_comment_id IS NULL
            ORDER BY comments.created_at ASC
        ");
        $stmt->bind_param("i", $article_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    
    $margin_class = "ms-" . min($level * 2, 5);
    
    while ($comment = $result->fetch_assoc()):
        $is_comment_owner = ($comment['user_id'] == $current_user_id);
    ?>
        <div class="card mb-3 <?php echo $margin_class; ?>" style="border-left: 4px solid <?php echo ($level == 0) ? '#007bff' : '#6c757d'; ?>;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <strong><?php echo htmlspecialchars($comment['name']); ?></strong>
                        <?php if ($comment['user_id'] == $article_author_id): ?>
                            <span class="badge bg-info ms-2">Author</span>
                        <?php endif; ?>
                        <br>
                        <small class="text-muted">
                            <?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?>
                        </small>
                    </div>
                    <?php if ($is_comment_owner): ?>
                        <button class="btn btn-sm btn-outline-danger delete-comment" 
                            data-comment-id="<?php echo $comment['id']; ?>">
                            🗑️
                        </button>
                    <?php endif; ?>
                </div>

                <p class="mb-3"><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>

                <!-- Reply Form (Any user can reply) -->
                <form class="replyForm mt-2 mb-3" data-comment-id="<?php echo $comment['id']; ?>">
                    <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                    <input type="hidden" name="article_id" value="<?php echo $article_id; ?>">
                    <input type="hidden" name="parent_comment_id" value="<?php echo $comment['id']; ?>">
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control comment-reply-text" 
                            placeholder="Reply to this comment..." required>
                        <button class="btn btn-outline-primary" type="submit">Reply</button>
                    </div>
                </form>

                <!-- Nested Replies (Recursive) -->
                <?php displayComments($conn, $article_id, $comment['id'], $level + 1, $current_user_id, $article_author_id); ?>
            </div>
        </div>
    <?php 
    endwhile;
}
?>

<?php include "../includes/header.php"; ?>

<div class="row">
    <div class="col-lg-8">
        <!-- Article -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h1 class="card-title mb-3"><?php echo htmlspecialchars($article['title']); ?></h1>
                
                <div class="article-meta mb-4 pb-3 border-bottom">
                    <small class="text-muted">
                        <strong><?php echo htmlspecialchars($article['name']); ?></strong><br>
                         <?php echo date('F d, Y', strtotime($article['created_at'])); ?>
                        <?php if ($article['created_at'] != $article['updated_at']): ?>
                            <br> Updated: <?php echo date('F d, Y', strtotime($article['updated_at'])); ?>
                        <?php endif; ?>
                    </small>
                </div>

                <div class="article-content">
                    <?php echo nl2br(htmlspecialchars($article['content'])); ?>
                </div>

                <?php if ($is_owner): ?>
                    <div class="mt-4 pt-3 border-top">
                        <a href="edit.php?id=<?php echo $article['id']; ?>" class="btn btn-primary btn-sm">
                             Edit Article
                        </a>
                        <form method="POST" action="list.php" style="display: inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this article?')">
                                🗑️ Delete Article
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Comments Section -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0"> Comments & Discussion</h5>
            </div>
            <div class="card-body"> 
                <!-- Add Comment Form -->
                <div class="mb-4 pb-4 border-bottom">
                    <h6 class="mb-3">Add Your Comment</h6>
                    <form id="commentForm">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <div class="mb-2">
                            <textarea id="commentText" class="form-control" rows="3" 
                                placeholder="Share your thoughts..." required></textarea>
                            <small class="text-muted">Minimum 2 characters</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
                    </form>
                </div>

                <!-- Comments List (Recursive/Nested) -->
                <div id="commentsContainer">
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM comments WHERE article_id = ? AND parent_comment_id IS NULL");
                    $stmt->bind_param("i", $article_id);
                    $stmt->execute();
                    $count_result = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    
                    if ($count_result['total'] > 0):
                        displayComments($conn, $article_id, null, 0, $_SESSION['user_id'], $article['author_id']);
                    else:
                    ?>
                        <p class="text-muted text-center">No comments yet. Be the first to comment!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="card-title"> Article Info</h6>
                <p class="mb-2">
                    <strong>👤 Author:</strong> <?php echo htmlspecialchars($article['name']); ?>
                </p>
                <p class="mb-2">
                    <strong>Published:</strong> <?php echo date('F d, Y', strtotime($article['created_at'])); ?>
                </p>
                <?php
                $stmt = $conn->prepare("SELECT COUNT(*) as total FROM comments WHERE article_id = ?");
                $stmt->bind_param("i", $article_id);
                $stmt->execute();
                $count = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                ?>
                <p class="mb-0">
                    <strong> Comments:</strong> <?php echo $count['total']; ?>
                </p>
            </div>
        </div>

        <a href="list.php" class="btn btn-outline-secondary btn-sm w-100 mt-3">
            ← Back to Articles
        </a>
    </div>
</div>

<script>
// Post top-level comment
document.getElementById('commentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const commentText = document.getElementById('commentText').value;
    const articleId = this.querySelector('input[name="article_id"]').value;
    
    const formData = new FormData();
    formData.append('article_id', articleId);
    formData.append('comment_text', commentText);
    
    fetch('comments-handler.php?action=add_comment', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('✅ Comment added! Refresh to see it.');
            location.reload();
        } else {
            alert('❌ Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Error: ' + error);
    });
});

// Post nested replies
document.addEventListener('submit', function(e) {
    if (e.target.classList.contains('replyForm')) {
        e.preventDefault();
        
        const replyText = e.target.querySelector('.comment-reply-text').value;
        const parentCommentId = e.target.querySelector('input[name="comment_id"]').value;
        const articleId = e.target.querySelector('input[name="article_id"]').value;
        
        const formData = new FormData();
        formData.append('article_id', articleId);
        formData.append('comment_text', replyText);
        formData.append('parent_comment_id', parentCommentId);
        
        fetch('comments-handler.php?action=add_comment', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('✅ Reply added! Refresh to see it.');
                location.reload();
            } else {
                alert('❌ Error: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error: ' + error);
        });
    }
});

// Delete comment
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('delete-comment')) {
        if (confirm('❓ Delete this comment and all its replies?')) {
            const commentId = e.target.getAttribute('data-comment-id');
            
            const formData = new FormData();
            formData.append('comment_id', commentId);
            
            fetch('comments-handler.php?action=delete_comment', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Comment deleted!');
                    location.reload();
                } else {
                    alert('❌ Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            });
        }
    }
});
</script>

<?php include "../includes/footer.php"; ?>
