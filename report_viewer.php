<?php
require_once 'config.php';

checkLogin();

$type = isset($_GET['type']) ? $_GET['type'] : 'products';
$sale_type = isset($_GET['sale_type']) ? $_GET['sale_type'] : 'new_s';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';

// Set report title and query based on type
$report_title = '';
$report_subtitle = '';
$query = '';
$columns = [];

switch ($type) {
    case 'products':
        $report_title = 'Product Inventory Report';
        $report_subtitle = 'Complete list of all products in stock';
        $where_clause = "WHERE 1=1";
        if (!empty($from_date)) {
            $where_clause .= " AND DATE(p.created_at) >= '" . mysqli_real_escape_string($conn, $from_date) . "'";
        }
        if (!empty($to_date)) {
            $where_clause .= " AND DATE(p.created_at) <= '" . mysqli_real_escape_string($conn, $to_date) . "'";
        }
        $query = "SELECT p.*, c.name as category_name, 
                  (SELECT COUNT(*) FROM sale_items si WHERE si.product_id = p.id) as total_sold
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  $where_clause
                  ORDER BY p.id DESC";
        $columns = ['ID', 'Model No', 'Product Name', 'Category', 'Cost Price', 'Selling Price', 'Stock', 'Sold', 'Status'];
        break;

    case 'purchases':
        $report_title = 'Purchase Ledger Report';
        $report_subtitle = 'Complete history of all purchases';
        $where_clause = "WHERE 1=1";
        if (!empty($from_date)) {
            $where_clause .= " AND DATE(pu.purchase_date) >= '" . mysqli_real_escape_string($conn, $from_date) . "'";
        }
        if (!empty($to_date)) {
            $where_clause .= " AND DATE(pu.purchase_date) <= '" . mysqli_real_escape_string($conn, $to_date) . "'";
        }
        $query = "SELECT pu.id, pu.purchase_date, v.company_name, 
                  pi.quantity, pi.cost_price, pi.subtotal,
                  p.name as product_name, c.name as category_name
                  FROM purchases pu
                  JOIN purchase_items pi ON pu.id = pi.purchase_id
                  LEFT JOIN suppliers v ON pu.supplier_id = v.id
                  LEFT JOIN products p ON pi.product_id = p.id
                  LEFT JOIN categories c ON p.category_id = c.id
                  $where_clause
                  ORDER BY pu.id DESC";
        $columns = ['ID', 'Date', 'Vendor', 'Product', 'Category', 'Quantity', 'Unit Cost', 'Total Amount'];
        break;

    case 'sales':
        $cond_val = ($sale_type == 'new_s') ? 'new' : 'old';
        $report_title = ($sale_type == 'new_s') ? 'New Mobile Sales Report' : 'Used Mobile Sales Report';
        $report_subtitle = 'Complete sales transaction history';
        $where_clause = "WHERE si.item_condition='$cond_val'";
        if (!empty($from_date)) {
            $where_clause .= " AND DATE(s.created_at) >= '" . mysqli_real_escape_string($conn, $from_date) . "'";
        }
        if (!empty($to_date)) {
            $where_clause .= " AND DATE(s.created_at) <= '" . mysqli_real_escape_string($conn, $to_date) . "'";
        }
        $query = "SELECT s.sale_invoice_id, s.customer_name, s.customer_phone, s.created_at, 
                  p.name, it.imei_number, s.paid_amount, s.id as sale_id 
                  FROM sales s 
                  JOIN sale_items si ON s.id=si.sale_id 
                  JOIN products p ON si.product_id=p.id 
                  LEFT JOIN imei_tracking it ON si.imei_id=it.id 
                  $where_clause
                  ORDER BY s.id DESC";
        $columns = ['Sale ID', 'Date', 'Customer', 'Phone', 'Product', 'IMEI/Serial', 'Amount'];
        break;

    case 'repairs':
        $report_title = 'Repair Jobs Report';
        $report_subtitle = 'Complete list of all repair jobs';
        $where_clause = "WHERE 1=1";
        if (!empty($from_date)) {
            $where_clause .= " AND DATE(created_at) >= '" . mysqli_real_escape_string($conn, $from_date) . "'";
        }
        if (!empty($to_date)) {
            $where_clause .= " AND DATE(created_at) <= '" . mysqli_real_escape_string($conn, $to_date) . "'";
        }
        $query = "SELECT * FROM repairs $where_clause ORDER BY id DESC";
        $columns = ['Job #', 'Device', 'IMEI/Serial', 'Customer', 'Phone', 'Problem', 'Est. Cost', 'Actual Cost', 'Status', 'Date'];
        break;

    case 'warranty':
        $report_title = 'Warranty Claims Report';
        $report_subtitle = 'Complete list of all warranty claims';
        $where_clause = "WHERE 1=1";
        if (!empty($from_date)) {
            $where_clause .= " AND DATE(created_at) >= '" . mysqli_real_escape_string($conn, $from_date) . "'";
        }
        if (!empty($to_date)) {
            $where_clause .= " AND DATE(created_at) <= '" . mysqli_real_escape_string($conn, $to_date) . "'";
        }
        $query = "SELECT * FROM warranty_claims $where_clause ORDER BY id DESC";
        $columns = ['ID', 'Sale ID', 'Product', 'IMEI/Serial', 'Customer', 'Phone', 'Brand/Vendor', 'Fault', 'Status', 'Date'];
        break;

    case 'vendors':
        $report_title = 'Vendor Directory Report';
        $report_subtitle = 'Complete list of all vendors and suppliers';
        // Suppliers table in this system might not have created_at, so we skip date filtering for now or assume query without it first
        $query = "SELECT * FROM suppliers ORDER BY id DESC";
        $columns = ['ID', 'Company Name', 'Contact Person', 'Phone', 'Email', 'Address'];
        break;

    default:
        $report_title = 'Report';
        $report_subtitle = 'Data Report';
        $query = "SELECT * FROM products LIMIT 0";
        $columns = [];
}

