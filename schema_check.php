<?php
require_once 'config.php';
$res = mysqli_query($conn, "DESCRIBE sales");
while ($row = mysqli_fetch_assoc($res)) {
    echo $row['Field'] . " | " . $row['Null'] . " | " . $row['Default'] . "\n";
}
echo "\nDESCRIBE sale_items:\n";
$res = mysqli_query($conn, "DESCRIBE sale_items");
while ($row = mysqli_fetch_assoc($res)) {
    echo $row['Field'] . " | " . $row['Null'] . " | " . $row['Default'] . "\n";
}
?>