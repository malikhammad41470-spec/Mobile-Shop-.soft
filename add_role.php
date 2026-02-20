<?php
require_once('config.php');
checkLogin();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Role</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --bg-dark: #0f172a;
            --surface-dark: #1e293b;
            --text-main: #f8fafc;
        }

        body {
            background: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            padding: 2rem;
        }

        .form-card {
            background: var(--surface-dark);
            padding: 2rem;
            border-radius: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .form-control {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #fff !important;
        }

        .form-control:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25) !important;
        }
    </style>
</head>

<body>
    <div class="form-card">
        <h3 class="mb-4">Create New Role</h3>
        <form action="index.php" method="POST">
            <input type="hidden" name="action" value="add_role">
            <input type="hidden" name="panel" value="users">

            <div class="mb-3">
                <label class="form-label">Role Name</label>
                <input type="text" name="role_name" class="form-control" required placeholder="e.g. Supervisor">
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="role_description" class="form-control" rows="3"
                    placeholder="What can this role do?"></textarea>
            </div>

            <button type="submit" class="btn btn-success w-100 mt-3"
                onclick="setTimeout(() => { if(window.opener) { window.opener.location.reload(); window.close(); } }, 500)">
                Create Role
            </button>
        </form>
    </div>
</body>

</html>