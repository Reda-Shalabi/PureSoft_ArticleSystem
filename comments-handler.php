<?php
include "../config/db.php";
include "../includes/auth_check.php";

header('Content-Type: application/json');

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'add_comment') {
        $article_id = isset($_POST['article_id']) ? (int)$_POST['article_id'] : 0;
        $comment_text = isset($_POST['comment_text']) ? trim($_POST['comment_text']) : '';
        $parent_comment_id = isset($_POST['parent_comment_id']) ? (int)$_POST['parent_comment_id'] : null;
        $user_id = $_SESSION['user_id'];

        if (!$comment_text) {
            echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
            exit;
        }

        if (strlen($comment_text) < 2) {
            echo json_encode(['success' => false, 'message' => 'Comment must be at least 2 characters']);
            exit;
        }

        // Verify article exists
        $stmt = $conn->prepare("SELECT id FROM articles WHERE id = ?");
        $stmt->bind_param("i", $article_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows == 0) {
            echo json_encode(['success' => false, 'message' => 'Article not found']);
            exit;
        }
        $stmt->close();

        // If replying to a comment, verify parent comment exists
        if ($parent_comment_id) {
            $stmt = $conn->prepare("SELECT article_id FROM comments WHERE id = ?");
            $stmt->bind_param("i", $parent_comment_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 0) {
                echo json_encode(['success' => false, 'message' => 'Parent comment not found']);
                exit;
            }
            $stmt->close();
        }

        // Insert comment with parent_comment_id (null if top-level)
        if ($parent_comment_id) {
            $stmt = $conn->prepare("INSERT INTO comments (article_id, user_id, parent_comment_id, comment_text) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiis", $article_id, $user_id, $parent_comment_id, $comment_text);
        } else {
            $stmt = $conn->prepare("INSERT INTO comments (article_id, user_id, comment_text) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $article_id, $user_id, $comment_text);
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Comment added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding comment']);
        }
        $stmt->close();
    }
    
    elseif ($action == 'add_reply') {
        $comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
        $reply_text = isset($_POST['reply_text']) ? trim($_POST['reply_text']) : '';
        $user_id = $_SESSION['user_id'];

        if (!$reply_text) {
            echo json_encode(['success' => false, 'message' => 'Reply cannot be empty']);
            exit;
        }

        if (strlen($reply_text) < 2) {
            echo json_encode(['success' => false, 'message' => 'Reply must be at least 2 characters']);
            exit;
        }

        // Get comment and verify article owner
        $stmt = $conn->prepare("
            SELECT c.article_id, a.user_id 
            FROM comments c 
            JOIN articles a ON c.article_id = a.id 
            WHERE c.id = ?
        ");
        $stmt->bind_param("i", $comment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $comment = $result->fetch_assoc();
        $stmt->close();

        if (!$comment) {
            echo json_encode(['success' => false, 'message' => 'Comment not found']);
            exit;
        }

        // Verify user is article owner
        if ($comment['user_id'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'Only article owner can reply']);
            exit;
        }

        // Insert reply
        $stmt = $conn->prepare("INSERT INTO replies (comment_id, user_id, reply_text) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $comment_id, $user_id, $reply_text);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Reply added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding reply']);
        }
        $stmt->close();
    }

    elseif ($action == 'delete_comment') {
        $comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
        $user_id = $_SESSION['user_id'];

        // Get comment and verify ownership
        $stmt = $conn->prepare("SELECT user_id FROM comments WHERE id = ?");
        $stmt->bind_param("i", $comment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $comment = $result->fetch_assoc();
        $stmt->close();

        if (!$comment) {
            echo json_encode(['success' => false, 'message' => 'Comment not found']);
            exit;
        }

        if ($comment['user_id'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'You can only delete your own comments']);
            exit;
        }

        // Delete comment and its replies
        $stmt = $conn->prepare("DELETE FROM comments WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $comment_id, $user_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Comment deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting comment']);
        }
        $stmt->close();
    }

    elseif ($action == 'delete_reply') {
        $reply_id = isset($_POST['reply_id']) ? (int)$_POST['reply_id'] : 0;
        $user_id = $_SESSION['user_id'];

        // Get reply and verify ownership
        $stmt = $conn->prepare("
            SELECT r.user_id, c.article_id, a.user_id as article_owner
            FROM replies r
            JOIN comments c ON r.comment_id = c.id
            JOIN articles a ON c.article_id = a.id
            WHERE r.id = ?
        ");
        $stmt->bind_param("i", $reply_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $reply = $result->fetch_assoc();
        $stmt->close();

        if (!$reply) {
            echo json_encode(['success' => false, 'message' => 'Reply not found']);
            exit;
        }

        // Verify user is reply author or article owner
        if ($reply['user_id'] != $user_id && $reply['article_owner'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'You cannot delete this reply']);
            exit;
        }

        // Delete reply
        $stmt = $conn->prepare("DELETE FROM replies WHERE id = ?");
        $stmt->bind_param("i", $reply_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Reply deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting reply']);
        }
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

mysqli_close($conn);
?>
