<?php
include "../config/db.php";
include "../includes/auth_check.php";

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    die("<div class='alert alert-danger mt-5' style='margin: 20px;'>Access Denied: Admin only</div>");
}

$success = "";
$error = "";

// Handle role change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'change_role') {
        $user_id = (int)$_POST['user_id'];
        $new_role = isset($_POST['role']) ? $_POST['role'] : 'user';

        if (!in_array($new_role, ['user', 'admin'])) {
            $error = "Invalid role";
        } else {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param("si", $new_role, $user_id);
            if ($stmt->execute()) {
                $success = "User role updated successfully!";
            } else {
                $error = "Error updating role";
            }
            $stmt->close();
        }
    }
}

// Fetch all users with their article and comment counts
//استخدمنا الLEFT JOIN عشان نجيب كل اليوزرات حتى اللي ما عندهمش مقالات او تعليقات
$users_query = "
    SELECT 
        users.id, 
        users.name, 
        users.email, 
        users.role,
        users.created_at,
        COUNT(DISTINCT articles.id) as article_count,
        COUNT(DISTINCT comments.id) as comment_count
    FROM users
    LEFT JOIN articles ON users.id = articles.user_id
    LEFT JOIN comments ON users.id = comments.user_id
    GROUP BY users.id
    ORDER BY users.created_at DESC
";
$users_result = mysqli_query($conn, $users_query);
?>
<?php include "../includes/header.php"; ?>

<div class="container mt-4">
    <h2 class="mb-4">👥 User Management (Admin)</h2>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Current Role</th>
                            <th>Articles</th>
                            <th>Comments</th>
                            <th>Joined</th>
                            <th>Change Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-info ms-1">(You)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php if ($user['role'] == 'admin'): ?>
                                        <span class="badge bg-danger">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">User</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $user['article_count']; ?></td>
                                <td><?php echo $user['comment_count']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="change_role">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <select name="role" class="form-select form-select-sm" 
                                            onchange="this.form.submit()"
                                            <?php echo ($user['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                            <option value="user" <?php echo ($user['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-4 p-3 bg-light rounded">
        <h6>📊 Statistics</h6>
        <?php
        $stats = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT 
                COUNT(*) as total_users,
                SUM(CASE WHEN role='admin' THEN 1 ELSE 0 END) as admin_count,
                SUM(CASE WHEN role='user' THEN 1 ELSE 0 END) as user_count,
                (SELECT COUNT(*) FROM articles) as total_articles,
                (SELECT COUNT(*) FROM comments) as total_comments
            FROM users
        "));
        ?>
        <p class="mb-2"><strong>Total Users:</strong> <?php echo $stats['total_users']; ?></p>
        <p class="mb-2"><strong>Admins:</strong> <?php echo $stats['admin_count']; ?></p>
        <p class="mb-2"><strong>Regular Users:</strong> <?php echo $stats['user_count']; ?></p>
        <p class="mb-2"><strong>Total Articles:</strong> <?php echo $stats['total_articles']; ?></p>
        <p class="mb-0"><strong>Total Comments:</strong> <?php echo $stats['total_comments']; ?></p>
    </div>

    <a href="/Task1_Puresoft/article_system/" class="btn btn-secondary btn-sm mt-3">← Back to Dashboard</a>
</div>

<?php include "../includes/footer.php"; ?>
