<?php
require_once 'config.php';

// 1. Create Tables
$queries = [
    "CREATE TABLE IF NOT EXISTS roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE,
        description TEXT
    )",
    "CREATE TABLE IF NOT EXISTS permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(50) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        description TEXT
    )",
    "CREATE TABLE IF NOT EXISTS role_permissions (
        role_id INT NOT NULL,
        permission_id INT NOT NULL,
        PRIMARY KEY (role_id, permission_id),
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
        FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
    )"
];

foreach ($queries as $sql) {
    if (!mysqli_query($conn, $sql)) {
        die("Error creating tables: " . mysqli_error($conn));
    }
}

// 2. Insert Default Roles
$roles = [
    ['Admin', 'Full access to all features'],
    ['Staff', 'Limited access to sales and inventory']
];

foreach ($roles as $r) {
    $check = mysqli_query($conn, "SELECT id FROM roles WHERE name = '{$r[0]}'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO roles (name, description) VALUES ('{$r[0]}', '{$r[1]}')");
    }
}

// 3. Insert Default Permissions
$permissions = [
    'view_dashboard' => 'View Dashboard',
    'manage_products' => 'Add/Edit/Delete Products',
    'manage_purchases' => 'Manage Purchases',
    'manage_sales' => 'Process Sales',
    'manage_repairs' => 'Manage Repairs',
    'manage_vendors' => 'Manage Vendors',
    'manage_customers' => 'Manage Customers',
    'manage_users' => 'Manage Users & Roles'
];

foreach ($permissions as $slug => $name) {
    $check = mysqli_query($conn, "SELECT id FROM permissions WHERE slug = '$slug'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO permissions (slug, name) VALUES ('$slug', '$name')");
    }
}

// 4. Assign Permissions
$admin_role = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM roles WHERE name='Admin'"));
$staff_role = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM roles WHERE name='Staff'"));

$all_perms = mysqli_query($conn, "SELECT id, slug FROM permissions");
while ($p = mysqli_fetch_assoc($all_perms)) {
    // Admin gets everything
    mysqli_query($conn, "INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES ({$admin_role['id']}, {$p['id']})");

    // Staff gets limited
    if (in_array($p['slug'], ['view_dashboard', 'manage_sales', 'manage_customers'])) {
        mysqli_query($conn, "INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES ({$staff_role['id']}, {$p['id']})");
    }
}

// 5. Update Users Table
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role_id'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN role_id INT DEFAULT NULL");
    mysqli_query($conn, "ALTER TABLE users ADD FOREIGN KEY (role_id) REFERENCES roles(id)");

    // Migrate existing users
    mysqli_query($conn, "UPDATE users SET role_id = {$admin_role['id']} WHERE role = 'admin'");
    mysqli_query($conn, "UPDATE users SET role_id = {$staff_role['id']} WHERE role = 'staff'");
}

echo "RBAC Migration Completed Successfully!";
?>