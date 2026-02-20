<?php
require_once 'config.php';
$res = mysqli_query($conn, "SELECT u.username, u.role, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id");
while ($row = mysqli_fetch_assoc($res)) {
    echo $row['username'] . " | Role: " . $row['role'] . " | RoleName: " . $row['role_name'] . "\n";
}
?>