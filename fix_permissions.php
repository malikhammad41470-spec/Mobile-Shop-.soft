<?php
require_once('config.php');

// 1. Get Permission ID for 'manage_users'
$p_q = mysqli_query($conn, "SELECT id FROM permissions WHERE slug='manage_users'");
if (mysqli_num_rows($p_q) == 0) {
    mysqli_query($conn, "INSERT INTO permissions (slug, name) VALUES ('manage_users', 'Manage Users & Roles')");
    $perm_id = mysqli_insert_id($conn);
    echo "Created 'manage_users' permission (ID: $perm_id)<br>";
} else {
    $perm_id = mysqli_fetch_assoc($p_q)['id'];
    echo "Found 'manage_users' permission (ID: $perm_id)<br>";
}

// 2. Get Admin Role ID (assuming 'admin' or ID 1)
$r_q = mysqli_query($conn, "SELECT id FROM roles WHERE name='admin' OR name='Master Admin'");
while ($row = mysqli_fetch_assoc($r_q)) {
    $role_id = $row['id'];

    // 3. Assign Permission to Role
    $rp_q = mysqli_query($conn, "SELECT * FROM role_permissions WHERE role_id=$role_id AND permission_id=$perm_id");
    if (mysqli_num_rows($rp_q) == 0) {
        mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($role_id, $perm_id)");
        echo "Assigned 'manage_users' to Role ID $role_id<br>";
    } else {
        echo "Role ID $role_id already has 'manage_users'<br>";
    }
}

echo "<h3>Done. Please LOGOUT and LOGIN again to refresh permissions.</h3>";
?>