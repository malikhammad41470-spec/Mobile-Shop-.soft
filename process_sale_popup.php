<?php
require_once('config.php');
checkLogin();

$panel = isset($_GET['panel']) ? $_GET['panel'] : (isset($_POST['panel']) ? $_POST['panel'] : 'new_s');
$page_title = ($panel == 'new_s') ? 'New Mobile Sale' : 'Used Device Sale';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'process_sale') {
    $customer_id = isset($_POST['customer_id']) && !empty($_POST['customer_id']) ? (int) $_POST['customer_id'] : NULL;
    $customer_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $customer_phone = isset($_POST['customer_phone']) ? mysqli_real_escape_string($conn, $_POST['customer_phone']) : '';
    $p_id = (int) $_POST['product_id'];
    $imei = mysqli_real_escape_string($conn, $_POST['imei']);
    $paid = (float) $_POST['paid_amount'];
    $panel = mysqli_real_escape_string($conn, $_POST['panel']);

    // Generate Unique Sale ID
    $sale_type_prefix = ($panel == 'used_s') ? 'US' : 'NS';
    $year = date('Y');

    // Get the next sequential number for this sale type and year
    $count_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM sales WHERE sale_invoice_id LIKE '$sale_type_prefix-$year-%'");
    $count_data = mysqli_fetch_assoc($count_query);
    $next_number = ($count_data['count'] + 1);
    $sale_invoice_id = sprintf("%s-%s-%04d", $sale_type_prefix, $year, $next_number);

    // 1. Insert Sale Record with Invoice ID and Customer Name
    $customer_id_sql = $customer_id ? $customer_id : 'NULL';
    $s_sql = "INSERT INTO sales (sale_invoice_id, customer_id, customer_name, customer_phone, total_amount, payable_amount, paid_amount, payment_method) VALUES ('$sale_invoice_id', $customer_id_sql, '$customer_name', '$customer_phone', $paid, $paid, $paid, 'cash')";
    if (mysqli_query($conn, $s_sql)) {
        $sale_id = mysqli_insert_id($conn);

        // 2. Handle IMEI Tracking
        $res = mysqli_query($conn, "SELECT id FROM imei_tracking WHERE imei_number = '$imei' LIMIT 1");
        if (mysqli_num_rows($res) > 0) {
            $i_data = mysqli_fetch_assoc($res);
            $i_id = $i_data['id'];
            mysqli_query($conn, "UPDATE imei_tracking SET status='sold', sale_id=$sale_id WHERE id=$i_id");
        } else {
            mysqli_query($conn, "INSERT INTO imei_tracking (product_id, imei_number, status, sale_id) VALUES ($p_id, '$imei', 'sold', $sale_id)");
            $i_id = mysqli_insert_id($conn);
        }

        // 3. Insert Sale Item
        $condition = ($panel == 'used_s') ? 'old' : 'new';
        mysqli_query($conn, "INSERT INTO sale_items (sale_id, product_id, imei_id, item_condition, quantity, unit_price, subtotal) VALUES ($sale_id, $p_id, $i_id, '$condition', 1, $paid, $paid)") or die(mysqli_error($conn));

        // 4. Update Stock
        mysqli_query($conn, "UPDATE products SET stock_quantity = stock_quantity - 1 WHERE id=$p_id");

        // 5. Add notification with Sale ID
        add_notification("Sale completed: $sale_invoice_id - $customer_name - Rs. " . number_format($paid), 'success');

        echo "<script>
            if (confirm('✅ Sale Completed Successfully!\\n\\nSale ID: $sale_invoice_id\\nCustomer: $customer_name\\nAmount: Rs. " . number_format($paid) . "\\n\\nWould you like to PRINT the invoice now?\\n\\nClick OK to Print, or Cancel to just Save & Close')) {
                // User wants to print
                window.open('print_invoice.php?id=$sale_id', 'PrintInvoice', 'width=900,height=700,scrollbars=yes,resizable=yes');
                setTimeout(function() {
                    if (window.opener) {
                        window.opener.location.href = 'index.php?panel=$panel&success=sale&sale_id=$sale_invoice_id';
                        window.close();
                    } else {
                        window.location.href = 'index.php?panel=$panel&success=sale&sale_id=$sale_invoice_id';
                    }
                }, 500);
            } else {
                // User just wants to save
                if (window.opener) {
                    window.opener.location.href = 'index.php?panel=$panel&success=sale&sale_id=$sale_invoice_id';
                    window.close();
                } else {
                    window.location.href = 'index.php?panel=$panel&success=sale&sale_id=$sale_invoice_id';
                }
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
    <title>Process Sale | Malik Mobile</title>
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
            position: relative;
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
            z-index: 10;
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
    <div class="form-card">
        <button class="close-btn" onclick="window.close()">✕ Close</button>
        <h2 class="fw-bold mb-4"><i class="fas fa-cash-register me-2" style="color:var(--primary);"></i>
            <?php echo $page_title; ?></h2>

        <form action="process_sale_popup.php" method="POST">
            <input type="hidden" name="action" value="process_sale">
            <input type="hidden" name="panel" value="<?php echo $panel; ?>">

            <div class="mb-3">
                <label>Sale Date</label>
                <input type="date" name="date" class="form-control-custom w-100" value="<?php echo date('Y-m-d'); ?>"
                    readonly style="opacity: 0.7;">
            </div>

            <div class="mb-3">
                <label>Customer Name <span class="text-muted small">(Type to search or enter new)</span></label>
                <input type="text" name="customer_name" id="customer-name-input" class="form-control-custom w-100"
                    placeholder="Enter customer name" required autocomplete="off" list="customer-suggestions">
                <input type="hidden" name="customer_id" id="customer-id-hidden">
                <datalist id="customer-suggestions">
                    <?php
                    $q = mysqli_query($conn, "SELECT id, name, phone FROM customers ORDER BY name ASC");
                    if ($q) {
                        while ($c = mysqli_fetch_assoc($q)) {
                            echo "<option value='{$c['name']}' data-id='{$c['id']}' data-phone='{$c['phone']}'>{$c['name']} - {$c['phone']}</option>";
                        }
                    }
                    ?>
                </datalist>
            </div>

            <div class="mb-3">
                <label>Customer Phone <span class="text-muted small">(Optional)</span></label>
                <input type="text" name="customer_phone" id="customer-phone-input" class="form-control-custom w-100"
                    placeholder="Enter phone number">
            </div>

            <hr style="border-color: #e2e8f0; margin: 2rem 0;">

            <div class="mb-3">
                <label>Scan IMEI / Serial <span id="scan-status" class="badge-status badge-success ms-2"
                        style="display:none; font-size: 0.6rem; padding: 2px 8px;">Scanner Ready</span></label>
                <input type="text" name="imei" id="barcode-input" class="form-control-custom w-100"
                    placeholder="Scan IMEI or Enter Manually" autofocus required>
            </div>

            <div class="mb-3">
                <label>Select Product (Auto-Selects on Scan)</label>
                <select name="product_id" id="prod-select" class="form-control-custom w-100" required>
                    <option value="">-- Select Product --</option>
                    <?php
                    $q = mysqli_query($conn, "SELECT p.id, p.name, p.model_no, p.selling_price, c.name as category_name 
                                              FROM products p
                                              LEFT JOIN categories c ON p.category_id = c.id
                                              WHERE p.stock_quantity > 0
                                              ORDER BY p.name ASC");
                    while ($p = mysqli_fetch_assoc($q)) {
                        $cat_text = $p['category_name'] ? " - " . $p['category_name'] : "";
                        echo "<option value='{$p['id']}' data-model='{$p['model_no']}' data-price='{$p['selling_price']}'>{$p['name']} ({$p['model_no']})$cat_text - Rs. " . number_format($p['selling_price']) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-12 mb-3">
                    <label>Final Sale Price (Rs.)</label>
                    <input type="number" name="paid_amount" id="price" class="form-control-custom w-100"
                        placeholder="0.00" required>
                </div>
            </div>

            <div class="card p-3 mt-4" style="background: #f8fafc; border: 1px dashed #e2e8f0;">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted fw-bold">Total Payable:</span>
                    <span class="fs-4 fw-bold text-success" id="grand-total">Rs. 0</span>
                </div>
            </div>

            <button type="submit" class="btn-primary-custom">
                <i class="fas fa-check-circle me-2"></i> Complete Sale
            </button>
        </form>
    </div>

    <script>
        const barcodeInput = document.getElementById('barcode-input');
        const scanStatus = document.getElementById('scan-status');
        const prodSelect = document.getElementById('prod-select');
        const priceInput = document.getElementById('price');
        const totalDisplay = document.getElementById('grand-total');
        const customerNameInput = document.getElementById('customer-name-input');
        const customerPhoneInput = document.getElementById('customer-phone-input');
        const customerIdHidden = document.getElementById('customer-id-hidden');

        function updateTotal() {
            const sum = parseFloat(priceInput.value) || 0;
            totalDisplay.innerText = 'Rs. ' + sum.toLocaleString();
        }

        // Customer autocomplete - auto-fill phone when selecting existing customer
        customerNameInput.addEventListener('input', function () {
            const value = this.value;
            const options = document.querySelectorAll('#customer-suggestions option');

            options.forEach(option => {
                if (option.value === value) {
                    // Found matching customer - auto-fill phone
                    customerPhoneInput.value = option.dataset.phone || '';
                    customerIdHidden.value = option.dataset.id || '';
                    customerPhoneInput.style.borderColor = '#10b981';
                    setTimeout(() => {
                        customerPhoneInput.style.borderColor = '';
                    }, 1000);
                }
            });
        });

        // Scanner feedback
        barcodeInput.addEventListener('focus', () => {
            scanStatus.style.display = 'inline-block';
            barcodeInput.style.borderColor = 'var(--primary)';
        });

        barcodeInput.addEventListener('blur', () => {
            scanStatus.style.display = 'none';
        });

        // Handle Barcode/IMEI Scan - Auto-lookup could be enhanced here via AJAX, 
        // for now we'll match simple model numbers if they match the product list options.
        // In a real scenario, IMEI scanning would require an AJAX lookup to find the specific product.
        // Here we will keep it simple: if the user scans a model number, we select the product.
        barcodeInput.addEventListener('change', function () {
            this.style.borderColor = '#10b981';
        });

        prodSelect.addEventListener('change', function () {
            const selected = this.options[this.selectedIndex];
            if (selected.dataset.price) {
                priceInput.value = selected.dataset.price;
                updateTotal();
            }
        });

        priceInput.addEventListener('input', updateTotal);

        window.onload = () => customerNameInput.focus();
    </script>
</body>

</html>