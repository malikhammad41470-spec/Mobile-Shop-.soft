<?php
require_once('config.php');
checkLogin();

$sale_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Get sale details
$sale_query = mysqli_query($conn, "SELECT s.*, c.name as customer_name_db, c.phone as customer_phone_db 
                                    FROM sales s 
                                    LEFT JOIN customers c ON s.customer_id = c.id 
                                    WHERE s.id = $sale_id");
$sale = mysqli_fetch_assoc($sale_query);

if (!$sale) {
    die("Sale not found!");
}

// Get sale items
$items_query = mysqli_query($conn, "SELECT si.*, p.name as product_name, p.model_no, it.imei_number, c.name as category_name
                                     FROM sale_items si
                                     JOIN products p ON si.product_id = p.id
                                     LEFT JOIN categories c ON p.category_id = c.id
                                     LEFT JOIN imei_tracking it ON si.imei_id = it.id
                                     WHERE si.sale_id = $sale_id");

$customer_name = $sale['customer_name'] ?: ($sale['customer_name_db'] ?: 'Walk-in Customer');
$customer_phone = $sale['customer_phone'] ?: ($sale['customer_phone_db'] ?: 'N/A');
$invoice_id = $sale['sale_invoice_id'] ?: '#' . $sale['id'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice
        <?php echo $invoice_id; ?> | Malik Mobile
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }

            body {
                margin: 0;
            }
        }

        body {
            font-family: 'Arial', sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .invoice-header {
            border-bottom: 3px solid #4f46e5;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .invoice-title {
            font-size: 32px;
            font-weight: bold;
            color: #4f46e5;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #111827;
        }

        .invoice-details {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .table th {
            background: #4f46e5;
            color: white;
        }

        .total-section {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #4f46e5;
        }
    </style>
</head>

<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <div class="row">
                <div class="col-md-6">
                    <div class="company-name">MALIK MOBILE SHOP</div>
                    <p class="mb-0">Mobile Phones & Accessories</p>
                    <p class="mb-0">Phone: +92 XXX XXXXXXX</p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="invoice-title">INVOICE</div>
                    <h4 class="text-primary">
                        <?php echo $invoice_id; ?>
                    </h4>
                    <p class="mb-0"><strong>Date:</strong>
                        <?php echo date('d M, Y', strtotime($sale['created_at'])); ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="invoice-details">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="fw-bold">BILL TO:</h6>
                    <p class="mb-1"><strong>
                            <?php echo htmlspecialchars($customer_name); ?>
                        </strong></p>
                    <p class="mb-0">Phone:
                        <?php echo htmlspecialchars($customer_phone); ?>
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <h6 class="fw-bold">PAYMENT INFO:</h6>
                    <p class="mb-1">Method:
                        <?php echo ucfirst($sale['payment_method']); ?>
                    </p>
                    <p class="mb-0">Status: <span class="badge bg-success">Paid</span></p>
                </div>
            </div>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>IMEI / Serial</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $item_no = 1;
                while ($item = mysqli_fetch_assoc($items_query)) {
                    $cat_text = $item['category_name'] ? " ({$item['category_name']})" : "";
                    echo "<tr>
                            <td>{$item_no}</td>
                            <td><strong>{$item['product_name']}</strong><br><small class='text-muted'>{$item['model_no']}{$cat_text}</small></td>
                            <td><code>{$item['imei_number']}</code></td>
                            <td>{$item['quantity']}</td>
                            <td>Rs. " . number_format($item['unit_price']) . "</td>
                            <td>Rs. " . number_format($item['subtotal']) . "</td>
                          </tr>";
                    $item_no++;
                }
                ?>
            </tbody>
        </table>

        <div class="total-section">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0"><strong>Payment Method:</strong>
                        <?php echo ucfirst($sale['payment_method']); ?>
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <h5>Total Amount</h5>
                    <div class="total-amount">Rs.
                        <?php echo number_format($sale['paid_amount']); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-5 pt-4 border-top">
            <p class="text-muted mb-0">Thank you for your business!</p>
            <p class="text-muted small">This is a computer-generated invoice.</p>
        </div>

        <div class="no-print text-center mt-4">
            <button onclick="window.print()" class="btn btn-primary btn-lg me-2">
                <i class="fas fa-print"></i> Print Invoice
            </button>
            <button onclick="window.close()" class="btn btn-secondary btn-lg">
                <i class="fas fa-times"></i> Close
            </button>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        // Auto-print on load (optional)
        // window.onload = function() { window.print(); }
    </script>
</body>

</html>