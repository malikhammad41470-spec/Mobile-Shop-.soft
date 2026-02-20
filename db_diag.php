<?php
require_once 'config.php';
$res = mysqli_query($conn, "SHOW TABLES");
echo "Tables in database:\n";
while($row = mysqli_fetch_row($res)) {
    echo "- " . $row[0] . "\n";
}

$tables = ['sales', 'sale_items', 'products', 'categories', 'imei_tracking'];
foreach($tables as $table) {
    echo "\nColumns in $table:\n";
    $res = mysqli_query($conn, "DESCRIBE $table");
    if($res) {
        while($row = mysqli_fetch_assoc($res)) {
            echo "  " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    } else {
        echo "  MISSING TABLE\n";
    }
}
?>
