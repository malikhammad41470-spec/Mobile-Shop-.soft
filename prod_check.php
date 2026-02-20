<?php
require_once 'config.php';
$res = mysqli_query($conn, "SELECT p.name, c.name as cat FROM products p JOIN categories c ON p.category_id=c.id");
while ($row = mysqli_fetch_assoc($res)) {
    echo $row['name'] . " (" . $row['cat'] . ")\n";
}
?>