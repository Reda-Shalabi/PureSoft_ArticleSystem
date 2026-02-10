<?php
/**
 * Database Migration Script
 * Adds role column and creates comment/reply tables
 */

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "article_system";

// Create connection
$conn = mysqli_connect($servername, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "<div style='font-family: Arial; margin: 20px; padding: 20px; background: #f5f5f5;'>";
echo "<h2>Database Migration Tool</h2>";
echo "<hr>";

// Step 1: Check if role column exists
echo "<h3>Step 1: Checking users table...</h3>";
$result = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role'");
if (mysqli_num_rows($result) == 0) {
    echo "<p>❌ Role column not found. Adding it...</p>";
    
    $alter_sql = "ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user'";
    if (mysqli_query($conn, $alter_sql)) {
        echo "<p style='color: green;'>✅ Role column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error adding role column: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Role column already exists.</p>";
}

// Step 2: Create comments table if not exists
echo "<h3>Step 2: Checking comments table...</h3>";
$comments_exists = mysqli_query($conn, "SHOW TABLES LIKE 'comments'");
if (mysqli_num_rows($comments_exists) == 0) {
    echo "<p>❌ Comments table not found. Creating it...</p>";
    
    $comments_sql = "CREATE TABLE comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT NOT NULL,
        comment_text LONGTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    if (mysqli_query($conn, $comments_sql)) {
        echo "<p style='color: green;'>✅ Comments table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating comments table: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Comments table already exists.</p>";
}

// Step 3: Create replies table if not exists
echo "<h3>Step 3: Checking replies table...</h3>";
$replies_exists = mysqli_query($conn, "SHOW TABLES LIKE 'replies'");
if (mysqli_num_rows($replies_exists) == 0) {
    echo "<p>❌ Replies table not found. Creating it...</p>";
    
    $replies_sql = "CREATE TABLE replies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        comment_id INT NOT NULL,
        user_id INT NOT NULL,
        reply_text LONGTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    if (mysqli_query($conn, $replies_sql)) {
        echo "<p style='color: green;'>✅ Replies table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating replies table: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ Replies table already exists.</p>";
}

// Step 4: Summary
echo "<h3>Step 4: Migration Summary</h3>";

// Count tables
$tables = mysqli_query($conn, "SHOW TABLES");
$table_count = mysqli_num_rows($tables);

// Get users with role
$users_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users");
$users_data = mysqli_fetch_assoc($users_result);

// Get comments count
$comments_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM comments");
$comments_data = mysqli_fetch_assoc($comments_result);

// Get replies count
$replies_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM replies");
$replies_data = mysqli_fetch_assoc($replies_result);

echo "<p><strong>Database Status:</strong></p>";
echo "<ul>";
echo "<li>Tables: " . $table_count . "</li>";
echo "<li>Users: " . $users_data['count'] . "</li>";
echo "<li>Comments: " . $comments_data['count'] . "</li>";
echo "<li>Replies: " . $replies_data['count'] . "</li>";
echo "</ul>";

echo "<hr>";
echo "<p style='color: green; font-weight: bold;'>✅ Migration Complete!</p>";
echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Return to Home</a></p>";
echo "</div>";

mysqli_close($conn);
?>
