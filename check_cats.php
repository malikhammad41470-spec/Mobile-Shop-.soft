<?php
include 'config.php';
$q = mysqli_query($conn, "SELECT * FROM expense_categories");
echo "Count: " . mysqli_num_rows($q) . "\n";
while ($r = mysqli_fetch_assoc($q)) {
    print_r($r);
}
?>