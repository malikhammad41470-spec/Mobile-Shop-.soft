<?php
require_once('config.php');
checkLogin();

$role_id = isset($_REQUEST['role_id']) ? (int) $_REQUEST['role_id'] : 0;
$role = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM roles WHERE id=$role_id"));

if (!$role) {
    die("Invalid Role ID");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_permissions') {
    $r_id = (int) $_POST['role_id'];
    $perms = isset($_POST['permissions']) ? $_POST['permissions'] : [];

    // Clear existing permissions
    mysqli_query($conn, "DELETE FROM role_permissions WHERE role_id=$r_id");

    // Add new permissions
    foreach ($perms as $p_id) {
        $p_id = (int) $p_id;
        mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($r_id, $p_id)");
    }

    echo "<script>alert('Permissions updated successfully!'); window.opener.location.reload(); window.close();</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permissions | <?php echo $role['name']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.4);
            --bg-dark: #0f172a;
            --surface-dark: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-dark);
            color: var(--text-main);
            padding: 1.5rem;
            min-height: 100vh;
        }

        .perm-card {
            background: var(--surface-dark);
            padding: 2rem;
            border-radius: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .perm-item {
            background: rgba(0, 0, 0, 0.2);
            padding: 1rem;
            border-radius: 1rem;
            margin-bottom: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: var(--transition);
            cursor: pointer;
        }

        .perm-item:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--primary);
        }

        .form-check-input {
            width: 1.5em;
            height: 1.5em;
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary-custom {
            background: var(--primary);
            color: #fff;
            padding: 0.8rem 2rem;
            border-radius: 1rem;
            font-weight: 700;
            border: none;
            transition: var(--transition);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px var(--primary-glow);
            opacity: 0.9;
        }

        .close-btn {
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: var(--text-muted);
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            font-size: 0.8rem;
            transition: var(--transition);
        }

        .close-btn:hover {
            background: rgba(255, 0, 0, 0.1);
            color: #ef4444;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="perm-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold m-0"><i class="fas fa-lock text-primary me-2"></i> Role Permissions</h3>
                <button onclick="window.close()" class="close-btn">✕ Close</button>
            </div>

            <div class="mb-4">
                <span class="text-muted small uppercase fw-bold">Managing Access For:</span>
                <div class="h4 fw-bold text-white mt-1"><?php echo $role['name']; ?></div>
                <p class="text-muted small mb-0"><?php echo $role['description']; ?></p>
            </div>

            <form action="permissions.php" method="POST">
                <input type="hidden" name="action" value="update_permissions">
                <input type="hidden" name="role_id" value="<?php echo $role_id; ?>">

                <div class="row g-3">
                    <?php
                    $q = mysqli_query($conn, "SELECT * FROM permissions ORDER BY name");
                    while ($p = mysqli_fetch_assoc($q)) {
                        $checked = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM role_permissions WHERE role_id=$role_id AND permission_id={$p['id']}")) > 0 ? 'checked' : '';
                        echo "
                        <div class='col-md-6'>
                            <label class='perm-item d-flex align-items-start gap-3 w-100' for='perm_{$p['id']}'>
                                <div class='form-check p-0 m-0'>
                                    <input class='form-check-input' type='checkbox' name='permissions[]' value='{$p['id']}' id='perm_{$p['id']}' $checked>
                                </div>
                                <div>
                                    <div class='fw-bold text-white'>{$p['name']}</div>
                                    <div class='text-muted' style='font-size: 0.8rem;'>{$p['description']}</div>
                                </div>
                            </label>
                        </div>";
                    }
                    ?>
                </div>

                <div class="mt-4 pt-4 border-top border-secondary text-end">
                    <button type="submit" class="btn-primary-custom">
                        <i class="fas fa-save me-2"></i> Save Permissions
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>

</html>