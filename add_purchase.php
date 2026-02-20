<?php
require_once('config.php');
checkLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $supplier_id = (int) $_POST['supplier_id'];
    $product_id = (int) $_POST['product_id'];
    $qty = (int) $_POST['qty'];
    $cost = (float) $_POST['cost'];
    $date = mysqli_real_escape_string($conn, $_POST['date']);
    $total = $qty * $cost;

    // 1. Insert Purchase Record
    $p_sql = "INSERT INTO purchases (supplier_id, total_amount, paid_amount, purchase_date) VALUES ($supplier_id, $total, $total, '$date')";
    if (mysqli_query($conn, $p_sql)) {
        $purchase_id = mysqli_insert_id($conn);

        // 2. Insert Purchase Item
        $pi_sql = "INSERT INTO purchase_items (purchase_id, product_id, quantity, cost_price, subtotal) VALUES ($purchase_id, $product_id, $qty, $cost, $total)";
        mysqli_query($conn, $pi_sql);

        // 3. Update Product Stock and Latest Cost Price
        $u_sql = "UPDATE products SET stock_quantity = stock_quantity + $qty, cost_price = $cost WHERE id = $product_id";
        mysqli_query($conn, $u_sql);

        add_notification("Stock Purchase: $qty units added (Total: Rs. " . number_format($total) . ")", 'success');

        echo "<script>
            if (window.opener) {
                window.opener.location.reload();
                window.close();
            } else {
                window.location.href = 'index.php?panel=purc&success=done';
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
    <title>Stock Purchase | Malik Mobile</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4f46e5;
            --bg: #f9fafb;
            --surface: #ffffff;
            --text-main: #111827;
            --text-muted: #6b7280;
            --border: #e5e7eb;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text-main);
            padding: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .form-card {
            background: var(--surface);
            padding: 3rem;
            border-radius: 1rem;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: none;
        }

        .form-control-custom {
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            color: #0f172a !important;
            padding: 1rem 1.25rem !important;
            border-radius: 1rem !important;
            margin-top: 0.5rem;
            transition: var(--transition);
        }

        .form-control-custom:focus {
            border-color: #e2e8f0 !important;
            box-shadow: none !important;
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
            transform: none;
            box-shadow: none;
            opacity: 1;
        }

        .close-btn {
            position: absolute;
            top: 2rem;
            right: 2rem;
            background: #e2e8f0;
            border: none;
            color: #475569;
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            cursor: pointer;
            font-weight: 600;
        }

        .badge-status {
            font-size: 0.7rem;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }
    </style>
</head>

<body>
    <button class="close-btn" onclick="window.close()">✕ Close</button>
    <div class="form-card">
        <h2 class="fw-bold mb-4"><i class="fas fa-cart-plus me-2" style="color:var(--primary);"></i> New Purchase Entry
        </h2>
        <form action="add_purchase.php" method="POST">

            <div class="mb-3">
                <label>Purchase Date</label>
                <input type="date" name="date" class="form-control-custom w-100" value="<?php echo date('Y-m-d'); ?>"
                    required>
            </div>

            <div class="mb-3">
                <label>Select Vendor / Supplier</label>
                <select name="supplier_id" class="form-control-custom w-100" required>
                    <option value="">-- Select Vendor --</option>
                    <?php
                    $q = mysqli_query($conn, "SELECT id, company_name FROM suppliers ORDER BY company_name ASC");
                    while ($s = mysqli_fetch_assoc($q))
                        echo "<option value='{$s['id']}'>{$s['company_name']}</option>";
                    ?>
                </select>
            </div>

            <hr style="border-color: #e2e8f0; margin: 2rem 0;">

            <div class="mb-3">
                <label>Scan Product Barcode <span id="scan-status" class="badge-status badge-success ms-2"
                        style="display:none; font-size: 0.6rem; padding: 2px 8px;">Scanner Ready</span></label>
                <input type="text" id="barcode-input" class="form-control-custom w-100"
                    placeholder="Scan Barcode or Type Model No" autofocus>
            </div>

            <div class="mb-3">
                <label>Or Select Product Manually</label>
                <select name="product_id" id="prod-select" class="form-control-custom w-100" required>
                    <option value="">-- Select Product --</option>
                    <?php
                    $q = mysqli_query($conn, "SELECT p.id, p.name, p.model_no, p.cost_price, c.name as category_name 
                                              FROM products p
                                              LEFT JOIN categories c ON p.category_id = c.id
                                              ORDER BY p.name ASC");
                    while ($p = mysqli_fetch_assoc($q)) {
                        $cat_text = $p['category_name'] ? " - " . $p['category_name'] : "";
                        echo "<option value='{$p['id']}' data-model='{$p['model_no']}' data-cost='{$p['cost_price']}'>{$p['name']} ({$p['model_no']})$cat_text</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Purchase Quantity</label>
                    <input type="number" name="qty" id="qty" class="form-control-custom w-100" placeholder="0" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Cost per Unit (Rs.)</label>
                    <input type="number" name="cost" id="cost" class="form-control-custom w-100" placeholder="0.00"
                        required>
                </div>
            </div>

            <div class="card p-3 mt-4" style="background: #f8fafc; border: 1px dashed #e2e8f0;">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted fw-bold">Grand Total:</span>
                    <span class="fs-4 fw-bold text-primary" id="grand-total">Rs. 0</span>
                </div>
            </div>

            <button type="submit" class="btn-primary-custom">
                Confirm & Add to Stock
            </button>
        </form>
    </div>

    <script>
        const barcodeInput = document.getElementById('barcode-input');
        const scanStatus = document.getElementById('scan-status');
        const prodSelect = document.getElementById('prod-select');
        const qtyInput = document.getElementById('qty');
        const costInput = document.getElementById('cost');
        const totalDisplay = document.getElementById('grand-total');

        function updateTotal() {
            const sum = (parseFloat(qtyInput.value) || 0) * (parseFloat(costInput.value) || 0);
            totalDisplay.innerText = 'Rs. ' + sum.toLocaleString();
        }

        // Scanner feedback
        barcodeInput.addEventListener('focus', () => {
            scanStatus.style.display = 'inline-block';
            barcodeInput.style.borderColor = 'var(--primary)';
        });

        barcodeInput.addEventListener('blur', () => {
            scanStatus.style.display = 'none';
        });

        // Handle Barcode Scan / Keypress
        barcodeInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const code = this.value.trim().toLowerCase();

                let found = false;
                Array.from(prodSelect.options).forEach(option => {
                    const model = (option.dataset.model || '').toLowerCase();
                    if (model === code && code !== '') {
                        prodSelect.value = option.value;
                        costInput.value = option.dataset.cost;
                        found = true;
                    }
                });

                if (found) {
                    this.style.borderColor = '#10b981';
                    setTimeout(() => {
                        qtyInput.focus();
                        updateTotal();
                    }, 100);
                } else {
                    this.style.borderColor = '#ef4444';
                    alert('Product not found for barcode: ' + code);
                }
            }
        });

        prodSelect.addEventListener('change', function () {
            const selected = this.options[this.selectedIndex];
            if (selected.dataset.cost) {
                costInput.value = selected.dataset.cost;
                updateTotal();
            }
        });

        qtyInput.addEventListener('input', updateTotal);
        costInput.addEventListener('input', updateTotal);

        window.onload = () => barcodeInput.focus();
    </script>
</body>

</html>