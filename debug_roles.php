<?php
require_once('config.php');
$res = mysqli_query($conn, "SELECT * FROM roles");
while ($r = mysqli_fetch_assoc($res)) {
    echo "ID: " . $r['id'] . " - Name: " . $r['name'] . "\n";
}
?>