$result = mysqli_query($conn, $query);

// Check if query was successful
if (!$result) {
    die("<div style='padding: 40px; text-align: center; font-family: sans-serif;'>
            <h2 style='color: #ef4444;'>Database Error</h2>
            <p>Error executing query: " . mysqli_error($conn) . "</p>
            <p style='margin-top: 20px;'><a href='index.php' style='color: #4f46e5;'>Return to Dashboard</a></p>
         </div>");
}

$total_records = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $report_title; ?> - Mobile Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            color: #1a202c;
        }

        .report-container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .report-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }

        .report-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .report-header-content {
            position: relative;
            z-index: 1;
        }

        .report-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .report-logo i {
            font-size: 2.5rem;
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 12px;
        }

        .report-logo h1 {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .report-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            letter-spacing: -1px;
        }

        .report-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 400;
        }

        .report-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 25px 40px;
            background: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 15px;
        }

        .report-info {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-item i {
            color: #4f46e5;
            font-size: 1.1rem;
        }

        .info-label {
            font-weight: 600;
            color: #64748b;
            font-size: 0.85rem;
        }

        .info-value {
            font-weight: 700;
            color: #1e293b;
            font-size: 0.95rem;
        }

        .print-btn {
            background: #4f46e5;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .print-btn:hover {
            background: #4338ca;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
        }

        .report-body {
            padding: 40px;
        }

        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 20px;
        }

        .data-table thead {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
        }

        .data-table th {
            padding: 16px 12px;
            text-align: left;
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 3px solid #4f46e5;
        }

        .data-table th:first-child {
            border-top-left-radius: 8px;
        }

        .data-table th:last-child {
            border-top-right-radius: 8px;
        }

        .data-table tbody tr {
            transition: all 0.2s;
        }

        .data-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .data-table tbody tr:hover {
            background: #e0e7ff;
            transform: scale(1.01);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.1);
        }

        .data-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.9rem;
            color: #334155;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-primary {
            background: #e0e7ff;
            color: #4338ca;
        }

        .text-primary {
            color: #4f46e5;
            font-weight: 600;
        }

        .text-success {
            color: #059669;
            font-weight: 600;
        }

        .text-muted {
            color: #94a3b8;
            font-size: 0.85rem;
        }

        .fw-bold {
            font-weight: 700;
        }

        .report-footer {
            padding: 30px 40px;
            background: #f8fafc;
            border-top: 2px solid #e2e8f0;
            text-align: center;
            color: #64748b;
            font-size: 0.9rem;
        }

        .no-records {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .no-records i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .report-container {
                box-shadow: none;
                border-radius: 0;
            }

            .print-btn {
                display: none;
            }

            .data-table tbody tr:hover {
                transform: none;
                box-shadow: none;
            }
        }

        @media (max-width: 768px) {
            .report-header {
                padding: 25px;
            }

            .report-title {
                font-size: 1.75rem;
            }

            .report-meta {
                padding: 20px;
            }

            .report-body {
                padding: 20px;
                overflow-x: auto;
            }

            .data-table {
                font-size: 0.85rem;
            }

            .data-table th,
            .data-table td {
                padding: 10px 8px;
            }
        }
    </style>
