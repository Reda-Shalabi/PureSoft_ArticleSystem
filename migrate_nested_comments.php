<?php
/**
 * Migrate to Nested/Recursive Comments
 * Adds parent_comment_id column to comments table
 */

$servername = "localhost";
$username = "root";
$password = "";
$database = "article_system";

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "<div style='font-family: Arial; margin: 20px; padding: 20px; background: #f5f5f5;'>";
echo "<h2>🔄 Nested Comments Migration</h2>";
echo "<hr>";

// Check if parent_comment_id column exists
echo "<h3>Checking comments table...</h3>";
$result = mysqli_query($conn, "SHOW COLUMNS FROM comments LIKE 'parent_comment_id'");

if (mysqli_num_rows($result) == 0) {
    echo "<p>❌ parent_comment_id column not found. Adding it...</p>";
    
    $alter_sql = "ALTER TABLE comments ADD COLUMN parent_comment_id INT NULL, ADD FOREIGN KEY (parent_comment_id) REFERENCES comments(id) ON DELETE CASCADE";
    
    if (mysqli_query($conn, $alter_sql)) {
        echo "<p style='color: green;'>✅ parent_comment_id column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ parent_comment_id column already exists.</p>";
}

echo "<h3>Database Status</h3>";
$tables = mysqli_query($conn, "SHOW TABLES");
$table_count = mysqli_num_rows($tables);

$comments_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM comments");
$comments_data = mysqli_fetch_assoc($comments_result);

echo "<ul>";
echo "<li>Tables: " . $table_count . "</li>";
echo "<li>Comments: " . $comments_data['total'] . "</li>";
echo "</ul>";

echo "<hr>";
echo "<p style='color: green; font-weight: bold;'>✅ Migration Complete!</p>";
echo "<p><a href='articles/list.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>View Articles</a></p>";
echo "</div>";

mysqli_close($conn);
?>
