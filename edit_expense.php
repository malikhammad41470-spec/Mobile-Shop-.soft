<?php
require_once('config.php');
checkLogin();

$id = (int) $_GET['id'];
$res = mysqli_query($conn, "SELECT * FROM expenses WHERE id = $id");
$expense = mysqli_fetch_assoc($res);

if (!$expense) {
    die("Record not found.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $head = mysqli_real_escape_string($conn, $_POST['expense_head']);
    $vendor = mysqli_real_escape_string($conn, $_POST['vendor']);
    $amt = (float) $_POST['amount'];
    $cat = mysqli_real_escape_string($conn, $_POST['category']);
    $method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $date = mysqli_real_escape_string($conn, $_POST['expense_date']);

    $sql = "UPDATE expenses SET 
            description='$desc', 
            expense_head='$head', 
            vendor='$vendor', 
            amount=$amt, 
            expense_date='$date', 
            category='$cat', 
            payment_method='$method' 
            WHERE id=$id";

    if (mysqli_query($conn, $sql)) {
        add_notification("Expense record updated: Rs. $amt", 'info');
        echo "<script>
            if (window.opener) {
                window.opener.location.reload();
                setTimeout(function(){ window.close(); }, 500);
            } else {
                window.location.href = 'index.php?panel=expenses&success=done';
            }
        </script>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense | Malik Mobile</title>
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
            padding: 2.5rem;
            border-radius: 2rem;
            width: 100%;
            max-width: 600px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .form-control-custom {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #fff !important;
            padding: 0.8rem 1.25rem !important;
            border-radius: 1rem !important;
            margin-top: 0.4rem;
        }

        label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-top: 1.2rem;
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
            margin-top: 2rem;
            transition: var(--transition);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px var(--primary-glow);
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
        <h2 class="fw-bold mb-4"><i class="fas fa-edit me-2" style="color:var(--primary);"></i> Edit Expense</h2>
        <form action="edit_expense.php?id=<?php echo $id; ?>" method="POST">
            <div class="row">
                <div class="col-md-6">
                    <label>Expense Date</label>
                    <input type="date" name="expense_date" class="form-control-custom w-100"
                        value="<?php echo $expense['expense_date']; ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Amount (Rs.)</label>
                    <input type="number" name="amount" class="form-control-custom w-100"
                        value="<?php echo $expense['amount']; ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Expense Head</label>
                    <select name="expense_head" class="form-control-custom w-100" required>
                        <?php
                        $h_q = mysqli_query($conn, "SELECT name FROM expense_heads ORDER BY name");
                        while ($h = mysqli_fetch_assoc($h_q)) {
                            $sel = ($h['name'] == $expense['expense_head']) ? 'selected' : '';
                            echo "<option value='{$h['name']}' $sel>{$h['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label>Category</label>
                    <select name="category" class="form-control-custom w-100" required>
                        <?php
                        $c_q = mysqli_query($conn, "SELECT name FROM expense_categories ORDER BY name");
                        while ($c = mysqli_fetch_assoc($c_q)) {
                            $sel = ($c['name'] == $expense['category']) ? 'selected' : '';
                            echo "<option value='{$c['name']}' $sel>{$c['name']}</option>";
                        }
                        ?>
                        <option value="Other" <?php if ($expense['category'] == 'Other')
                            echo 'selected'; ?>>Other / Misc
                        </option>
                    </select>
                </div>
                <div class="col-md-12">
                    <label>Description</label>
                    <input type="text" name="description" class="form-control-custom w-100"
                        value="<?php echo $expense['description']; ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Paid To (Vendor)</label>
                    <select name="vendor" class="form-control-custom w-100">
                        <option value="N/A">N/A</option>
                        <?php
                        $v_q = mysqli_query($conn, "SELECT name FROM expense_vendors ORDER BY name");
                        while ($v = mysqli_fetch_assoc($v_q)) {
                            $sel = ($v['name'] == $expense['vendor']) ? 'selected' : '';
                            echo "<option value='{$v['name']}' $sel>{$v['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control-custom w-100">
                        <option value="Cash" <?php if ($expense['payment_method'] == 'Cash')
                            echo 'selected'; ?>>Cash
                        </option>
                        <?php
                        $m_q = mysqli_query($conn, "SELECT name FROM payment_methods ORDER BY name");
                        if ($m_q) {
                            while ($m = mysqli_fetch_assoc($m_q)) {
                                $sel = ($m['name'] == $expense['payment_method']) ? 'selected' : '';
                                echo "<option value='{$m['name']}' $sel>{$m['name']}</option>";
                            }
                        }
                        ?>
                        <option value="Bank Transfer" <?php if ($expense['payment_method'] == 'Bank Transfer')
                            echo 'selected'; ?>>Bank Transfer</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-primary-custom">Update Expense Transaction</button>
        </form>
    </div>
</body>

</html>