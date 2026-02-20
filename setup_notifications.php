<?php
require_once 'config.php';

echo "<h1>Setting up Notifications System</h1><pre>";

// 1. Create Notifications Table
$sql = "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message VARCHAR(255) NOT NULL,
    type VARCHAR(50) DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "✅ Notifications table created successfully.\n";
} else {
    echo "❌ Error creating table: " . mysqli_error($conn) . "\n";
}

// 2. Add some sample notifications
$check = mysqli_query($conn, "SELECT COUNT(*) FROM notifications");
$count = mysqli_fetch_row($check)[0];

if ($count == 0) {
    echo "📝 Adding sample notifications...\n";
    $samples = [
        ['System initialized', 'info'],
        ['Welcome to Malik Mobile Software', 'success'],
        ['Remember to update your stock', 'warning']
    ];

    foreach ($samples as $s) {
        $msg = $s[0];
        $type = $s[1];
        mysqli_query($conn, "INSERT INTO notifications (message, type) VALUES ('$msg', '$type')");
        echo "   + Added: $msg\n";
    }
}

echo "\n✅ Setup Complete!</pre>";
?>