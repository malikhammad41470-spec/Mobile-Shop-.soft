<?php
require_once('config.php');
checkLogin();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_expense') {
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    $head = mysqli_real_escape_string($conn, $_POST['expense_head']);
    $vendor = mysqli_real_escape_string($conn, $_POST['vendor']);
    $amt = (float) $_POST['amount'];
    $cat = mysqli_real_escape_string($conn, $_POST['category']);
    $method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $date = mysqli_real_escape_string($conn, $_POST['expense_date']);

    $sql = "INSERT INTO expenses (description, expense_head, vendor, amount, expense_date, category, payment_method) 
            VALUES ('$desc', '$head', '$vendor', $amt, '$date', '$cat', '$method')";

    if (mysqli_query($conn, $sql)) {
        echo "<script>
            if (window.opener) {
                window.opener.location.reload();
                window.close();
            } else {
                alert('Expense added successfully!');
                window.location.href = 'index.php?panel=expenses';
            }
        </script>";
        exit();
    } else {
        $error = "Error adding expense: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Expense | Malik Mobile</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .form-card {
            background: var(--surface-dark);
            padding: 2.2rem;
            border-radius: 2rem;
            width: 100%;
            max-width: 650px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
        }

        .form-control-custom {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #fff !important;
            padding: 0.75rem 1rem !important;
            border-radius: 1rem !important;
            margin-top: 0.4rem;
            transition: var(--transition);
        }

        .form-control-custom:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 4px var(--primary-glow) !important;
            outline: none !important;
        }

        label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            margin-top: 1rem;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .btn-primary-custom {
            background: var(--primary);
            color: #fff;
            padding: 1rem 2rem;
            border-radius: 1.15rem;
            font-weight: 700;
            border: none;
            width: 100%;
            margin-top: 2rem;
            transition: var(--transition);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px var(--primary-glow);
            opacity: 0.9;
        }

        .close-btn {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: #fff;
            padding: 0.4rem 0.8rem;
            border-radius: 0.75rem;
            cursor: pointer;
            font-size: 0.75rem;
        }
    </style>
</head>

<body>
    <div class="form-card">
        <button class="close-btn" onclick="window.close()">✕ Close</button>
        <h2 class="fw-bold mb-4"><i class="fas fa-receipt me-2" style="color:var(--primary);"></i> Record Expense</h2>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger py-2 small">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="add_expense.php" method="POST">
            <input type="hidden" name="action" value="add_expense">

            <div class="row g-3">
                <div class="col-md-6">
                    <label>Expense Date</label>
                    <input type="date" name="expense_date" class="form-control-custom w-100" required
                        value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-6">
                    <label>Expense Category</label>
                    <select name="category" class="form-control-custom w-100" required>
                        <option value="">Select Category</option>
                        <?php
                        $ecat_q = mysqli_query($conn, "SELECT * FROM expense_categories ORDER BY name");
                        while ($ec = mysqli_fetch_assoc($ecat_q)) {
                            echo "<option value='{$ec['name']}'>{$ec['name']}</option>";
                        }
                        ?>
                        <option value="Other">Other / Uncategorized</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label>Expense Head</label>
                    <select name="expense_head" class="form-control-custom w-100" required>
                        <option value="">Select Head</option>
                        <?php
                        $ehead_q = mysqli_query($conn, "SELECT * FROM expense_heads ORDER BY name");
                        while ($eh = mysqli_fetch_assoc($ehead_q)) {
                            echo "<option value='{$eh['name']}'>{$eh['name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label>Paid To (Vendor)</label>
                    <select name="vendor" class="form-control-custom w-100">
                        <option value="N/A">N/A</option>
                        <?php
                        $evend_q = mysqli_query($conn, "SELECT * FROM expense_vendors ORDER BY name");
                        while ($ev = mysqli_fetch_assoc($evend_q)) {
                            echo "<option value='{$ev['name']}'>{$ev['name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-12">
                    <label>Description / Details</label>
                    <input type="text" name="description" class="form-control-custom w-100" required
                        placeholder="e.g. Electric bill for January - Meter #123">
                </div>

                <div class="col-md-6">
                    <label>Amount (Rs.)</label>
                    <input type="number" name="amount" step="0.01" class="form-control-custom w-100" required
                        placeholder="0.00">
                </div>
                <div class="col-md-6">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control-custom w-100" required>
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="EasyPaisa">EasyPaisa</option>
                        <option value="JazzCash">JazzCash</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn-primary-custom shadow-lg">
                <i class="fas fa-check-circle me-2"></i> Save Expense Record
            </button>
        </form>
    </div>
</body>

</html>