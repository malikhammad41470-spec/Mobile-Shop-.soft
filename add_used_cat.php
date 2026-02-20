<?php
require_once 'config.php';
$check = mysqli_query($conn, "SELECT id FROM categories WHERE name='Used Mobiles'");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($conn, "INSERT INTO categories (name) VALUES ('Used Mobiles')");
    echo "Category 'Used Mobiles' created.\n";
} else {
    echo "Category 'Used Mobiles' already exists.\n";
}
?>