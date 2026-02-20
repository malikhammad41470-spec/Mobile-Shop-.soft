<?php
require_once 'config.php';
$res = mysqli_query($conn, "SELECT name FROM categories");
echo "Categories:\n";
while ($row = mysqli_fetch_row($res)) {
    echo "- " . $row[0] . "\n";
}
?>