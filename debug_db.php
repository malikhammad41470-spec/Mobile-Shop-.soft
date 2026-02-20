<?php
require_once('config.php');
$q = mysqli_query($conn, "SELECT * FROM expense_categories");
if (!$q) {
    echo "Query Failed: " . mysqli_error($conn) . "\n";
} else {
    echo "Count: " . mysqli_num_rows($q) . "\n";
    while ($r = mysqli_fetch_assoc($q)) {
        echo "ID: " . $r['id'] . " | Name: " . $r['name'] . "\n";
    }
}
$q2 = mysqli_query($conn, "SELECT category_id, COUNT(*) as cnt FROM expense_heads GROUP BY category_id");
echo "\nHeads per Category ID:\n";
while ($r = mysqli_fetch_assoc($q2)) {
    echo "Cat ID: " . $r['category_id'] . " | Heads: " . $r['cnt'] . "\n";
}
?>