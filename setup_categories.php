<?php
require_once 'config.php';

echo "<h1>Category Setup</h1>";
echo "<pre>";

// Check if categories table exists
$check = mysqli_query($conn, "SHOW TABLES LIKE 'categories'");
if (mysqli_num_rows($check) == 0) {
    echo "❌ Categories table does not exist\n";
    echo "Creating table...\n";
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE
    )");
    echo "✅ Table created\n\n";
} else {
    echo "✅ Categories table exists\n\n";
}

// Add sample categories
echo "--- Adding Sample Categories ---\n";
$sample_categories = [
    'Smartphones',
    'Feature Phones',
    'Tablets',
    'Accessories',
    'Chargers & Cables',
    'Cases & Covers',
    'Screen Protectors',
    'Power Banks',
    'Headphones & Earbuds',
    'Smart Watches'
];

foreach ($sample_categories as $cat) {
    $check = mysqli_query($conn, "SELECT id FROM categories WHERE name='$cat'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO categories (name) VALUES ('$cat')");
        echo "✅ Added: $cat\n";
    } else {
        echo "⏭️  Already exists: $cat\n";
    }
}

echo "\n=== SETUP COMPLETE ===\n";
$total = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM categories"))[0];
echo "Total categories: $total\n";
echo "\nYou can now manage categories at:\n";
echo "http://localhost/mobile_shop_software/index.php?panel=categories\n";
echo "</pre>";
?>