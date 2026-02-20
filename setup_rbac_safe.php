<?php
require_once 'config.php';

echo "<h1>RBAC Setup - Safe Mode</h1>";
echo "<pre>";

// Step 1: Check if tables exist
$tables_needed = ['roles', 'permissions', 'role_permissions'];
$tables_exist = true;

foreach ($tables_needed as $table) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) == 0) {
        $tables_exist = false;
        echo "❌ Table '$table' does not exist\n";
    } else {
        echo "✅ Table '$table' exists\n";
    }
}

// Step 2: Create tables if needed
if (!$tables_exist) {
    echo "\n--- Creating RBAC Tables ---\n";

    $sql1 = "CREATE TABLE IF NOT EXISTS roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $sql2 = "CREATE TABLE IF NOT EXISTS permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(50) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $sql3 = "CREATE TABLE IF NOT EXISTS role_permissions (
        role_id INT NOT NULL,
        permission_id INT NOT NULL,
        PRIMARY KEY (role_id, permission_id),
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
        FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
    )";

    if (mysqli_query($conn, $sql1))
        echo "✅ Created 'roles' table\n";
    if (mysqli_query($conn, $sql2))
        echo "✅ Created 'permissions' table\n";
    if (mysqli_query($conn, $sql3))
        echo "✅ Created 'role_permissions' table\n";
}

// Step 3: Add role_id column to users if not exists
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role_id'");
if (mysqli_num_rows($check_column) == 0) {
    echo "\n--- Adding role_id to users table ---\n";
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN role_id INT DEFAULT NULL AFTER role");
    echo "✅ Added role_id column\n";
} else {
    echo "✅ role_id column already exists\n";
}

// Step 4: Insert default roles
echo "\n--- Setting up default roles ---\n";
$default_roles = [
    ['Master Admin', 'Full system access with user management'],
    ['Admin', 'Full operational access'],
    ['Staff', 'Limited access for daily operations']
];

foreach ($default_roles as $role) {
    $name = mysqli_real_escape_string($conn, $role[0]);
    $desc = mysqli_real_escape_string($conn, $role[1]);

    $check = mysqli_query($conn, "SELECT id FROM roles WHERE name='$name'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO roles (name, description) VALUES ('$name', '$desc')");
        echo "✅ Created role: $name\n";
    } else {
        echo "⏭️  Role already exists: $name\n";
    }
}

// Step 5: Insert default permissions
echo "\n--- Setting up permissions ---\n";
$default_permissions = [
    ['view_dashboard', 'View Dashboard', 'Access to main dashboard'],
    ['manage_products', 'Manage Products', 'Add, edit, delete products'],
    ['manage_purchases', 'Manage Purchases', 'Record and view purchases'],
    ['manage_sales', 'Manage Sales', 'Process sales transactions'],
    ['manage_repairs', 'Manage Repairs', 'Handle repair jobs'],
    ['manage_vendors', 'Manage Vendors', 'Add and manage suppliers'],
    ['manage_customers', 'Manage Customers', 'View and manage customer data'],
    ['manage_users', 'Manage Users & Roles', 'Create users and assign permissions'],
    ['export_data', 'Export Data', 'Download reports in Excel/PDF/Word']
];

foreach ($default_permissions as $perm) {
    $slug = mysqli_real_escape_string($conn, $perm[0]);
    $name = mysqli_real_escape_string($conn, $perm[1]);
    $desc = mysqli_real_escape_string($conn, $perm[2]);

    $check = mysqli_query($conn, "SELECT id FROM permissions WHERE slug='$slug'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO permissions (slug, name, description) VALUES ('$slug', '$name', '$desc')");
        echo "✅ Created permission: $name\n";
    } else {
        echo "⏭️  Permission already exists: $name\n";
    }
}

// Step 6: Assign permissions to roles
echo "\n--- Assigning permissions to roles ---\n";

// Get role IDs
$master_admin_id = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM roles WHERE name='Master Admin'"))['id'];
$admin_id = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM roles WHERE name='Admin'"))['id'];
$staff_id = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM roles WHERE name='Staff'"))['id'];

// Clear existing assignments
mysqli_query($conn, "DELETE FROM role_permissions");

// Master Admin gets everything
$all_perms = mysqli_query($conn, "SELECT id FROM permissions");
while ($perm = mysqli_fetch_assoc($all_perms)) {
    mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($master_admin_id, {$perm['id']})");
}
echo "✅ Master Admin: All permissions\n";

// Admin gets everything except user management
mysqli_data_seek($all_perms, 0);
$all_perms = mysqli_query($conn, "SELECT id, slug FROM permissions");
while ($perm = mysqli_fetch_assoc($all_perms)) {
    if ($perm['slug'] != 'manage_users') {
        mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($admin_id, {$perm['id']})");
    }
}
echo "✅ Admin: All except user management\n";

// Staff gets limited access
$staff_perms = ['view_dashboard', 'manage_sales', 'manage_customers', 'manage_repairs'];
foreach ($staff_perms as $slug) {
    $perm_id = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM permissions WHERE slug='$slug'"))['id'];
    mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($staff_id, $perm_id)");
}
echo "✅ Staff: Limited operational access\n";

// Step 7: Update existing users
echo "\n--- Updating existing users ---\n";
$users = mysqli_query($conn, "SELECT id, username, role FROM users");
while ($user = mysqli_fetch_assoc($users)) {
    if ($user['role'] == 'admin') {
        mysqli_query($conn, "UPDATE users SET role_id=$master_admin_id WHERE id={$user['id']}");
        echo "✅ Updated {$user['username']} to Master Admin\n";
    } else if ($user['role'] == 'staff') {
        mysqli_query($conn, "UPDATE users SET role_id=$staff_id WHERE id={$user['id']}");
        echo "✅ Updated {$user['username']} to Staff\n";
    }
}

echo "\n\n=== RBAC SETUP COMPLETE ===\n";
echo "You can now login and the system will load your permissions.\n";
echo "</pre>";
?>