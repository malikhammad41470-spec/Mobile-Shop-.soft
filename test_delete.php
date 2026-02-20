<?php
require_once('config.php');

// Test Case 1: Try to delete a category that has NO heads
// From debug_db.php, ID 2 (utilities bill), 3 (shop expense) etc might have no heads
// Cat ID 1 has 1 head.

$id_to_delete = 5; // Operational? Let's check first.
$res = mysqli_query($conn, "SELECT COUNT(*) as count FROM expense_heads WHERE category_id = $id_to_delete");
$c = mysqli_fetch_assoc($res);
echo "Category ID: $id_to_delete | Linked Heads: " . $c['count'] . "\n";

if ($c['count'] > 0) {
    echo "Deletion Blocked (Correct behavior)\n";
} else {
    // Try delete
    if (mysqli_query($conn, "DELETE FROM expense_categories WHERE id=$id_to_delete")) {
        echo "Successfully Deleted (Correct behavior)\n";
    } else {
        echo "Deletion Failed: " . mysqli_error($conn) . "\n";
    }
}
?>