</head>

<body>
    <div class="report-container">
        <div class="report-header">
            <div class="report-header-content">
                <div class="report-logo">
                    <i class="fas fa-mobile-alt"></i>
                    <h1>MOBILE SHOP MANAGEMENT</h1>
                </div>
                <div class="report-title"><?php echo $report_title; ?></div>
                <div class="report-subtitle"><?php echo $report_subtitle; ?></div>
            </div>
        </div>

        <div class="report-meta">
            <div class="report-info">
                <div class="info-item">
                    <i class="fas fa-calendar"></i>
                    <div>
                        <div class="info-label">Generated On</div>
                        <div class="info-value"><?php echo date('F d, Y'); ?></div>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <div>
                        <div class="info-label">Time</div>
                        <div class="info-value"><?php echo date('h:i A'); ?></div>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fas fa-database"></i>
                    <div>
                        <div class="info-label">Total Records</div>
                        <div class="info-value"><?php echo $total_records; ?></div>
                    </div>
                </div>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button class="print-btn" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <button class="print-btn" onclick="window.close()" style="background: #64748b;">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>

        <!-- Date Filter Section -->
        <?php if ($type != 'vendors'): ?>
            <div style="padding: 20px 40px; background: #f1f5f9; border-bottom: 2px solid #e2e8f0;">
                <form method="GET" action="report_viewer.php"
                    style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
                    <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
                    <?php if ($type == 'sales'): ?>
                        <input type="hidden" name="sale_type" value="<?php echo htmlspecialchars($sale_type); ?>">
                    <?php endif; ?>

                    <div style="flex: 1; min-width: 200px;">
                        <label
                            style="display: block; font-weight: 600; color: #64748b; font-size: 0.85rem; margin-bottom: 5px;">
                            <i class="fas fa-calendar-alt"></i> From Date
                        </label>
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>"
                            style="width: 100%; padding: 10px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 0.9rem;">
                    </div>

                    <div style="flex: 1; min-width: 200px;">
                        <label
                            style="display: block; font-weight: 600; color: #64748b; font-size: 0.85rem; margin-bottom: 5px;">
                            <i class="fas fa-calendar-alt"></i> To Date
                        </label>
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>"
                            style="width: 100%; padding: 10px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 0.9rem;">
                    </div>

                    <button type="submit" class="print-btn" style="margin-bottom: 0;">
                        <i class="fas fa-filter"></i> Filter
                    </button>

                    <?php if (!empty($from_date) || !empty($to_date)): ?>
                        <a href="report_viewer.php?type=<?php echo $type; ?><?php echo ($type == 'sales') ? '&sale_type=' . $sale_type : ''; ?>"
                            class="print-btn" style="background: #64748b; text-decoration: none; margin-bottom: 0;">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>

        <div class="report-body">
            <?php if ($total_records > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <?php foreach ($columns as $col): ?>
                                <th><?php echo $col; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <?php if ($type == 'products'): ?>
                                    <td class="text-primary">#<?php echo $row['id']; ?></td>
                                    <td><code><?php echo htmlspecialchars($row['model_no']); ?></code></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['category_name'] ?: 'N/A'); ?></td>
                                    <td>Rs. <?php echo number_format($row['cost_price']); ?></td>
                                    <td class="text-success">Rs. <?php echo number_format($row['selling_price']); ?></td>
                                    <td><span class="badge badge-primary"><?php echo $row['stock_quantity']; ?></span></td>
                                    <td><?php echo $row['total_sold']; ?></td>
                                    <td>
                                        <?php
                                        $status_class = $row['stock_quantity'] > 10 ? 'badge-success' : ($row['stock_quantity'] > 0 ? 'badge-warning' : 'badge-danger');
                                        $status_text = $row['stock_quantity'] > 10 ? 'In Stock' : ($row['stock_quantity'] > 0 ? 'Low Stock' : 'Out of Stock');
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    </td>

                                <?php elseif ($type == 'purchases'): ?>
                                    <td class="text-primary">#<?php echo $row['id']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['purchase_date'])); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['company_name'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['product_name'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['category_name'] ?: 'N/A'); ?></td>
                                    <td><span class="badge badge-info"><?php echo $row['quantity']; ?></span></td>
                                    <td>Rs. <?php echo number_format($row['cost_price']); ?></td>
                                    <td class="text-success">Rs. <?php echo number_format($row['subtotal']); ?></td>

                                <?php elseif ($type == 'sales'): ?>
                                    <td><span
                                            class="badge badge-primary"><?php echo $row['sale_invoice_id'] ?: '#' . $row['sale_id']; ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['customer_name'] ?: 'Walk-in'); ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_phone'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><code><?php echo htmlspecialchars($row['imei_number']); ?></code></td>
                                    <td class="text-success">Rs. <?php echo number_format($row['paid_amount']); ?></td>

                                <?php elseif ($type == 'repairs'): ?>
                                    <td class="text-primary">#<?php echo $row['id']; ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['device_name']); ?></td>
                                    <td><code><?php echo htmlspecialchars($row['imei_serial']); ?></code></td>
                                    <td><?php echo htmlspecialchars($row['customer_name'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_phone'] ?: '-'); ?></td>
                                    <td class="text-muted">
                                        <?php echo htmlspecialchars(substr($row['problem_description'], 0, 50)) . '...'; ?>
                                    </td>
                                    <td>Rs. <?php echo number_format($row['estimated_cost']); ?></td>
                                    <td class="text-success">Rs. <?php echo number_format($row['actual_cost']); ?></td>
                                    <td>
                                        <?php
                                        $status_class = 'badge-warning';
                                        if ($row['status'] == 'delivered')
                                            $status_class = 'badge-success';
                                        if ($row['status'] == 'in_repair')
                                            $status_class = 'badge-primary';
                                        if ($row['status'] == 'cancelled')
                                            $status_class = 'badge-danger';
                                        ?>
                                        <span
                                            class="badge <?php echo $status_class; ?>"><?php echo strtoupper(str_replace('_', ' ', $row['status'])); ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>

                                <?php elseif ($type == 'warranty'): ?>
                                    <td class="text-primary">#<?php echo $row['id']; ?></td>
                                    <td><?php echo $row['sale_id'] ?: 'N/A'; ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['product_name']); ?></td>
                                    <td><code><?php echo htmlspecialchars($row['imei_serial']); ?></code></td>
                                    <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_phone']); ?></td>
                                    <td><?php echo htmlspecialchars($row['brand_vendor']); ?></td>
                                    <td class="text-muted">
                                        <?php echo htmlspecialchars(substr($row['fault_description'], 0, 40)) . '...'; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = 'badge-warning';
                                        if ($row['status'] == 'approved')
                                            $status_class = 'badge-success';
                                        if ($row['status'] == 'rejected')
                                            $status_class = 'badge-danger';
                                        if ($row['status'] == 'processing')
                                            $status_class = 'badge-info';
                                        ?>
                                        <span
                                            class="badge <?php echo $status_class; ?>"><?php echo strtoupper($row['status']); ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>

                                <?php elseif ($type == 'vendors'): ?>
                                    <td class="text-primary">#<?php echo $row['id']; ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['company_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['contact_person'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email'] ?: '-'); ?></td>
                                    <td class="text-muted"><?php echo htmlspecialchars($row['address'] ?: 'N/A'); ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-records">
                    <i class="fas fa-inbox"></i>
                    <h3>No Records Found</h3>
                    <p>There are no records to display for this report.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="report-footer">
            <p><strong>Mobile Shop Management System</strong> | Generated automatically on
                <?php echo date('F d, Y \a\t h:i A'); ?>
            </p>
            <p class="text-muted" style="margin-top: 8px;">This is a computer-generated report. No signature required.
            </p>
        </div>
    </div>
</body>

</html>