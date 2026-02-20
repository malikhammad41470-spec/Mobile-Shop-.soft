<?php
require_once('config.php');
checkLogin();
requirePermission('manage_users'); // Only authorized users

$msg = "";
if (isset($_GET['success']))
    $msg = "Action completed successfully";

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'add_role') {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $desc = mysqli_real_escape_string($conn, $_POST['description']);
        mysqli_query($conn, "INSERT INTO roles (name, description) VALUES ('$name', '$desc')");
        header("Location: manage_roles.php?success=1");
        exit();
    }

    if ($action == 'update_permissions') {
        $role_id = (int) $_POST['role_id'];

        // Clear existing
        mysqli_query($conn, "DELETE FROM role_permissions WHERE role_id=$role_id");

        // Add new
        if (isset($_POST['perms'])) {
            foreach ($_POST['perms'] as $perm_id) {
                $pid = (int) $perm_id;
                mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($role_id, $pid)");
            }
        }
        header("Location: manage_roles.php?success=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Roles & Permissions</title>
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

        .perm-group {
            margin-bottom: 0.5rem;
        }

        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h1><i class="fas fa-shield-alt text-primary"></i> Roles & Permissions</h1>
            <button class="btn btn-outline-light" onclick="window.close()">Close</button>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- 1. Add New Role -->
            <div class="col-md-4">
                <div class="card-custom">
                    <h4 class="mb-3">Create Role</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_role">
                        <div class="mb-3">
                            <label class="form-label">Role Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. Manager">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Create Role</button>
                    </form>
                </div>

                <div class="card-custom">
                    <h4 class="mb-3">Existing Roles</h4>
                    <ul class="list-group list-group-flush bg-transparent">
                        <?php
                        $q = mysqli_query($conn, "SELECT * FROM roles");
                        while ($r = mysqli_fetch_assoc($q)):
                            $active = (isset($_GET['edit']) && $_GET['edit'] == $r['id']) ? 'active' : '';
                            ?>
                            <li
                                class="list-group-item bg-transparent text-white border-secondary d-flex justify-content-between">
                                <div>
                                    <strong>
                                        <?php echo $r['name']; ?>
                                    </strong><br>
                                    <small class="text-muted">
                                        <?php echo $r['description']; ?>
                                    </small>
                                </div>
                                <a href="manage_roles.php?edit=<?php echo $r['id']; ?>"
                                    class="btn btn-sm btn-outline-primary"><i class="fas fa-cog"></i></a>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>

            <!-- 2. Configure Permissions -->
            <div class="col-md-8">
                <?php
                if (isset($_GET['edit'])):
                    $rid = (int) $_GET['edit'];
                    $role_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM roles WHERE id=$rid"));

                    // Get current permissions
                    $current_perms = [];
                    $cpq = mysqli_query($conn, "SELECT permission_id FROM role_permissions WHERE role_id=$rid");
                    while ($cp = mysqli_fetch_assoc($cpq))
                        $current_perms[] = $cp['permission_id'];
                    ?>
                    <div class="card-custom">
                        <h3 class="mb-4">Configure Permissions for: <span class="text-primary">
                                <?php echo $role_data['name']; ?>
                            </span></h3>

                        <form method="POST">
                            <input type="hidden" name="action" value="update_permissions">
                            <input type="hidden" name="role_id" value="<?php echo $rid; ?>">

                            <div class="row">
                                <?php
                                $perms = mysqli_query($conn, "SELECT * FROM permissions");
                                while ($p = mysqli_fetch_assoc($perms)):
                                    $checked = in_array($p['id'], $current_perms) ? 'checked' : '';
                                    ?>
                                    <div class="col-md-6">
                                        <div class="form-check perm-group p-3 border border-secondary rounded mb-3">
                                            <input class="form-check-input" type="checkbox" name="perms[]"
                                                value="<?php echo $p['id']; ?>" id="perm<?php echo $p['id']; ?>" <?php echo $checked; ?>>
                                            <label class="form-check-label d-block" for="perm<?php echo $p['id']; ?>">
                                                <strong>
                                                    <?php echo $p['name']; ?>
                                                </strong>
                                                <div class="small text-muted">
                                                    <?php echo $p['description']; ?>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-save"></i> Save
                                    Permissions</button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="card-custom text-center py-5">
                        <i class="fas fa-arrow-left fa-3x text-muted mb-3"></i>
                        <h3>Select a role to configure permissions</h3>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>

</html>