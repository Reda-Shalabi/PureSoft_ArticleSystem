<?php
include "../config/db.php";
include "../includes/auth_check.php";

$article_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify ownership before allowing delete
if ($article_id > 0) {
    $stmt = $conn->prepare("SELECT user_id FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $article = $result->fetch_assoc();
    $stmt->close();

    if ($article && $article['user_id'] == $_SESSION['user_id']) {
        $stmt = $conn->prepare("DELETE FROM articles WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $article_id, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: list.php");
exit();
?>
