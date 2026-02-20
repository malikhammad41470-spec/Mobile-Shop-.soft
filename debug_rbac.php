<?php
require_once 'config.php';

$tables = ['roles', 'permissions', 'role_permissions', 'users'];
$status = [];

foreach ($tables as $t) {
    $q = mysqli_query($conn, "SHOW TABLES LIKE '$t'");
    if (mysqli_num_rows($q) > 0) {
        $count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM $t"))[0];
        $status[$t] = "Exists ($count rows)";
    } else {
        $status[$t] = "MISSING";
    }
}

// Check admin user role
$admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE username='admin'"));
if ($admin) {
    if (isset($admin['role_id'])) {
        $status['admin_user'] = "Found (Role ID: " . $admin['role_id'] . ")";
    } else {
        $status['admin_user'] = "Found (Role ID: NULL)";
    }
} else {
    $status['admin_user'] = "Not Found";
}

echo json_encode($status, JSON_PRETTY_PRINT);
?>