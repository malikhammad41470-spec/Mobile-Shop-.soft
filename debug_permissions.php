<?php
require_once('config.php');
checkLogin();

echo "<h1>Permission Debug</h1>";
echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>Username: " . $_SESSION['username'] . "</p>";
echo "<p>Role: " . $_SESSION['role'] . "</p>";
echo "<p>Role Name: " . $_SESSION['role_name'] . "</p>";

echo "<h2>Permissions List:</h2>";
if (isset($_SESSION['permissions'])) {
    echo "<ul>";
    foreach ($_SESSION['permissions'] as $perm) {
        echo "<li>" . htmlspecialchars($perm) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color:red;'>No permissions found in session.</p>";
}

echo "<h2>Check Specific:</h2>";
$check = 'manage_users';
if (hasPermission($check)) {
    echo "<p style='color:green;'>HAS PERMISSION: $check</p>";
} else {
    echo "<p style='color:red;'>MISSING PERMISSION: $check</p>";
}
?>
