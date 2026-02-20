<?php
require_once('config.php');

function get_columns($table)
{
    global $conn;
    $q = mysqli_query($conn, "SHOW COLUMNS FROM $table");
    if (!$q)
        return ["Error: " . mysqli_error($conn)];
    $cols = [];
    while ($r = mysqli_fetch_assoc($q)) {
        $cols[] = $r['Field'] . " (" . $r['Type'] . ")";
    }
    return $cols;
}

echo "<h3>Users Table Columns:</h3>";
echo "<pre>" . print_r(get_columns('users'), true) . "</pre>";

echo "<h3>Roles Table Columns:</h3>";
echo "<pre>" . print_r(get_columns('roles'), true) . "</pre>";

// Also fetch one user row to see sample data
echo "<h3>Sample User Row:</h3>";
$res = mysqli_query($conn, "SELECT * FROM users LIMIT 1");
if ($res) {
    echo "<pre>" . print_r(mysqli_fetch_assoc($res), true) . "</pre>";
}
?>