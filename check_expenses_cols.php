<?php
require_once('config.php');
$res = mysqli_query($conn, "SHOW COLUMNS FROM expenses");
echo "Column List for 'expenses' table:\n";
while ($row = mysqli_fetch_assoc($res)) {
    echo $row['Field'] . " (" . $row['Type'] . ")\n";
}
?>