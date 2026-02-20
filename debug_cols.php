<?php
require_once('config.php');

function show_columns($table)
{
    global $conn;
    echo "<h3>Table: $table</h3><ul>";
    $q = mysqli_query($conn, "SHOW COLUMNS FROM $table");
    while ($r = mysqli_fetch_assoc($q)) {
        echo "<li>" . $r['Field'] . " (" . $r['Type'] . ")</li>";
    }
    echo "</ul>";
}

show_columns('repairs');
show_columns('products');
?>