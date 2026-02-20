<!DOCTYPE html>
<html>

<head>
    <title>RBAC System - Quick Test</title>
    <style>
        body {
            font-family: Arial;
            padding: 2rem;
            background: #0f172a;
            color: #fff;
        }

        .success {
            color: #10b981;
        }

        .error {
            color: #ef4444;
        }

        .info {
            color: #3b82f6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }

        th,
        td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #334155;
        }

        th {
            background: #1e293b;
        }

        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
        }

        .badge-success {
            background: #10b981;
        }

        .badge-warning {
            background: #f59e0b;
        }

        .badge-info {
            background: #3b82f6;
        }
    </style>
</head>

<body>
    <h1>🔐 RBAC System Status</h1>

    <?php
    require_once 'config.php';

    echo "<h2>✅ System Check</h2>";

    // Check tables
    $tables = ['roles', 'permissions', 'role_permissions'];
    echo "<table>";
    echo "<tr><th>Component</th><th>Status</th><th>Count</th></tr>";

    foreach ($tables as $table) {
        $check = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
        if (mysqli_num_rows($check) > 0) {
            $count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM $table"))[0];
            echo "<tr><td>Table: $table</td><td><span class='success'>✓ Exists</span></td><td>$count rows</td></tr>";
        } else {
            echo "<tr><td>Table: $table</td><td><span class='error'>✗ Missing</span></td><td>-</td></tr>";
        }
    }
    echo "</table>";

    // Show roles
    echo "<h2>👥 Configured Roles</h2>";
    echo "<table>";
    echo "<tr><th>Role Name</th><th>Description</th><th>Permissions</th></tr>";

    $roles = mysqli_query($conn, "SELECT * FROM roles ORDER BY id");
    while ($role = mysqli_fetch_assoc($roles)) {
        $perm_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM role_permissions WHERE role_id={$role['id']}"))[0];
        echo "<tr>";
        echo "<td><strong>{$role['name']}</strong></td>";
        echo "<td>{$role['description']}</td>";
        echo "<td><span class='badge badge-info'>$perm_count permissions</span></td>";
        echo "</tr>";
    }
    echo "</table>";

    // Show users
    echo "<h2>👤 User Assignments</h2>";
    echo "<table>";
    echo "<tr><th>Username</th><th>Full Name</th><th>Assigned Role</th><th>Status</th></tr>";

    $users = mysqli_query($conn, "SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id");
    while ($user = mysqli_fetch_assoc($users)) {
        $role_display = $user['role_name'] ? $user['role_name'] : '<span class="error">Not Assigned</span>';
        $status_class = $user['status'] == 'active' ? 'badge-success' : 'badge-warning';
        echo "<tr>";
        echo "<td><code>{$user['username']}</code></td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td>$role_display</td>";
        echo "<td><span class='badge $status_class'>{$user['status']}</span></td>";
        echo "</tr>";
    }
    echo "</table>";

    // Show permission details
    echo "<h2>🔑 Permission Matrix</h2>";
    echo "<table>";
    echo "<tr><th>Permission</th>";

    mysqli_data_seek($roles, 0);
    while ($role = mysqli_fetch_assoc($roles)) {
        echo "<th>{$role['name']}</th>";
    }
    echo "</tr>";

    $permissions = mysqli_query($conn, "SELECT * FROM permissions ORDER BY name");
    while ($perm = mysqli_fetch_assoc($permissions)) {
        echo "<tr>";
        echo "<td><strong>{$perm['name']}</strong><br><small style='color:#94a3b8'>{$perm['description']}</small></td>";

        mysqli_data_seek($roles, 0);
        while ($role = mysqli_fetch_assoc($roles)) {
            $has_perm = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM role_permissions WHERE role_id={$role['id']} AND permission_id={$perm['id']}"))[0];
            if ($has_perm > 0) {
                echo "<td class='success'>✓</td>";
            } else {
                echo "<td class='error'>✗</td>";
            }
        }
        echo "</tr>";
    }
    echo "</table>";

    echo "<hr style='margin: 2rem 0; border-color: #334155;'>";
    echo "<p class='info'>📖 For detailed instructions, see <a href='RBAC_GUIDE.md' style='color: #3b82f6;'>RBAC_GUIDE.md</a></p>";
    echo "<p class='info'>🔧 To manage users and roles, login and click 'Users & Roles' in the sidebar</p>";
    ?>
</body>

</html>