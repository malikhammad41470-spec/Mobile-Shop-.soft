<?php
require_once('config.php');
checkLogin();

$edit_mode = false;
$head = [
    'id' => '',
    'name' => '',
    'category_id' => ''
];

if (isset($_GET['id'])) {
    $edit_mode = true;
    $id = (int) $_GET['id'];
    $res = mysqli_query($conn, "SELECT * FROM expense_heads WHERE id = $id");
    if ($res && mysqli_num_rows($res) > 0) {
        $head = mysqli_fetch_assoc($res);
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['head_name']);
    $cat_id = (int) $_POST['category_id'];
    $error = '';

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        $id = (int) $_POST['id'];
        $sql = "UPDATE expense_heads SET name='$name', category_id=$cat_id WHERE id=$id";
    } else {
        $sql = "INSERT INTO expense_heads (name, category_id) VALUES ('$name', $cat_id)";
    }

    if (mysqli_query($conn, $sql)) {
        add_notification(($edit_mode ? "Head updated: " : "New head record added: ") . $name, 'info');
        echo "<script>
            if (window.opener) {
                window.opener.location.reload();
                setTimeout(function(){ window.close(); }, 500);
            } else {
                window.location.href = 'index.php?panel=expense_heads&success=done';
            }
        </script>";
        exit();
    } else {
        $error = "Failed to save record. " . (mysqli_errno($conn) == 1062 ? "This name already exists." : mysqli_error($conn));
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo $edit_mode ? 'Edit Expense Head' : 'Add New Head'; ?> | MOBILE SHOP
    </title>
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
            padding: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .form-card {
            background: var(--surface-dark);
            padding: 3rem;
            border-radius: 2rem;
            width: 100%;
            max-width: 500px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .form-control-custom {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #fff !important;
            padding: 1rem 1.25rem !important;
            border-radius: 1rem !important;
            margin-top: 0.5rem;
            transition: var(--transition);
        }

        .form-control-custom:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 4px var(--primary-glow) !important;
            outline: none !important;
        }

        label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-top: 1.5rem;
            display: block;
        }

        .btn-primary-custom {
            background: var(--primary);
            color: #fff;
            padding: 1rem 2rem;
            border-radius: 1.25rem;
            font-weight: 700;
            border: none;
            width: 100%;
            margin-top: 2.5rem;
            transition: var(--transition);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px var(--primary-glow);
            opacity: 0.9;
        }

        .close-btn {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: #fff;
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <button class="close-btn" onclick="window.close()">✕ Close</button>
    <div class="form-card">
        <h2 class="fw-bold mb-4"><i class="fas fa-heading me-2" style="color:var(--primary);"></i>
            <?php echo $edit_mode ? 'Update Expense Head' : 'New Expense Head'; ?>
        </h2>
        <form action="add_expense_head.php" method="POST">
            <?php if (isset($error) && !empty($error)): ?>
                <div class="alert alert-danger py-2 small"
                    style="border-radius: 0.75rem; background: rgba(220, 38, 38, 0.2); border: 1px solid rgba(220, 38, 38, 0.3); color: #fca5a5;">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            <input type="hidden" name="id" value="<?php echo $head['id']; ?>">

            <div class="mb-3">
                <label>Expense Head Name</label>
                <input type="text" name="head_name" class="form-control-custom w-100"
                    value="<?php echo $head['name']; ?>" placeholder="e.g. Shop Rent, UPS Maintenance" required>
            </div>

            <div class="mb-3">
                <label>Link Category</label>
                <select name="category_id" class="form-control-custom w-100" required>
                    <option value="">-- Select Category --</option>
                    <?php
                    $c_list = mysqli_query($conn, "SELECT * FROM expense_categories ORDER BY name");
                    while ($cl = mysqli_fetch_assoc($c_list)) {
                        $sel = ($cl['id'] == $head['category_id']) ? 'selected' : '';
                        echo "<option value='{$cl['id']}' $sel>{$cl['name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <button type="submit" class="btn-primary-custom">
                <?php echo $edit_mode ? 'Update Head' : 'Save Head Record'; ?>
            </button>
        </form>
    </div>
</body>

</html>