<?php
require_once('config.php');
$q = mysqli_query($conn, 'SELECT * FROM suppliers');
$rows = [];
while ($r = mysqli_fetch_assoc($q))
    $rows[] = $r;
echo json_encode($rows);
?>