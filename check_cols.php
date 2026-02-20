<?php
require_once('config.php');
$res = mysqli_query($conn, "SHOW COLUMNS FROM expense_categories");
while ($row = mysqli_fetch_assoc($res)) {
    print_r($row);
}
?>