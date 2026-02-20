<?php
require_once('config.php');
checkLogin();
requirePermission('manage_users');

$msg = "";
if (isset($_POST['action'])) {
    if ($_POST['action'] == 'add_user') {
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $role_id = (int) $_POST['role_id'];

        // Add user
        mysqli_query($conn, "INSERT INTO users (username, password, full_name, role_id, role, status) VALUES ('$username', '$password', '$full_name', $role_id, 'staff', 'active')");
        $msg = "User added successfully";
    }

    if ($_POST['action'] == 'update_role') {
        $user_id = (int) $_POST['user_id'];
        $role_id = (int) $_POST['role_id'];
        mysqli_query($conn, "UPDATE users SET role_id=$role_id WHERE id=$user_id");
        $msg = "User role updated";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="assets/style.css" rel="stylesheet">
    <style>
        body {
            background: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            padding: 2rem;
        }

        .card-custom {
            background: var(--surface-dark);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            padding: 2rem;
            margin-bottom: 2rem;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h1><i class="fas fa-users-cog text-primary"></i> User Management</h1>
            <div>
                <a href="manage_roles.php" class="btn btn-outline-info me-2">Manage Roles</a>
                <button class="btn btn-outline-light" onclick="window.close()">Close</button>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card-custom">
                    <h4>Add New User</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_user">
                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select name="role_id" class="form-control">
                                <?php
                                $roles = mysqli_query($conn, "SELECT * FROM roles");
                                while ($r = mysqli_fetch_assoc($roles))
                                    echo "<option value='{$r['id']}'>{$r['name']}</option>";
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Create User</button>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card-custom">
                    <h4>Existing Users</h4>
                    <table class="table table-dark table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $users = mysqli_query($conn, "SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id");
                            while ($u = mysqli_fetch_assoc($users)):
                                ?>
                                <tr>
                                    <td>
                                        <?php echo $u['full_name']; ?>
                                    </td>
                                    <td>
                                        <?php echo $u['username']; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-flex">
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <select name="role_id"
                                                class="form-select form-select-sm me-2 bg-dark text-white border-secondary"
                                                style="width:auto;">
                                                <?php
                                                mysqli_data_seek($roles, 0);
                                                while ($r = mysqli_fetch_assoc($roles)) {
                                                    $sel = ($u['role_id'] == $r['id']) ? 'selected' : '';
                                                    echo "<option value='{$r['id']}' $sel>{$r['name']}</option>";
                                                }
                                                ?>
                                            </select>
                                            <button class="btn btn-sm btn-primary"><i class="fas fa-check"></i></button>
                                        </form>
                                    </td>
                                    <td><span class="badge bg-<?php echo $u['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo $u['status']; ?>
                                        </span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>

</html>