<?php
/**
 * MOBILE SHOP MANAGEMENT SOFTWARE - CONSOLIDATED CORE
 * Architecture: Single-File / Procedural MySQLi / Premium UX
 * Compatibility: PHP 5.6+ / WAMP
 */

ob_start();
require_once('config.php');

// Security Check
if (!isset($conn)) {
    die("System Error: Configuration file missing or connection failed.");
}
/** @var mysqli $conn */
checkLogin();

// Ensure expenses table exists (Auto-Migration)
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    description VARCHAR(255) NOT NULL,
    vendor VARCHAR(100) DEFAULT 'N/A',
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    category VARCHAR(50) DEFAULT 'General',
    payment_method VARCHAR(50) DEFAULT 'Cash',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS expense_heads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS expense_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS expense_vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    contact_person VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message TEXT NOT NULL,
    type VARCHAR(20) DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS warranty_claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT DEFAULT NULL,
    product_name VARCHAR(255),
    imei_serial VARCHAR(50) NOT NULL,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    brand_vendor VARCHAR(100),
    fault_description TEXT,
    tracking_no VARCHAR(100),
    status ENUM('pending', 'sent_to_brand', 'received_from_brand', 'delivered_to_customer', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Patch for warranty_claims
$claims_patch = [
    'sale_id' => "INT DEFAULT NULL AFTER id",
    'product_name' => "VARCHAR(255) AFTER sale_id"
];
foreach ($claims_patch as $col => $def) {
    if (mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM warranty_claims LIKE '$col'")) == 0) {
        mysqli_query($conn, "ALTER TABLE warranty_claims ADD $col $def");
    }
}

// Comprehensive Patch System (Legacy MySQL Compatibility)
// 1. Patch for 'expenses' table
$expenses_cols = [
    'expense_head' => "VARCHAR(100) AFTER description",
    'vendor' => "VARCHAR(100) DEFAULT 'N/A' AFTER expense_head",
    'payment_method' => "VARCHAR(50) DEFAULT 'Cash' AFTER category"
];
foreach ($expenses_cols as $col => $def) {
    $check_col = mysqli_query($conn, "SHOW COLUMNS FROM expenses LIKE '$col'");
    if ($check_col && mysqli_num_rows($check_col) == 0) {
        mysqli_query($conn, "ALTER TABLE expenses ADD $col $def");
    }
}
// 2. Patch for 'expense_heads' to link categories and add created_at
$heads_patch = [
    'category_id' => "INT AFTER name",
    'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];
foreach ($heads_patch as $col => $def) {
    $check_h = mysqli_query($conn, "SHOW COLUMNS FROM expense_heads LIKE '$col'");
    if ($check_h && mysqli_num_rows($check_h) == 0) {
        mysqli_query($conn, "ALTER TABLE expense_heads ADD $col $def");
    }
}

// 4. Patch for 'suppliers' table
$suppliers_patch = [
    'product_name' => "VARCHAR(255) AFTER email",
    'product_quantity' => "INT DEFAULT 0 AFTER product_name"
];
foreach ($suppliers_patch as $col => $def) {
    $check_supp = mysqli_query($conn, "SHOW COLUMNS FROM suppliers LIKE '$col'");
    if ($check_supp && mysqli_num_rows($check_supp) == 0) {
        mysqli_query($conn, "ALTER TABLE suppliers ADD $col $def");
    }
}

// 2. Patch for 'expense_vendors' table
$vend_cols = [
    'contact_person' => "VARCHAR(100) AFTER name",
    'phone' => "VARCHAR(20) AFTER contact_person",
    'email' => "VARCHAR(100) AFTER phone",
    'address' => "TEXT AFTER email",
    'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];
foreach ($vend_cols as $col => $def) {
    $check_v_col = mysqli_query($conn, "SHOW COLUMNS FROM expense_vendors LIKE '$col'");
    if ($check_v_col && mysqli_num_rows($check_v_col) == 0) {
        mysqli_query($conn, "ALTER TABLE expense_vendors ADD $col $def");
    }
}

// 3. Patch for 'repairs' table
$rep_cols = [
    'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];
foreach ($rep_cols as $col => $def) {
    $check_r = mysqli_query($conn, "SHOW COLUMNS FROM repairs LIKE '$col'");
    if ($check_r && mysqli_num_rows($check_r) == 0) {
        mysqli_query($conn, "ALTER TABLE repairs ADD $col $def");
    }
}

// -- AJAX HANDLERS --
if (isset($_GET['ajax']) && $_GET['ajax'] == 'lookup') {
    $code = mysqli_real_escape_string($conn, $_GET['query']);
    $response = array('success' => false);

    $q = mysqli_query($conn, "SELECT p.*, b.name as brand, c.name as category 
                              FROM products p 
                              LEFT JOIN brands b ON p.brand_id = b.id 
                              LEFT JOIN categories c ON p.category_id = c.id 
                              WHERE p.model_no = '$code' LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        $p = mysqli_fetch_assoc($q);
        $response = array('success' => true, 'type' => 'product', 'data' => $p);
    } else {
        $q = mysqli_query($conn, "SELECT p.*, b.name as brand, c.name as category, it.imei_number
                                  FROM imei_tracking it
                                  JOIN products p ON it.product_id = p.id
                                  LEFT JOIN brands b ON p.brand_id = b.id 
                                  LEFT JOIN categories c ON p.category_id = c.id
                                  WHERE it.imei_number = '$code' LIMIT 1");
        if ($q && mysqli_num_rows($q) > 0) {
            $p = mysqli_fetch_assoc($q);
            $response = array('success' => true, 'type' => 'imei', 'data' => $p);
        }
    }
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// -- GLOBAL DATA HELPERS --
function get_count($sql)
{
    global $conn;
    $res = mysqli_query($conn, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        return array_shift($row);
    }
    return 0;
}

// -- POST ACTIONS --
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action == 'save_product') {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $model = mysqli_real_escape_string($conn, $_POST['model']);
        $cat = (int) $_POST['category_id'];
        $cost = (float) $_POST['cost'];
        $price = (float) $_POST['price'];
        $stock = (int) $_POST['stock'];
        $date = mysqli_real_escape_string($conn, $_POST['date']);
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            $id = (int) $_POST['id'];
            $sql = "UPDATE products SET name='$name', model_no='$model', category_id=$cat, cost_price=$cost, selling_price=$price, stock_quantity=$stock, created_at='$date' WHERE id=$id";
        } else {
            $sql = "INSERT INTO products (name, model_no, category_id, cost_price, selling_price, stock_quantity, created_at) VALUES ('$name', '$model', $cat, $cost, $price, $stock, '$date')";
        }
        mysqli_query($conn, $sql);
        $notif_msg = (isset($_POST['id']) && !empty($_POST['id'])) ? "Product updated: $name" : "New product added: $name";
        add_notification($notif_msg, 'success');
        header("Location: index.php?panel=inv&success=done");
        exit();
    }
    if ($action == 'delete_product') {
        $id = (int) $_POST['id'];
        mysqli_query($conn, "DELETE FROM products WHERE id=$id");
        add_notification("Product deleted (ID: $id)", 'warning');
        header("Location: index.php?panel=inv&success=deleted");
        exit();
    }

    if ($action == 'delete_purchase') {
        $purchase_id = (int) $_POST['purchase_id'];

        // Get all purchase items to adjust stock
        $items_query = mysqli_query($conn, "SELECT product_id, quantity FROM purchase_items WHERE purchase_id=$purchase_id");
        while ($item = mysqli_fetch_assoc($items_query)) {
            $product_id = $item['product_id'];
            $qty = $item['quantity'];
            // Reduce stock since we're deleting the purchase
            mysqli_query($conn, "UPDATE products SET stock_quantity = stock_quantity - $qty WHERE id=$product_id");
        }

        // Delete purchase items first (foreign key constraint)
        mysqli_query($conn, "DELETE FROM purchase_items WHERE purchase_id=$purchase_id");

        // Delete the purchase record
        mysqli_query($conn, "DELETE FROM purchases WHERE id=$purchase_id");

        add_notification("Purchase record deleted (ID: $purchase_id) - Stock adjusted", 'warning');
        header("Location: index.php?panel=purc&success=deleted");
        exit();
    }
    if ($action == 'delete_vendor') {
        $id = (int) $_POST['id'];
        mysqli_query($conn, "DELETE FROM suppliers WHERE id=$id");
        header("Location: index.php?panel=vend&success=deleted");
        exit();
    }

    // Unified Expense / Setup Handlers are defined further down to avoid conflict
    if ($action == 'update_expense_vend') {
        $id = (int) $_POST['id'];
        $name = mysqli_real_escape_string($conn, $_POST['vend_name']);
        $contact = mysqli_real_escape_string($conn, $_POST['contact_person']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $address = mysqli_real_escape_string($conn, $_POST['address']);
        if (
            mysqli_query($conn, "UPDATE expense_vendors SET name='$name', contact_person='$contact', 
                             phone='$phone', email='$email', address='$address' WHERE id=$id")
        ) {
            add_notification("Vendor Updated: $name", "info");
            header("Location: index.php?panel=expense_vends&success=vend_updated");
        } else {
            header("Location: index.php?panel=expense_vends&error=update_failed");
        }
        exit();
    }
    if ($action == 'delete_expense_vend') {
        $id = (int) $_POST['id'];
        mysqli_query($conn, "DELETE FROM expense_vendors WHERE id=$id");
        header("Location: index.php?panel=expense_vends&success=vend_deleted");
        exit();
    }

    if ($action == 'toggle_permission') {
        $role_id = (int) $_POST['role_id'];
        $permission_id = (int) $_POST['permission_id'];

        $check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM role_permissions WHERE role_id=$role_id AND permission_id=$permission_id");
        $exists = mysqli_fetch_assoc($check)['cnt'] > 0;

        if ($exists) {
            mysqli_query($conn, "DELETE FROM role_permissions WHERE role_id=$role_id AND permission_id=$permission_id");
        } else {
            mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($role_id, $permission_id)");
        }

        header("Location: index.php?panel=users&success=permission_updated");
        exit();
    }

    if ($action == 'add_user') {
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role_id = (int) $_POST['role_id'];

        // Fetch role name to maintain backward compatibility with 'role' enum
        $r_q = mysqli_query($conn, "SELECT name FROM roles WHERE id=$role_id");
        $r_name = ($r_q && mysqli_num_rows($r_q) > 0) ? mysqli_fetch_assoc($r_q)['name'] : 'staff';
        // Best effort map to enum or default to staff
        $enum_role = (in_array(strtolower($r_name), ['admin', 'staff'])) ? strtolower($r_name) : 'staff';

        // Using username as temporary full_name
        $sql = "INSERT INTO users (username, password, role_id, role, full_name, status, created_at) 
                VALUES ('$username', '$password', $role_id, '$enum_role', '$username', 'active', NOW())";

        if (mysqli_query($conn, $sql)) {
            // Close popup and reload parent
            echo "<script>if(window.opener){window.opener.location.reload(); window.close();}else{window.location.href='index.php?panel=users&success=user_created';}</script>";
        } else {
            echo "Error creating user: " . mysqli_error($conn);
        }
        exit();
    }

    if ($action == 'update_user_role') {
        $user_id = (int) $_POST['user_id'];
        $role_id = (int) $_POST['role_id'];

        $r_q = mysqli_query($conn, "SELECT name FROM roles WHERE id=$role_id");
        $r_name = ($r_q) ? mysqli_fetch_assoc($r_q)['name'] : 'staff';
        $enum_role = (in_array(strtolower($r_name), ['admin', 'staff'])) ? strtolower($r_name) : 'staff';

        mysqli_query($conn, "UPDATE users SET role_id=$role_id, role='$enum_role' WHERE id=$user_id");
        header("Location: index.php?panel=users&success=role_updated");
        exit();
    }

    if ($action == 'toggle_user_status') {
        $user_id = (int) $_POST['user_id'];
        $u_res = mysqli_query($conn, "SELECT status FROM users WHERE id=$user_id");
        if ($u_res && mysqli_num_rows($u_res) > 0) {
            $curr = mysqli_fetch_assoc($u_res)['status'];
            $new = ($curr == 'active') ? 'inactive' : 'active';
            mysqli_query($conn, "UPDATE users SET status='$new' WHERE id=$user_id");
            header("Location: index.php?panel=users&success=status_updated");
        } else {
            header("Location: index.php?panel=users&error=user_not_found");
        }
        exit();
    }

    if ($action == 'update_bulk_permissions') {
        $role_id = (int) $_POST['role_id'];
        $perms = isset($_POST['permissions']) ? $_POST['permissions'] : [];

        mysqli_query($conn, "DELETE FROM role_permissions WHERE role_id=$role_id");
        foreach ($perms as $p_id) {
            $p_id = (int) $p_id;
            mysqli_query($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES ($role_id, $p_id)");
        }
        header("Location: index.php?panel=users&success=permissions_saved");
        exit();
    }

    // Category Actions
    if ($action == 'add_category') {
        $name = mysqli_real_escape_string($conn, $_POST['category_name']);
        mysqli_query($conn, "INSERT INTO categories (name) VALUES ('$name')");
        add_notification("New category added: $name", 'success');
        header("Location: index.php?panel=categories&success=category_created");
        exit();
    }

    if ($action == 'update_category') {
        $id = (int) $_POST['category_id'];
        $name = mysqli_real_escape_string($conn, $_POST['category_name']);
        mysqli_query($conn, "UPDATE categories SET name='$name' WHERE id=$id");
        header("Location: index.php?panel=categories&success=category_updated");
        exit();
    }

    if ($action == 'delete_category') {
        $id = (int) $_POST['id'];
        // Check for products
        $check = mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE category_id = $id");
        $c = mysqli_fetch_assoc($check);
        if ($c['count'] > 0) {
            header("Location: index.php?panel=categories&error=has_products");
        } else {
            mysqli_query($conn, "DELETE FROM categories WHERE id=$id");
            header("Location: index.php?panel=categories&success=deleted");
        }
        exit();
    }

    // Expense Actions
    if ($action == 'add_expense') {
        $desc = mysqli_real_escape_string($conn, $_POST['description']);
        $head = mysqli_real_escape_string($conn, $_POST['expense_head']);
        $vendor = isset($_POST['vendor']) ? mysqli_real_escape_string($conn, $_POST['vendor']) : 'N/A';
        $amt = (float) $_POST['amount'];
        $cat = mysqli_real_escape_string($conn, $_POST['category']);
        $method = isset($_POST['payment_method']) ? mysqli_real_escape_string($conn, $_POST['payment_method']) : 'Cash';
        $date = mysqli_real_escape_string($conn, $_POST['expense_date']);

        if (
            mysqli_query($conn, "INSERT INTO expenses (title, description, expense_head, vendor, amount, expense_date, category, payment_method) 
                             VALUES ('$head', '$desc', '$head', '$vendor', $amt, '$date', '$cat', '$method')")
        ) {
            add_notification("New expense recorded: $amt (Head: $head)", 'warning');
            header("Location: index.php?panel=expenses&success=expense_added");
        } else {
            header("Location: index.php?panel=expenses&error=expense_failed");
        }
        exit();
    }

    if ($action == 'delete_expense') {
        $id = (int) $_POST['id'];
        mysqli_query($conn, "DELETE FROM expenses WHERE id=$id");
        header("Location: index.php?panel=expenses&success=expense_deleted");
        exit();
    }

    if ($action == 'delete_expense_cat') {
        $id = (int) $_POST['id'];
        // Check if any heads are linked
        $check = mysqli_query($conn, "SELECT COUNT(*) as count FROM expense_heads WHERE category_id = $id");
        $c = mysqli_fetch_assoc($check);
        if ($c['count'] > 0) {
            header("Location: index.php?panel=expense_cats&error=has_links");
        } else {
            mysqli_query($conn, "DELETE FROM expense_categories WHERE id=$id");
            header("Location: index.php?panel=expense_cats&success=deleted");
        }
        exit();
    }

    if ($action == 'delete_expense_head') {
        $id = (int) $_POST['id'];
        mysqli_query($conn, "DELETE FROM expense_heads WHERE id=$id");
        header("Location: index.php?panel=expense_heads&success=deleted");
        exit();
    }

    if ($action == 'add_expense_head') {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $cat_id = (int) $_POST['category_id'];
        mysqli_query($conn, "INSERT INTO expense_heads (name, category_id) VALUES ('$name', $cat_id)");
        header("Location: index.php?panel=expense_heads&success=saved");
        exit();
    }

    if ($action == 'update_expense_head') {
        $id = (int) $_POST['id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $cat_id = (int) $_POST['category_id'];
        mysqli_query($conn, "UPDATE expense_heads SET name='$name', category_id=$cat_id WHERE id=$id");
        header("Location: index.php?panel=expense_heads&success=saved");
        exit();
    }

    if ($action == 'add_expense_cat_new') {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        mysqli_query($conn, "INSERT INTO expense_categories (name) VALUES ('$name')");
        header("Location: index.php?panel=expense_cats&success=saved");
        exit();
    }

    if ($action == 'update_expense_cat_new') {
        $id = (int) $_POST['id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        mysqli_query($conn, "UPDATE expense_categories SET name='$name' WHERE id=$id");
        header("Location: index.php?panel=expense_cats&success=saved");
        exit();
    }

    if ($action == 'add_expense_vend') {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $contact = mysqli_real_escape_string($conn, $_POST['contact_person']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        mysqli_query($conn, "INSERT INTO expense_vendors (name, contact_person, phone) VALUES ('$name', '$contact', '$phone')");
        header("Location: index.php?panel=expense_vends&success=saved");
        exit();
    }

    if ($action == 'update_expense_vend') {
        $id = (int) $_POST['id'];
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $contact = mysqli_real_escape_string($conn, $_POST['contact_person']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        mysqli_query($conn, "UPDATE expense_vendors SET name='$name', contact_person='$contact', phone='$phone' WHERE id=$id");
        header("Location: index.php?panel=expense_vends&success=saved");
        exit();
    }

    if ($action == 'save_claim') {
        $sale_id = !empty($_POST['sale_id']) ? (int) $_POST['sale_id'] : "NULL";
        $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
        $imei = mysqli_real_escape_string($conn, $_POST['imei_serial']);
        $c_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
        $c_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
        $brand = mysqli_real_escape_string($conn, $_POST['brand_vendor']);
        $fault = mysqli_real_escape_string($conn, $_POST['fault_description']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);

        if (isset($_POST['id']) && !empty($_POST['id'])) {
            $id = (int) $_POST['id'];
            $sql = "UPDATE warranty_claims SET sale_id=$sale_id, product_name='$product_name', imei_serial='$imei', customer_name='$c_name', customer_phone='$c_phone', brand_vendor='$brand', fault_description='$fault', status='$status' WHERE id=$id";
        } else {
            $sql = "INSERT INTO warranty_claims (sale_id, product_name, imei_serial, customer_name, customer_phone, brand_vendor, fault_description, status) VALUES ($sale_id, '$product_name', '$imei', '$c_name', '$c_phone', '$brand', '$fault', '$status')";
        }

        if (mysqli_query($conn, $sql)) {
            add_notification("Claim record saved: $imei", 'info');
            header("Location: index.php?panel=claims&success=done");
        } else {
            header("Location: index.php?panel=claims&error=save_failed");
        }
        exit();
    }

    if ($action == 'delete_claim') {
        $id = (int) $_POST['id'];
        mysqli_query($conn, "DELETE FROM warranty_claims WHERE id=$id");
        add_notification("Claim record deleted (ID: $id)", 'warning');
        header("Location: index.php?panel=claims&success=deleted");
        exit();
    }

    if ($action == 'save_repair') {
        $device = mysqli_real_escape_string($conn, $_POST['device_name']);
        $imei = mysqli_real_escape_string($conn, $_POST['imei_serial']);
        $c_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
        $c_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
        $prob = mysqli_real_escape_string($conn, $_POST['problem_description']);
        $est = (float) $_POST['estimated_cost'];
        $act = (float) $_POST['actual_cost'];
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        $image = mysqli_real_escape_string($conn, $_POST['image']);

        if (isset($_POST['id']) && !empty($_POST['id'])) {
            $id = (int) $_POST['id'];
            $sql = "UPDATE repairs SET device_name='$device', imei_serial='$imei', customer_name='$c_name', customer_phone='$c_phone', problem_description='$prob', estimated_cost=$est, actual_cost=$act, status='$status', image='$image' WHERE id=$id";
        } else {
            $sql = "INSERT INTO repairs (device_name, imei_serial, customer_name, customer_phone, problem_description, estimated_cost, actual_cost, status, image) VALUES ('$device', '$imei', '$c_name', '$c_phone', '$prob', $est, $act, '$status', '$image')";
        }

        if (mysqli_query($conn, $sql)) {
            add_notification("Repair job updated: $device", 'info');
            header("Location: index.php?panel=rep&success=done");
        } else {
            header("Location: index.php?panel=rep&error=save_failed");
        }
        exit();
    }

    if ($action == 'delete_repair') {
        $id = (int) $_POST['id'];
        mysqli_query($conn, "DELETE FROM repairs WHERE id=$id");
        add_notification("Repair job deleted: #$id", 'warning');
        header("Location: index.php?panel=rep&success=deleted");
        exit();
    }
}

// -- METRICS --
$total_stock = get_count("SELECT SUM(stock_quantity) FROM products");
$today_sales = get_count("SELECT COUNT(*) FROM sales WHERE DATE(created_at) = CURDATE()");
$today_rev = get_count("SELECT SUM(paid_amount) FROM sales WHERE DATE(created_at) = CURDATE()");
$total_purchase = get_count("SELECT SUM(total_amount) FROM purchases WHERE MONTH(purchase_date) = MONTH(CURDATE()) AND YEAR(purchase_date) = YEAR(CURDATE())");
$pending_rep = get_count("SELECT COUNT(*) FROM repairs WHERE status != 'delivered'");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOBILE SHOP | Cloud Management</title>
    <!-- Assets -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

    <style>
        :root {
            /* Premium Light Theme Tokens */
            --primary: #4f46e5;
            --primary-glow: rgba(79, 70, 229, 0.1);
            --bg-dark: #f8fafc;
            --sidebar-dark: #ffffff;
            --surface-dark: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --hover-bg: #f1f5f9;
            --hover-text: #4f46e5;
            --blur: blur(20px);
            --radius-lg: 12px;
            --radius-md: 10px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --border: #e2e8f0;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            --card-shadow-hover: 0 10px 30px rgba(0, 0, 0, 0.08);
            --panel-padding: 30px;
            --card-padding: 25px;
            --section-gap: 25px;
            --outer-margin: 35px;

            /* Status Colors */
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        /* Essential Theme Adjustments */
        .sidebar {
            box-shadow: 1px 0 10px rgba(0, 0, 0, 0.03);
            border-right: 1px solid var(--border) !important;
        }

        .card-custom,
        .panel {
            background: var(--surface-dark) !important;
            border: 1px solid var(--border) !important;
            box-shadow: var(--card-shadow) !important;
            transition: var(--transition) !important;
            border-radius: var(--radius-lg) !important;
            padding: var(--card-padding) !important;
            margin-bottom: var(--section-gap) !important;
        }

        .panel {
            padding: var(--panel-padding) !important;
        }

        .card-custom:hover {
            box-shadow: var(--card-shadow-hover) !important;
            transform: translateY(-2px);
        }


        .form-control-custom,
        .btn-export {
            background: #ffffff !important;
            border: 1px solid #d1d5db !important;
            border-radius: 0.5rem !important;
            color: #111827 !important;
            font-weight: 500;
        }

        .nav-link-custom:hover {
            color: inherit !important;
            background: transparent !important;
        }

        .table-custom th {
            background: #f1f5f9;
            color: #1e293b;
            border-bottom: 2px solid #cbd5e1;
            font-weight: 700;
        }

        .table-custom td {
            border-bottom: 1px solid #e2e8f0;
            color: #0f172a;
        }

        .table-custom tr:hover td {
            background: var(--hover-bg) !important;
            color: var(--hover-text) !important;
        }

        code {
            color: #d946ef;
            background: #fae8ff;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .btn-export {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            /* Slightly larger */
            border-radius: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-main);
            transition: var(--transition);
        }

        .btn-export:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }

        .export-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-success-custom {
            background: var(--success);
            color: white;
        }

        .btn-success-custom:hover {
            background: #059669;
        }

        /* DataTables Custom Styling */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_processing,
        .dataTables_wrapper .dataTables_paginate {
            color: var(--text-main) !important;
            margin-bottom: 1rem;
        }

        .dataTables_wrapper .dataTables_filter input {
            background: #ffffff !important;
            border: 1px solid var(--border) !important;
            border-radius: 0.5rem !important;
            padding: 5px 12px !important;
            color: var(--text-main) !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
            border-radius: 0.5rem !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 0.5rem !important;
            color: var(--text-main) !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: var(--hover-bg) !important;
            color: var(--hover-text) !important;
            border-color: transparent !important;
        }

        .dataTables_length select {
            background: #ffffff !important;
            border: 1px solid var(--border) !important;
            border-radius: 0.4rem !important;
            color: var(--text-main) !important;
            padding: 4px 8px !important;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-dark);
            color: var(--text-main);
            overflow-x: hidden;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 280px;
            background: var(--sidebar-dark);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding: 2.5rem 1.5rem;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            flex-direction: column;
            z-index: 1000;
            overflow-y: auto;
            /* Enable vertical scrolling */
        }

        /* Custom Scrollbar for Sidebar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.05);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.1);
        }

        .brand-section {
            padding-bottom: 2.5rem;
            border-bottom: 1px solid var(--border);
            margin-bottom: 2rem;
        }

        .brand-section h2 {
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 1rem 1.25rem;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            transition: var(--transition);
            margin-bottom: 0.5rem;
            cursor: pointer;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
        }

        .nav-link-custom:hover {
            background: var(--hover-bg);
            color: var(--hover-text);
        }

        .nav-link-custom.active {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 10px 15px -3px var(--primary-glow);
        }

        /* Main Content Styling */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: var(--outer-margin);
            width: calc(100% - 280px);
            transition: var(--transition);
        }

        /* Responsive Breakpoints */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 260px;
            }

            .sidebar.active {
                transform: translateX(0);
                box-shadow: 20px 0 50px rgba(0, 0, 0, 0.5);
            }

            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }

            .panel,
            .card-custom {
                margin-left: 0 !important;
                padding: 20px !important;
                margin-bottom: 20px !important;
            }

            .mobile-header {
                display: flex !important;
            }
        }

        .mobile-header {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            background: var(--surface-dark);
            border-bottom: 1px solid var(--border);
            z-index: 900;
            align-items: center;
            padding: 0 1.5rem;
            justify-content: space-between;
            backdrop-filter: var(--blur);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 950;
            backdrop-filter: blur(4px);
        }

        .sidebar-overlay.active {
            display: block;
        }

        .metric-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            background: var(--primary-glow);
            color: var(--primary);
        }

        .metric-card {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .metric-card h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .metric-value {
            font-size: clamp(1.5rem, 2.5vw, 2.25rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Table Styling */
        .table-container-custom {
            width: 100%;
            margin: var(--section-gap) 0;
            padding: 0;
            overflow: visible;
        }

        .table-custom {
            color: var(--text-main);
            width: 100% !important;
            border-collapse: separate;
            border-spacing: 0 0.5rem;
            table-layout: auto;
        }

        .table-custom thead th {
            color: var(--text-muted);
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.85rem;
            /* Increased from 0.75rem */
            letter-spacing: 0.05em;
            padding: 1rem;
            background: var(--surface-dark);
            border-bottom: 1px solid var(--border);
        }

        .table-custom tbody td {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
            white-space: normal;
        }

        .table-custom td div,
        .table-custom td span {
            white-space: normal;
        }

        /* Button Styling */
        .btn-custom {
            padding: 0.6rem 1.25rem;
            border-radius: 0.5rem;
            font-weight: 600;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .btn-primary-custom {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }

        .btn-secondary-custom {
            background: #ffffff;
            color: #4b5563;
            border: 1px solid #e5e7eb;
        }

        /* Panel Visibility */
        .panel {
            display: none;
        }

        .panel.active {
            display: block;
            animation: slideIn 0.4s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Modal Customization */
        .modal-content-custom {
            background: #ffffff;
            padding: 2rem;
            border-radius: 1rem;
            border: none;
            color: var(--text-main);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        /* Layout Container */
        .content-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }

        .compact-search-area {
            background: var(--surface-dark);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            padding: 20px 25px;
            margin-bottom: var(--section-gap);
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
            box-shadow: var(--card-shadow);
        }

        .compact-search-area form {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            width: 100%;
            margin-bottom: 0 !important;
        }

        .compact-search-area .search-input-group {
            flex: 1;
            max-width: 450px;
            min-width: 250px;
        }

        .compact-search-area .date-input-group {
            width: 180px;
        }

        .compact-search-area .form-control-custom {
            margin-top: 0 !important;
            padding: 0.7rem 1.1rem !important;
        }

        @media (max-width: 768px) {
            .compact-search-area {
                padding: 15px;
            }

            .compact-search-area form {
                flex-direction: column;
            }

            .search-input-group,
            .date-input-group {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 100% !important;
            }

            .compact-search-area .ms-auto {
                margin-left: 0 !important;
                width: 100%;
            }

            .compact-search-area button {
                width: 100%;
            }
        }

        .compact-search-area label {
            margin-top: 0 !important;
            margin-bottom: 5px;
            font-size: 0.75rem;
        }

        .form-control-custom:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 4px var(--primary-glow) !important;
            outline: none !important;
            transform: translateY(-1px);
        }

        /* Checkbox Customization */
        .form-check-custom {
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .form-check-custom .form-check-input {
            margin: 0;
            width: 1.1rem;
            height: 1.1rem;
            border-radius: 4px;
            border: 1px solid #d1d5db;
        }

        label {
            font-size: 0.9rem;
            /* Increased from 0.85rem */
            font-weight: 700;
            /* Increased from 600 */
            color: var(--text-muted);
            margin-top: 1rem;
            display: block;
        }

        .badge-status {
            font-size: 0.85rem;
            /* Increased from 0.7rem */
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        /* Product Card Glassmorphism */
        .product-card {
            background: var(--surface-dark) !important;
            backdrop-filter: var(--blur);
            border: 1px solid rgba(255, 255, 255, 0.5) !important;
            border-radius: var(--radius-lg);
            transition: var(--transition);
            overflow: hidden;
            position: relative;
            box-shadow: var(--card-shadow);
        }


        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
        }

        .product-img-wrapper {
            width: 100%;
            height: 180px;
            overflow: hidden;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }


        .product-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .product-card:hover .product-img {
            transform: scale(1.1);
        }

        .category-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--primary);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 700;
            z-index: 10;
        }

        .product-info {
            padding: 20px;
        }

        @media (max-width: 768px) {
            .table-custom thead {
                display: none;
            }

            .table-custom,
            .table-custom tbody,
            .table-custom tr,
            .table-custom td {
                display: block;
                width: 100%;
            }

            .table-custom tr {
                margin-bottom: 1rem;
                border: 1px solid var(--border);
                border-radius: 0.5rem;
                padding: 0.5rem;
                background: var(--surface-light);
            }

            .table-custom td {
                text-align: right;
                padding: 0.75rem 1rem !important;
                position: relative;
                border-bottom: 1px solid var(--border) !important;
            }

            .table-custom td::before {
                content: attr(data-label);
                position: absolute;
                left: 1rem;
                font-weight: 700;
                color: var(--text-muted);
                text-transform: uppercase;
                font-size: 0.75rem;
            }
        }

        .product-name {
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 0.25rem;
            color: var(--text-main);
        }

        .product-model {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 0.75rem;
        }

        .product-price {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--primary);
        }

        /* Dashboard Header Custom Styling */
        .dashboard-header {
            background: var(--surface-dark);
            margin: 0 0 var(--section-gap) 0;
            padding: 25px 30px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            backdrop-filter: var(--blur);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--card-shadow);
        }

        .header-search-container {
            flex: 1;
            max-width: 500px;
            margin: 0 2rem;
            position: relative;
        }

        .header-search-container input {
            padding-left: 3rem !important;
            margin-top: 0 !important;
        }

        .header-search-container i {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            z-index: 5;
        }

        @media (max-width: 992px) {
            .dashboard-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
                padding: 20px;
            }

            .dashboard-header>div:last-child {
                width: 100%;
            }

            .export-group {
                width: 100%;
                justify-content: center;
            }

            .btn-export {
                flex: 1;
                justify-content: center;
                min-width: 80px;
                font-size: 0.75rem;
                padding: 0.5rem 0.75rem;
            }

            .btn-custom {
                width: 100%;
                justify-content: center;
            }

            .header-search-container {
                max-width: 100%;
                margin: 0;
                order: 3;
            }
        }
    </style>
</head>

<body>

    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div class="mobile-header">
        <h2 class="m-0 fs-5"><i class="fas fa-mobile-alt me-2 text-primary"></i> MOBILE SHOP</h2>
        <button class="btn btn-primary-custom" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <aside class="sidebar">
        <div class="brand-section">
            <h2><i class="fas fa-mobile-alt"></i> MOBILE SHOP</h2>
        </div>

        <?php if (hasPermission('view_dashboard')): ?>
                <button class="nav-link-custom active" onclick="showP('dash', this)">
                    <i class="fas fa-home"></i> Dashboard
                </button>
        <?php endif; ?>

        <?php if (hasPermission('manage_products')): ?>
                <button class="nav-link-custom" onclick="showP('inv', this)">
                    <i class="fas fa-box"></i> Product
                </button>
                <button class="nav-link-custom" onclick="showP('categories', this)">
                    <i class="fas fa-tags"></i> Product Categories
                </button>
        <?php endif; ?>

        <?php if (hasPermission('manage_purchases')): ?>
                <button class="nav-link-custom" onclick="showP('purc', this)">
                    <i class="fas fa-cart-shopping"></i> Purchases
                </button>
        <?php endif; ?>

        <?php if (hasPermission('manage_sales')): ?>
                <button class="nav-link-custom" onclick="showP('new_s', this)">
                    <i class="fas fa-mobile-alt"></i> New Sales
                </button>
                <button class="nav-link-custom" onclick="showP('used_s', this)">
                    <i class="fas fa-retweet"></i> Used Sales
                </button>
        <?php endif; ?>

        <?php if (hasPermission('manage_repairs')): ?>
                <button class="nav-link-custom" onclick="showP('rep', this)">
                    <i class="fas fa-tools"></i> Repairs
                </button>
                <button class="nav-link-custom" onclick="showP('claims', this)">
                    <i class="fas fa-shield-alt"></i> Warranty Claims
                </button>
        <?php endif; ?>

        <?php if (hasPermission('manage_vendors')): ?>
                <button class="nav-link-custom" onclick="showP('vend', this)">
                    <i class="fas fa-truck"></i> Vendors
                </button>
        <?php endif; ?>



        <?php if (hasPermission('manage_sales')): ?>
                <button class="nav-link-custom" onclick="showP('expenses', this)">
                    <i class="fas fa-receipt"></i> Expenses
                </button>
                <button class="nav-link-custom" onclick="showP('expense_heads', this)">
                    <i class="fas fa-heading"></i> Expense Heads
                </button>
                <button class="nav-link-custom" onclick="showP('expense_cats', this)">
                    <i class="fas fa-folder-tree"></i> Expense Categories
                </button>
                <button class="nav-link-custom" onclick="showP('expense_vends', this)">
                    <i class="fas fa-truck-ramp-box"></i> Expense Vendors
                </button>
        <?php endif; ?>

        <!-- Separator for Admin Section -->
        <div style="border-top: 1px solid var(--border); margin: 1rem 0;"></div>

        <div
            style="padding: 0.5rem 1.25rem; color: var(--text-muted); font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
            <i class="fas fa-cog"></i> Settings
        </div>

        <?php if (hasPermission('manage_users')): ?>
                <button class="nav-link-custom" onclick="showP('users', this)">
                    <i class="fas fa-user-shield"></i> Users & Roles
                </button>
        <?php else: ?>
                <button class="nav-link-custom" style="opacity: 0.5; cursor: not-allowed;" disabled
                    title="Admin access required">
                    <i class="fas fa-lock"></i> Users & Roles
                </button>
        <?php endif; ?>



        <div style="flex-grow:1;"></div>


        <a href="logout.php" class="nav-link-custom" style="color:#ef4444;">
            <i class="fas fa-power-off"></i> Logout
        </a>
    </aside>

    <main class="main-content">
        <div class="content-wrapper">
            <!-- Global Feedback System -->
            <?php if (isset($_GET['success']) || isset($_GET['error'])): ?>
                    <div style="position: sticky; top: 0; z-index: 1050; margin-bottom: 2rem;">
                        <?php if (isset($_GET['success'])): ?>
                                <div class="alert alert-success border-0 shadow-sm d-flex align-items-center fade show">
                                    <i class="fas fa-check-circle me-3 fa-lg"></i>
                                    <div>
                                        <strong>Success!</strong>
                                        <?php
                                        $succ_map = [
                                            'expense_added' => 'Expense recorded successfully',
                                            'expense_deleted' => 'Expense record deleted',
                                            'deleted' => 'Record deleted successfully',
                                            'done' => 'Record saved successfully'
                                        ];
                                        echo isset($succ_map[$_GET['success']]) ? $succ_map[$_GET['success']] : 'Your action was completed.';
                                        ?>
                                    </div>
                                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                                </div>
                        <?php endif; ?>
                        <?php if (isset($_GET['error'])): ?>
                                <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center fade show">
                                    <i class="fas fa-exclamation-triangle me-3 fa-lg"></i>
                                    <div>
                                        <strong>Operation Failed:</strong>
                                        <?php
                                        $err_map = [
                                            'vend_failed' => 'Vendor registration failed',
                                            'update_failed' => 'Vendor update failed',
                                            'expense_failed' => 'Expense recording failed',
                                            'has_links' => 'Cannot delete: Category has linked Expense Heads',
                                            'has_products' => 'Cannot delete: Category has active products in stock'
                                        ];
                                        $msg = isset($err_map[$_GET['error']]) ? $err_map[$_GET['error']] : 'Something went wrong';
                                        echo "<strong>$msg</strong>" . (isset($conn) && mysqli_error($conn) ? ": " . mysqli_error($conn) : "");
                                        ?>
                                    </div>
                                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                                </div>
                        <?php endif; ?>
                    </div>
            <?php endif; ?>
            <!-- Dashboard Panel -->
            <div id="dash" class="panel active">
                <div class="dashboard-header">
                    <div>
                        <h1 class="fw-bold m-0" style="font-size: 1.75rem;">All Features Dashboard</h1>
                        <p class="text-muted m-0">Welcome back, manage your mobile shop features here.</p>
                    </div>


                    <div class="d-flex align-items-center gap-2">
                        <!-- Notifications -->
                        <?php $notif_count = get_count("SELECT COUNT(*) FROM notifications WHERE is_read=0"); ?>
                        <div class="position-relative me-2 dropdown">
                            <button class="btn btn-sm" id="notifDropdown" data-bs-toggle="dropdown"
                                aria-expanded="false"
                                style="background: var(--hover-bg); border:none; padding: 0.6rem 0.9rem; border-radius: 0.75rem; color: var(--text-main);">
                                <i class="fas fa-bell"></i>
                                <?php if ($notif_count > 0): ?>
                                        <span
                                            class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                            style="font-size: 0.6rem;">
                                            <?php echo $notif_count; ?>
                                        </span>
                                <?php endif; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0"
                                aria-labelledby="notifDropdown"
                                style="width: 320px; max-height: 400px; overflow-y: auto; border-radius: 1rem; margin-top: 10px;">
                                <li>
                                    <h6 class="dropdown-header fw-bold">Recent Activity</h6>
                                </li>
                                <?php
                                $n_res = mysqli_query($conn, "SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10");
                                while ($n = mysqli_fetch_assoc($n_res)):
                                    $icon = 'info-circle';
                                    $color = 'text-primary';
                                    if ($n['type'] == 'success') {
                                        $icon = 'check-circle';
                                        $color = 'text-success';
                                    }
                                    if ($n['type'] == 'warning') {
                                        $icon = 'exclamation-triangle';
                                        $color = 'text-warning';
                                    }
                                    if ($n['type'] == 'alert') {
                                        $icon = 'bell';
                                        $color = 'text-danger';
                                    }
                                    ?>
                                        <li>
                                            <a class="dropdown-item d-flex gap-2 align-items-start py-3 border-bottom" href="#"
                                                style="white-space: normal;">
                                                <div class="<?php echo $color; ?> mt-1"><i
                                                        class="fas fa-<?php echo $icon; ?>"></i>
                                                </div>
                                                <div class="w-100">
                                                    <div class="small fw-semibold">
                                                        <?php echo htmlspecialchars($n['message']); ?>
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.7rem; margin-top: 4px;">
                                                        <?php echo date('M d, H:i', strtotime($n['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                <?php endwhile; ?>
                            </ul>
                        </div>

                        <div class="user-profile-badge d-none d-sm-flex"
                            style="background: var(--primary); color: white; padding: 0.6rem 1.25rem; border-radius: 0.75rem; font-weight: 600; font-size: 0.85rem; gap: 8px; align-items: center;">
                            <i class="fas fa-user-shield"></i>
                            <?php echo isset($_SESSION['role_name']) ? $_SESSION['role_name'] : 'User'; ?>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mb-5">
                    <div class="col-md-3">
                        <div class="card-custom metric-card">
                            <div class="metric-icon"><i class="fas fa-box"></i></div>
                            <h3>Total Stock</h3>
                            <div class="metric-value">
                                <?php echo $total_stock; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card-custom metric-card">
                            <div class="metric-icon"><i class="fas fa-shopping-cart"></i></div>
                            <h3>Today Sales</h3>
                            <div class="metric-value">
                                <?php echo $today_sales; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card-custom metric-card">
                            <div class="metric-icon"><i class="fas fa-wallet"></i></div>
                            <h3>Today Revenue</h3>
                            <div class="metric-value">Rs. <?php echo number_format($today_rev); ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card-custom metric-card">
                            <div class="metric-icon"><i class="fas fa-cash-register"></i></div>
                            <h3>Monthly Purchases</h3>
                            <div class="metric-value">Rs. <?php echo number_format($total_purchase); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Premium Inventory Section -->
                <div class="mb-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="fw-bold m-0 text-main"><i class="fas fa-gem text-primary me-2"></i> Premium Inventory
                        </h2>
                        <button class="btn btn-sm btn-secondary-custom"
                            onclick="showP('inv', document.querySelector('[onclick*=\'inv\']'))">View All
                            Products</button>
                    </div>
                    <div class="row g-4">
                        <?php
                        $p_res = mysqli_query($conn, "SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC LIMIT 4");
                        if (mysqli_num_rows($p_res) > 0):
                            while ($p = mysqli_fetch_assoc($p_res)):
                                $img = !empty($p['image']) ? $p['image'] : 'https://placehold.co/400x300/3730a3/white?text=' . urlencode($p['name']);
                                ?>
                                        <div class="col-md-3">
                                            <div class="product-card">
                                                <div class="product-img-wrapper">
                                                    <span
                                                        class="category-badge"><?php echo htmlspecialchars($p['cat_name'] ?: 'General'); ?>
                                                    </span>
                                                    <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($p['name']); ?>"
                                                        class="product-img">
                                                </div>
                                                <div class="product-info">
                                                    <div class="product-name text-truncate">
                                                        <?php echo htmlspecialchars($p['name']); ?>
                                                    </div>
                                                    <div class="product-model text-truncate small">
                                                        <?php echo htmlspecialchars($p['model_no'] ?: 'Standard Edition'); ?>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                                        <div class="product-price">Rs. <?php echo number_format($p['selling_price']); ?>
                                                        </div>
                                                        <div
                                                            class="small fw-bold <?php echo $p['stock_quantity'] > 5 ? 'text-success' : 'text-danger'; ?>">
                                                            Qty:
                                                            <?php echo $p['stock_quantity']; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                <?php endwhile; else: ?>
                                <div class="col-12">
                                    <div class="card-custom p-4 text-center text-muted">No products found in inventory.</div>
                                </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Live Lab Repairs Section -->
                <div class="mb-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="fw-bold m-0 text-main"><i class="fas fa-microchip text-primary me-2"></i> Live Lab
                            Repairs</h2>
                        <button class="btn btn-sm btn-secondary-custom"
                            onclick="showP('rep', document.querySelector('[onclick*=\'rep\']'))">View Repair
                            Lab</button>
                    </div>
                    <div class="row g-4">
                        <?php
                        $r_res = mysqli_query($conn, "SELECT * FROM repairs WHERE status != 'delivered' AND status != 'cancelled' ORDER BY id DESC LIMIT 4");
                        if (mysqli_num_rows($r_res) > 0):
                            while ($r = mysqli_fetch_assoc($r_res)):
                                $r_img = !empty($r['image']) ? $r['image'] : 'https://placehold.co/400x300/3730a3/white?text=' . urlencode($r['device_name']);
                                ?>
                                        <div class="col-md-3">
                                            <div class="product-card">
                                                <div class="product-img-wrapper">
                                                    <span class="category-badge bg-warning">
                                                        <?php echo strtoupper($r['status']); ?>
                                                    </span>
                                                    <img src="<?php echo $r_img; ?>"
                                                        alt="<?php echo htmlspecialchars($r['device_name']); ?>" class="product-img">
                                                </div>
                                                <div class="product-info">
                                                    <div class="product-name text-truncate">
                                                        <?php echo htmlspecialchars($r['device_name']); ?>
                                                    </div>
                                                    <div class="small text-muted text-truncate mb-2">
                                                        <?php echo htmlspecialchars($r['problem_description']); ?>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div class="fw-bold text-primary small">Rs.
                                                            <?php echo number_format($r['estimated_cost']); ?>
                                                        </div>
                                                        <div class="small text-muted">Job #
                                                            <?php echo $r['id']; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                <?php endwhile; else: ?>
                                <div class="col-12">
                                    <div class="card-custom p-4 text-center text-muted">No active repairs in the lab.</div>
                                </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-custom">
                    <h2 class="fw-bold mb-4">Recent Transactions</h2>
                    <div class="table-container-custom">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Inv #</th>
                                    <th>Customer</th>
                                    <th>Product</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q = mysqli_query($conn, "SELECT s.*, c.name as cust, p.name as prod FROM sales s JOIN sale_items si ON s.id=si.sale_id JOIN products p ON si.product_id=p.id LEFT JOIN customers c ON s.customer_id=c.id ORDER BY s.id DESC LIMIT 5");
                                while ($r = mysqli_fetch_assoc($q)) {
                                    $cust = !empty($r['customer_name']) ? $r['customer_name'] : ($r['cust'] ? $r['cust'] : 'Walk-in');
                                    $inv_no = !empty($r['sale_invoice_id']) ? $r['sale_invoice_id'] : '#' . $r['id'];
                                    echo "<tr>
                                        <td data-label='Date'>" . date('d M', strtotime($r['created_at'])) . "</td>
                                        <td data-label='Inv #'><span class='badge bg-light text-dark'>$inv_no</span></td>
                                        <td data-label='Customer'><div class='fw-bold'>$cust</div></td>
                                        <td data-label='Product'>{$r['prod']}</td>
                                        <td data-label='Amount' class='fw-bold text-primary'>Rs. " . number_format($r['paid_amount']) . "</td>
                                        <td data-label='Status'><span class='badge-status badge-success'>Completed</span></td>
                                      </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Inventory Panel -->
            <div id="inv" class="panel">
                <div class="dashboard-header">
                    <div>
                        <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                class="fas fa-boxes text-primary me-2"></i> Product Inventory</h1>
                        <p class="text-muted m-0">Manage and track your mobile stock.</p>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <div class="export-group">
                            <button class="btn-export" onclick="exportTable('inv-table', 'excel')"><i
                                    class="fas fa-file-excel text-success"></i> Excel</button>
                            <button class="btn-export" onclick="exportTable('inv-table', 'pdf')"><i
                                    class="fas fa-file-pdf text-danger"></i> PDF</button>
                            <button class="btn-export" onclick="exportTable('inv-table', 'word')"><i
                                    class="fas fa-file-word text-primary"></i> Word</button>
                        </div>
                        <button class="btn-custom btn-secondary-custom"
                            onclick="window.open('report_viewer.php?type=products', '_blank')">
                            <i class="fas fa-print"></i> Reports
                        </button>
                        <button class="btn-custom btn-primary-custom"
                            onclick="window.open('add_product.php', 'AddProduct', 'width=800,height=900')">
                            <i class="fas fa-plus"></i> Add Product
                        </button>
                    </div>
                </div>

                <div class="compact-search-area">
                    <form action="index.php" method="GET">
                        <input type="hidden" name="panel" value="inv">
                        <div class="search-input-group">
                            <label class="text-muted fw-bold">Search Product</label>
                            <input type="text" name="search" class="form-control-custom" placeholder="Name or model..."
                                value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">From</label>
                            <input type="date" name="from_date" class="form-control-custom"
                                value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">To</label>
                            <input type="date" name="to_date" class="form-control-custom"
                                value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">
                        </div>
                        <div class="ms-auto pt-4">
                            <button type="submit" class="btn-custom btn-primary-custom px-4">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                        <?php if (!empty($_GET['search']) || !empty($_GET['from_date']) || !empty($_GET['to_date'])): ?>
                                <div class="ms-2 pt-4">
                                    <a href="index.php?panel=inv" class="btn btn-sm btn-secondary-custom p-2 px-3">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="card-custom">

                    <div class="table-container-custom">
                        <table class="table-custom" id="inv-table">
                            <thead>
                                <tr>
                                    <th>Date Added</th>
                                    <th>Model No</th>
                                    <th>Product Name</th>
                                    <th>Category</th>
                                    <th>Selling Price</th>
                                    <th>Sold</th>
                                    <th>Remaining Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $where = "WHERE 1=1";
                                if (!empty($_GET['search'])) {
                                    $s = mysqli_real_escape_string($conn, $_GET['search']);
                                    $where .= " AND (p.name LIKE '%$s%' OR p.model_no LIKE '%$s%')";
                                }
                                if (!empty($_GET['from_date'])) {
                                    $from = mysqli_real_escape_string($conn, $_GET['from_date']);
                                    $where .= " AND DATE(p.created_at) >= '$from'";
                                }
                                if (!empty($_GET['to_date'])) {
                                    $to = mysqli_real_escape_string($conn, $_GET['to_date']);
                                    $where .= " AND DATE(p.created_at) <= '$to'";
                                }
                                $q = mysqli_query($conn, "SELECT p.*, c.name as category_name, 
                                                              (SELECT COALESCE(SUM(si.quantity), 0) FROM sale_items si WHERE si.product_id = p.id) as sold_qty
                                                      FROM products p 
                                                      LEFT JOIN categories c ON p.category_id = c.id 
                                                      $where 
                                                      ORDER BY p.id DESC");
                                while ($r = mysqli_fetch_assoc($q)) {
                                    $status_class = ($r['stock_quantity'] > 5) ? 'badge-success' : 'badge-warning';
                                    $status_text = ($r['stock_quantity'] > 5) ? 'In Stock' : 'Low Stock';
                                    $cat_display = $r['category_name'] ? "<span class='badge bg-info'>{$r['category_name']}</span>" : "<span class='text-muted small'>Uncategorized</span>";
                                    $sold_display = (int) $r['sold_qty'] > 0 ? "<span class='badge bg-success'>{$r['sold_qty']}</span>" : "<span class='text-muted'>0</span>";
                                    $p_json = htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8');
                                    echo "<tr>
                                        <td data-label='Date Added'><div class='fw-bold' style='color: var(--text-main);'>" . date('d M, Y', strtotime($r['created_at'])) . "</div></td>
                                        <td data-label='Model No'><code>{$r['model_no']}</code></td>
                                        <td data-label='Product Name' class='fw-bold'>{$r['name']}</td>
                                        <td data-label='Category'>$cat_display</td>
                                        <td data-label='Selling Price' class='fw-bold'>Rs. " . number_format($r['selling_price']) . "</td>
                                        <td data-label='Sold'>$sold_display</td>
                                        <td data-label='Stock'><span class='badge bg-primary'>{$r['stock_quantity']}</span></td>
                                        <td data-label='Status'><span class='badge-status $status_class'>$status_text</span></td>
                                        <td data-label='Actions'>
                                            <div class='d-flex gap-2'>
                                                <button class='btn btn-sm btn-secondary-custom' onclick=\"window.open('add_product.php?id={$r['id']}', 'EditProduct', 'width=800,height=900')\">
                                                    <i class='fas fa-edit'></i>
                                                </button>
                                                <form action='index.php' method='POST' onsubmit='return confirm(\"Are you sure?\")' style='display:inline;'>
                                                    <input type='hidden' name='action' value='delete_product'>
                                                    <input type='hidden' name='id' value='{$r['id']}'>
                                                    <button type='submit' class='btn btn-sm btn-secondary-custom text-danger'>
                                                        <i class='fas fa-trash'></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                      </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Purchases Panel -->
            <div id="purc" class="panel">
                <div class="dashboard-header">
                    <div>
                        <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                class="fas fa-file-invoice-dollar text-primary me-2"></i> Purchase Ledger</h1>
                        <p class="text-muted m-0">Track history of all wholesale purchases.</p>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <div class="export-group">
                            <button class="btn-export" onclick="exportTable('purc-table', 'excel')"><i
                                    class="fas fa-file-excel text-success"></i> Excel</button>
                            <button class="btn-export" onclick="exportTable('purc-table', 'pdf')"><i
                                    class="fas fa-file-pdf text-danger"></i> PDF</button>
                            <button class="btn-export" onclick="exportTable('purc-table', 'word')"><i
                                    class="fas fa-file-word text-primary"></i> Word</button>
                        </div>
                        <button class="btn-custom btn-secondary-custom"
                            onclick="window.open('report_viewer.php?type=purchases', '_blank')">
                            <i class="fas fa-print"></i> Reports
                        </button>
                        <button class="btn-custom btn-primary-custom"
                            onclick="window.open('add_purchase.php', 'AddPurchase', 'width=900,height=900')">
                            <i class="fas fa-plus"></i> Record Purchase
                        </button>
                    </div>
                </div>

                <div class="compact-search-area">
                    <form action="index.php" method="GET">
                        <input type="hidden" name="panel" value="purc">
                        <div class="search-input-group">
                            <label class="text-muted fw-bold">Search Record</label>
                            <input type="text" name="search" class="form-control-custom"
                                placeholder="Vendor or product..."
                                value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">From</label>
                            <input type="date" name="from_date" class="form-control-custom"
                                value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">To</label>
                            <input type="date" name="to_date" class="form-control-custom"
                                value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">
                        </div>
                        <div class="ms-auto pt-4 d-flex gap-2">
                            <button type="submit" class="btn-custom btn-primary-custom px-4">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if (!empty($_GET['search']) || !empty($_GET['from_date']) || !empty($_GET['to_date'])): ?>
                                    <a href="index.php?panel=purc" class="btn btn-sm btn-secondary-custom p-2 px-3">
                                        <i class="fas fa-undo"></i>
                                    </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="card-custom">

                    <div class="table-container-custom">
                        <table class="table-custom" id="purc-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Vendor</th>
                                    <th>Category</th>
                                    <th>Product Name</th>
                                    <th>Quantity</th>
                                    <th>Unit Cost</th>
                                    <th>Total Cost</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $where = "WHERE 1=1";
                                if (!empty($_GET['search'])) {
                                    $s = mysqli_real_escape_string($conn, $_GET['search']);
                                    $where .= " AND (v.company_name LIKE '%$s%' OR pr.name LIKE '%$s%')";
                                }
                                if (!empty($_GET['from_date'])) {
                                    $from = mysqli_real_escape_string($conn, $_GET['from_date']);
                                    $where .= " AND DATE(p.purchase_date) >= '$from'";
                                }
                                if (!empty($_GET['to_date'])) {
                                    $to = mysqli_real_escape_string($conn, $_GET['to_date']);
                                    $where .= " AND DATE(p.purchase_date) <= '$to'";
                                }
                                $q = mysqli_query($conn, "SELECT p.id as purchase_id, pi.id as item_id, p.purchase_date, v.company_name, pr.name as prod, c.name as category_name, pi.quantity, pi.cost_price, pi.subtotal 
                                                      FROM purchases p 
                                                      JOIN suppliers v ON p.supplier_id = v.id 
                                                      JOIN purchase_items pi ON p.id = pi.purchase_id 
                                                      JOIN products pr ON pi.product_id = pr.id 
                                                      LEFT JOIN categories c ON pr.category_id = c.id
                                                      $where ORDER BY p.id DESC");
                                while ($r = mysqli_fetch_assoc($q)) {
                                    $cat_display = $r['category_name'] ? "<span class='badge bg-info'>{$r['category_name']}</span>" : "<span class='text-muted small'>-</span>";
                                    echo "<tr>
                                        <td data-label='Date'><div class='fw-semibold'>" . date('d M, Y', strtotime($r['purchase_date'])) . "</div></td>
                                        <td data-label='Vendor' class='text-primary fw-bold'>{$r['company_name']}</td>
                                        <td data-label='Category'>$cat_display</td>
                                        <td data-label='Product Name'>{$r['prod']}</td>
                                        <td data-label='Quantity'>{$r['quantity']}</td>
                                        <td data-label='Unit Cost'>Rs. " . number_format($r['cost_price']) . "</td>
                                        <td data-label='Total Cost' class='fw-bold text-success'>Rs. " . number_format($r['subtotal']) . "</td>
                                        <td data-label='Actions'>
                                            <div class='d-flex gap-2'>
                                                <button class='btn btn-sm btn-secondary-custom' onclick=\"alert('Edit feature coming soon! For now, you can delete and re-add the purchase.')\" title='Edit Purchase (Coming Soon)'>
                                                    <i class='fas fa-edit'></i>
                                                </button>
                                                <form action='index.php' method='POST' onsubmit='return confirm(\"Delete this purchase record? This will reduce stock levels.\")' style='display:inline;'>
                                                    <input type='hidden' name='action' value='delete_purchase'>
                                                    <input type='hidden' name='purchase_id' value='{$r['purchase_id']}'>
                                                    <input type='hidden' name='panel' value='purc'>
                                                    <button type='submit' class='btn btn-sm btn-secondary-custom text-danger' title='Delete Purchase'>
                                                        <i class='fas fa-trash'></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                      </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Sales Panels (New & Used) -->
            <?php
            $sale_ids = ['new_s', 'used_s'];
            foreach ($sale_ids as $id):
                $title = ($id == 'new_s') ? 'New Mobile Sales' : 'Used Mobile Sales';
                $desc = ($id == 'new_s') ? 'Sales records for brand new devices.' : 'Sales records for used/trade-in devices.';
                ?>
                    <div id="<?php echo $id; ?>" class="panel">
                        <div class="dashboard-header">
                            <div>
                                <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                        class="fas fa-shopping-bag text-primary me-2"></i>
                                    <?php echo $title; ?>
                                </h1>
                                <p class="text-muted m-0">
                                    <?php echo $desc; ?>
                                </p>
                            </div>
                            <div class="d-flex gap-3 flex-wrap">
                                <div class="export-group">
                                    <button class="btn-export" onclick="exportTable('<?php echo $id; ?>-table', 'excel')"><i
                                            class="fas fa-file-excel text-success"></i> Excel</button>
                                    <button class="btn-export" onclick="exportTable('<?php echo $id; ?>-table', 'pdf')"><i
                                            class="fas fa-file-pdf text-danger"></i> PDF</button>
                                    <button class="btn-export" onclick="exportTable('<?php echo $id; ?>-table', 'word')"><i
                                            class="fas fa-file-word text-primary"></i> Word</button>
                                </div>
                                <button class="btn-custom btn-secondary-custom"
                                    onclick="window.open('report_viewer.php?type=sales&sale_type=<?php echo $id; ?>', '_blank')">
                                    <i class="fas fa-print"></i> Reports
                                </button>
                                <button class="btn-custom btn-primary-custom" data-bs-toggle="modal" data-bs-target="#saleModal"
                                    onclick="setSaleType('<?php echo $id; ?>')">
                                    <i class="fas fa-plus"></i> New Sale
                                </button>
                            </div>
                        </div>

                        <div class="compact-search-area">
                            <form action="index.php" method="GET">
                                <input type="hidden" name="panel" value="<?php echo $id; ?>">
                                <div class="search-input-group">
                                    <label class="text-muted fw-bold">Customer Name</label>
                                    <input type="text" name="search" class="form-control-custom"
                                        placeholder="Search by customer name..."
                                        value="<?php echo (isset($_GET['panel']) && $_GET['panel'] == $id && isset($_GET['search'])) ? htmlspecialchars($_GET['search']) : ''; ?>">
                                </div>
                                <div class="date-input-group">
                                    <label class="text-muted fw-bold">From</label>
                                    <input type="date" name="from_date" class="form-control-custom"
                                        value="<?php echo (isset($_GET['panel']) && $_GET['panel'] == $id && isset($_GET['from_date'])) ? $_GET['from_date'] : ''; ?>">
                                </div>
                                <div class="date-input-group">
                                    <label class="text-muted fw-bold">To</label>
                                    <input type="date" name="to_date" class="form-control-custom"
                                        value="<?php echo (isset($_GET['panel']) && $_GET['panel'] == $id && isset($_GET['to_date'])) ? $_GET['to_date'] : ''; ?>">
                                </div>
                                <div class="ms-auto pt-4 d-flex gap-2">
                                    <button type="submit" class="btn-custom btn-primary-custom px-4">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                    <?php if (isset($_GET['panel']) && $_GET['panel'] == $id && (isset($_GET['search']) || isset($_GET['from_date']) || isset($_GET['to_date']))): ?>
                                            <a href="index.php?panel=<?php echo $id; ?>"
                                                class="btn btn-sm btn-secondary-custom p-2 px-3">
                                                <i class="fas fa-times"></i>
                                            </a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>

                        <div class="card-custom">

                            <div class="table-container-custom">
                                <table class="table-custom" id="<?php echo $id; ?>-table">
                                    <thead>
                                        <tr>
                                            <th>Sale ID</th>
                                            <th>Date</th>
                                            <th>Customer</th>
                                            <th>Product</th>
                                            <th>IMEI / Serial</th>
                                            <th>Sale Amount</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $cond_val = ($id == 'new_s') ? 'new' : 'old';
                                        $s_where = "WHERE si.item_condition='$cond_val'";
                                        if (isset($_GET['panel']) && $_GET['panel'] == $id) {
                                            if (!empty($_GET['search'])) {
                                                $search = mysqli_real_escape_string($conn, $_GET['search']);
                                                $s_where .= " AND s.customer_name LIKE '%$search%'";
                                            }
                                            if (!empty($_GET['from_date'])) {
                                                $f = mysqli_real_escape_string($conn, $_GET['from_date']);
                                                $s_where .= " AND DATE(s.created_at) >= '$f'";
                                            }
                                            if (!empty($_GET['to_date'])) {
                                                $t = mysqli_real_escape_string($conn, $_GET['to_date']);
                                                $s_where .= " AND DATE(s.created_at) <= '$t'";
                                            }
                                        }
                                        $q = mysqli_query($conn, "SELECT s.sale_invoice_id, s.customer_name, s.customer_phone, s.created_at, p.name, it.imei_number, s.paid_amount, s.id as sale_id FROM sales s JOIN sale_items si ON s.id=si.sale_id JOIN products p ON si.product_id=p.id LEFT JOIN categories cat ON p.category_id=cat.id LEFT JOIN imei_tracking it ON si.imei_id=it.id $s_where ORDER BY s.id DESC");
                                        while ($r = mysqli_fetch_assoc($q)) {
                                            $invoice_display = $r['sale_invoice_id'] ? $r['sale_invoice_id'] : '#' . $r['sale_id'];
                                            $customer_display = $r['customer_name'] ? $r['customer_name'] : 'Walk-in';
                                            $phone_display = $r['customer_phone'] ? "<br><small class='text-muted'>{$r['customer_phone']}</small>" : '';
                                            echo "<tr>
                                        <td data-label='Sale ID'><span class='badge bg-primary'>{$invoice_display}</span></td>
                                        <td data-label='Date'>" . date('M d, Y', strtotime($r['created_at'])) . "</td>
                                        <td data-label='Customer' class='fw-semibold'>{$customer_display}{$phone_display}</td>
                                        <td data-label='Product' class='fw-bold'>{$r['name']}</td>
                                        <td data-label='IMEI / Serial'><code>{$r['imei_number']}</code></td>
                                        <td data-label='Sale Amount' class='fw-bold text-success'>Rs. " . number_format($r['paid_amount']) . "</td>
                                        <td data-label='Actions'>
                                            <button class='btn btn-sm btn-secondary-custom' onclick=\"printInvoice({$r['sale_id']})\" title='Print Invoice'>
                                                <i class='fas fa-print'></i>
                                            </button>
                                        </td>
                                      </tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            <?php endforeach; ?>

            <div id="rep" class="panel">
                <div class="dashboard-header">
                    <div>
                        <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                class="fas fa-microchip text-primary me-2"></i> Repair Master</h1>
                        <p class="text-muted m-0">Track device repairs and maintenance jobs.</p>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <div class="export-group">
                            <button class="btn-export" onclick="exportTable('rep-table', 'excel')"><i
                                    class="fas fa-file-excel text-success"></i> Excel</button>
                            <button class="btn-export" onclick="exportTable('rep-table', 'pdf')"><i
                                    class="fas fa-file-pdf text-danger"></i> PDF</button>
                            <button class="btn-export" onclick="exportTable('rep-table', 'word')"><i
                                    class="fas fa-file-word text-primary"></i> Word</button>
                        </div>
                        <button class="btn-custom btn-secondary-custom"
                            onclick="window.open('report_viewer.php?type=repairs', '_blank')">
                            <i class="fas fa-print"></i> Reports
                        </button>
                        <button class="btn-custom btn-primary-custom" onclick="toggleRepairForm()">
                            <i class="fas fa-plus"></i> Record New Job
                        </button>
                    </div>
                </div>

                <div class="compact-search-area">
                    <form action="index.php" method="GET">
                        <input type="hidden" name="panel" value="rep">
                        <div class="search-input-group">
                            <label class="text-muted fw-bold">Quick Search</label>
                            <input type="text" name="search" class="form-control-custom"
                                placeholder="Device, IMEI, or Customer..."
                                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">From Date</label>
                            <input type="date" name="from_date" class="form-control-custom"
                                value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">To Date</label>
                            <input type="date" name="to_date" class="form-control-custom"
                                value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">
                        </div>
                        <div class="ms-auto pt-4 d-flex gap-2">
                            <button type="submit" class="btn-custom btn-primary-custom px-4">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if (isset($_GET['search']) || isset($_GET['from_date']) || isset($_GET['to_date'])): ?>
                                    <a href="index.php?panel=rep" class="btn btn-sm btn-secondary-custom p-2 px-3">
                                        <i class="fas fa-times"></i>
                                    </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <div id="repair-entry-form" class="card-custom mb-5 d-none">
                    <h3 class="fw-bold mb-4" id="repairFormTitle"><i class="fas fa-plus-circle text-primary me-2"></i>
                        New
                        Repair Job</h3>
                    <form action="index.php" method="POST">
                        <input type="hidden" name="action" value="save_repair">
                        <input type="hidden" name="panel" value="rep">
                        <input type="hidden" name="id" value="" id="repair_id">

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small text-muted fw-bold">Device Name</label>
                                <input type="text" name="device_name" class="form-control-custom w-100" required
                                    placeholder="e.g. iPhone 13 Pro">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted fw-bold">IMEI / Serial</label>
                                <input type="text" name="imei_serial" class="form-control-custom w-100"
                                    placeholder="Optional">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted fw-bold">Customer Name</label>
                                <input type="text" name="customer_name" class="form-control-custom w-100"
                                    placeholder="Contact Name">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted fw-bold">Customer Phone</label>
                                <input type="text" name="customer_phone" class="form-control-custom w-100"
                                    placeholder="Mobile Number">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Problem Description</label>
                                <textarea name="problem_description" class="form-control-custom w-100" rows="3"
                                    placeholder="Tell us what's wrong..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Device Photo URL</label>
                                <input type="text" name="image" class="form-control-custom w-100"
                                    placeholder="https://example.com/photo.jpg">
                                <div class="small text-muted mt-2">Estimated & Actual Cost Selection:</div>
                                <div class="row">
                                    <div class="col-6">
                                        <input type="number" name="estimated_cost" class="form-control-custom w-100"
                                            placeholder="Est. Cost">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="actual_cost" class="form-control-custom w-100"
                                            placeholder="Actual Cost (Final)">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small text-muted fw-bold">Job Status</label>
                                <select name="status" class="form-control-custom w-100">
                                    <option value="pending">Pending</option>
                                    <option value="received">Received</option>
                                    <option value="in_repair">In Repair</option>
                                    <option value="ready">Ready for Pickup</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>

                            <div class="col-md-9 d-flex align-items-end justify-content-end gap-2">
                                <button type="button" class="btn btn-secondary-custom"
                                    onclick="toggleRepairForm()">Cancel</button>
                                <button type="submit" class="btn-custom btn-primary-custom">Save Repair Job</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="card-custom">
                    <div class="table-container-custom">
                        <table class="table-custom" id="rep-table">
                            <thead>
                                <tr>
                                    <th>Job #</th>
                                    <th>Device & Image</th>
                                    <th>Customer Info</th>
                                    <th>Problem & Cost</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $rep_where = "WHERE 1=1";
                                if (!empty($_GET['search'])) {
                                    $search = mysqli_real_escape_string($conn, $_GET['search']);
                                    $rep_where .= " AND (device_name LIKE '%$search%' OR imei_serial LIKE '%$search%' OR customer_name LIKE '%$search%')";
                                }
                                if (!empty($_GET['from_date'])) {
                                    $f = mysqli_real_escape_string($conn, $_GET['from_date']);
                                    $rep_where .= " AND DATE(created_at) >= '$f'";
                                }
                                if (!empty($_GET['to_date'])) {
                                    $t = mysqli_real_escape_string($conn, $_GET['to_date']);
                                    $rep_where .= " AND DATE(created_at) <= '$t'";
                                }
                                $q = mysqli_query($conn, "SELECT * FROM repairs $rep_where ORDER BY id DESC");
                                while ($r = mysqli_fetch_assoc($q)):
                                    $status_badge = 'badge-warning';
                                    if ($r['status'] == 'delivered')
                                        $status_badge = 'badge-success';
                                    if ($r['status'] == 'in_repair')
                                        $status_badge = 'badge-primary';
                                    if ($r['status'] == 'ready')
                                        $status_badge = 'badge-info';
                                    if ($r['status'] == 'cancelled')
                                        $status_badge = 'badge-danger';

                                    $r_img = !empty($r['image']) ? $r['image'] : 'https://placehold.co/100x100/3730a3/white?text=Device';
                                    ?>
                                        <tr>
                                            <td><span class="fw-bold text-primary">#
                                                    <?php echo $r['id']; ?>
                                                </span></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?php echo $r_img; ?>"
                                                        style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover;">
                                                    <div>
                                                        <div class="fw-bold">
                                                            <?php echo htmlspecialchars($r['device_name']); ?>
                                                        </div>
                                                        <div class="small text-muted">
                                                            <?php echo htmlspecialchars($r['imei_serial']); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold">
                                                    <?php echo htmlspecialchars($r['customer_name'] ?: 'N/A'); ?>
                                                </div>
                                                <div class="small text-muted"><i class="fas fa-phone-alt me-1"></i>
                                                    <?php echo htmlspecialchars($r['customer_phone'] ?: '-'); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="text-truncate" style="max-width: 200px;">
                                                    <?php echo htmlspecialchars($r['problem_description']); ?>
                                                </div>
                                                <div class="fw-bold text-success small">Est: Rs.
                                                    <?php echo number_format($r['estimated_cost']); ?>
                                                </div>
                                            </td>
                                            <td><span class="badge-status <?php echo $status_badge; ?>">
                                                    <?php echo strtoupper(str_replace('_', ' ', $r['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button class="btn btn-sm btn-secondary-custom"
                                                        onclick='editRepair(<?php echo json_encode($r); ?>)'>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form action="index.php" method="POST"
                                                        onsubmit="return confirm('Delete this repair job?')">
                                                        <input type="hidden" name="action" value="delete_repair">
                                                        <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger text-white"><i
                                                                class="fas fa-trash"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="claims" class="panel">
                <div class="dashboard-header">
                    <div>
                        <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                class="fas fa-shield-alt text-primary me-2"></i> Warranty Claims</h1>
                        <p class="text-muted m-0">Manage customer device warranties and claims.</p>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <div class="export-group">
                            <button class="btn-export" onclick="exportTable('claims-table', 'excel')"><i
                                    class="fas fa-file-excel text-success"></i> Excel</button>
                            <button class="btn-export" onclick="exportTable('claims-table', 'pdf')"><i
                                    class="fas fa-file-pdf text-danger"></i> PDF</button>
                            <button class="btn-export" onclick="exportTable('claims-table', 'word')"><i
                                    class="fas fa-file-word text-primary"></i> Word</button>
                        </div>
                        <button class="btn-custom btn-secondary-custom"
                            onclick="window.open('report_viewer.php?type=warranty', '_blank')">
                            <i class="fas fa-print"></i> Reports
                        </button>
                        <button class="btn-custom btn-primary-custom" onclick="toggleClaimForm()">
                            <i class="fas fa-plus"></i> New Claim
                        </button>
                    </div>
                </div>

                <div id="add-claim-form" class="card-custom mb-4 d-none">
                    <h3 class="fw-bold mb-4" id="claimFormTitle"><i class="fas fa-plus-circle text-primary me-2"></i>
                        Record
                        New Claim</h3>
                    <form action="index.php" method="POST">
                        <input type="hidden" name="action" value="save_claim">
                        <input type="hidden" name="panel" value="claims">
                        <input type="hidden" name="id" value="" id="claim_id">

                        <div class="row g-3">
                            <div class="col-md-12">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Quick Tip:</strong> Enter the Sale ID (e.g., NS-2026-0001) to automatically
                                    load
                                    customer and product details from the sale record.
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Sale ID <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="sale_id_lookup" id="sale_id_lookup"
                                    class="form-control-custom w-100" placeholder="e.g., NS-2026-0001" required>
                                <input type="hidden" name="sale_id" id="sale_id_hidden">
                                <small class="text-muted">Enter the sale invoice ID to load details</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Sale Date</label>
                                <input type="text" name="sale_date" id="sale_date" class="form-control-custom w-100"
                                    placeholder="Will auto-fill from sale" readonly style="background: #f8f9fa;">
                                <small class="text-muted">Original purchase date</small>
                            </div>

                            <div class="col-md-12">
                                <div class="card"
                                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; padding: 1.5rem; border-radius: 12px;">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <label class="text-white small mb-2" style="opacity: 0.9;">Product
                                                Name</label>
                                            <h4 class="text-white fw-bold mb-0" id="product_name_display">Waiting for
                                                Sale
                                                ID...</h4>
                                            <input type="hidden" name="product_name" id="product_name">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="text-white small mb-2" style="opacity: 0.9;">IMEI / Serial
                                                Number</label>
                                            <h5 class="text-white fw-bold mb-0" id="imei_display"
                                                style="font-family: monospace;">-</h5>
                                            <input type="hidden" name="imei_serial" id="imei_serial">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Customer Name</label>
                                <input type="text" name="customer_name" id="customer_name"
                                    class="form-control-custom w-100" placeholder="Will auto-fill from sale" readonly
                                    style="background: #f8f9fa;">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Customer Phone</label>
                                <input type="text" name="customer_phone" id="customer_phone"
                                    class="form-control-custom w-100" placeholder="Will auto-fill from sale" readonly
                                    style="background: #f8f9fa;">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Brand / Company Vendor <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="brand_vendor" id="brand_vendor"
                                    class="form-control-custom w-100" required
                                    placeholder="e.g. Samsung Service Center">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted fw-bold">Current Status</label>
                                <select name="status" id="claim_status" class="form-control-custom w-100" required>
                                    <option value="pending">Pending (Received from Customer)</option>
                                    <option value="sent_to_brand">Sent to Brand</option>
                                    <option value="received_from_brand">Received from Brand</option>
                                    <option value="delivered_to_customer">Delivered to Customer</option>
                                    <option value="rejected">Rejected / Not Covered</option>
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label small text-muted fw-bold">Fault Description <span
                                        class="text-danger">*</span></label>
                                <textarea name="fault_description" id="fault_description"
                                    class="form-control-custom w-100" rows="3" required
                                    placeholder="Describe the warranty issue in detail..."></textarea>
                            </div>
                            <div class="col-12 mt-4 text-end">
                                <button type="button" class="btn btn-secondary me-2"
                                    onclick="toggleClaimForm()">Cancel</button>
                                <button type="submit" class="btn-custom btn-primary-custom px-5">Save Claim
                                    Record</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Search & Filter -->
                <div class="compact-search-area">
                    <form action="index.php" method="GET">
                        <input type="hidden" name="panel" value="claims">
                        <div class="search-input-group">
                            <label class="text-muted fw-bold">Search Claims</label>
                            <input type="text" name="search" class="form-control-custom"
                                placeholder="Customer, Product, IMEI..."
                                value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">From</label>
                            <input type="date" name="from_date" class="form-control-custom"
                                value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">To</label>
                            <input type="date" name="to_date" class="form-control-custom"
                                value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">
                        </div>
                        <div class="ms-auto pt-4">
                            <button type="submit" class="btn-custom btn-primary-custom px-4">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card-custom">

                    <div class="card-custom">
                        <div class="table-container-custom">
                            <table class="table-custom" id="claims-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Product / Item</th>
                                        <th>IMEI / Serial</th>
                                        <th>Customer</th>
                                        <th>Brand / Vendor</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $where = "WHERE 1=1";
                                    if (!empty($_GET['search'])) {
                                        $s = mysqli_real_escape_string($conn, $_GET['search']);
                                        $where .= " AND (product_name LIKE '%$s%' OR customer_name LIKE '%$s%' OR imei_serial LIKE '%$s%' OR sale_id LIKE '%$s%')";
                                    }
                                    if (!empty($_GET['from_date'])) {
                                        $fd = mysqli_real_escape_string($conn, $_GET['from_date']);
                                        $where .= " AND DATE(created_at) >= '$fd'";
                                    }
                                    if (!empty($_GET['to_date'])) {
                                        $td = mysqli_real_escape_string($conn, $_GET['to_date']);
                                        $where .= " AND DATE(created_at) <= '$td'";
                                    }

                                    $q = mysqli_query($conn, "SELECT * FROM warranty_claims $where ORDER BY id DESC");
                                    if (mysqli_num_rows($q) > 0):
                                        while ($r = mysqli_fetch_assoc($q)):
                                            $s_class = [
                                                'pending' => 'bg-warning-subtle text-warning',
                                                'sent_to_brand' => 'bg-info-subtle text-info',
                                                'received_from_brand' => 'bg-primary-subtle text-primary',
                                                'delivered_to_customer' => 'bg-success-subtle text-success',
                                                'rejected' => 'bg-danger-subtle text-danger'
                                            ][$r['status']];
                                            $s_text = ucwords(str_replace('_', ' ', $r['status']));
                                            ?>
                                                    <tr>
                                                        <td data-label='Reg. Date'>
                                                            <div class="fw-bold">
                                                                <?php echo date('d M, Y', strtotime($r['created_at'])); ?>
                                                            </div>
                                                            <div class="small text-muted" style="font-size: 0.65rem;">Last update:
                                                                <?php echo date('d M, H:i', strtotime($r['updated_at'])); ?>
                                                            </div>
                                                        </td>
                                                        <td data-label='Product'>
                                                            <div class="fw-bold">
                                                                <?php echo htmlspecialchars($r['product_name']); ?>
                                                            </div>
                                                            <?php if ($r['sale_id']): ?>
                                                                    <span class="badge bg-light text-dark small" style="font-size: 10px;">Sale
                                                                        ID:
                                                                        <?php echo $r['sale_id']; ?>
                                                                    </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td data-label='IMEI/Serial'><code
                                                                class="fw-bold"><?php echo $r['imei_serial']; ?></code></td>
                                                        <td data-label='Customer'>
                                                            <div class="fw-bold">
                                                                <?php echo htmlspecialchars($r['customer_name']); ?>
                                                            </div>
                                                            <div class="small text-muted">
                                                                <?php echo $r['customer_phone']; ?>
                                                            </div>
                                                        </td>
                                                        <td data-label='Vendor'>
                                                            <?php echo htmlspecialchars($r['brand_vendor']); ?>
                                                        </td>
                                                        <td data-label='Status'><span
                                                                class="badge <?php echo $s_class; ?> border px-2 py-1"
                                                                style="font-size: 0.75rem;"><i class="fas fa-circle me-1"
                                                                    style="font-size: 0.5rem;"></i>
                                                                <?php echo $s_text; ?>
                                                            </span></td>
                                                        <td data-label='Actions' class="text-end">
                                                            <div class="d-flex gap-2 justify-content-end">
                                                                <button class="btn btn-sm btn-secondary-custom" title="Edit Claim"
                                                                    onclick='editClaim(<?php echo json_encode($r); ?>)'>
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-secondary-custom text-info"
                                                                    title="Print Slip">
                                                                    <i class="fas fa-print"></i>
                                                                </button>
                                                                <form action="index.php" method="POST" style="display:inline;"
                                                                    onsubmit="return confirm('Delete this claim?')">
                                                                    <input type="hidden" name="action" value="delete_claim">
                                                                    <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                                                    <input type="hidden" name="panel" value="claims">
                                                                    <button type="submit"
                                                                        class="btn btn-sm btn-secondary-custom text-danger"><i
                                                                            class="fas fa-trash"></i></button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                            <?php endwhile; else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted p-5">No warranty claims recorded
                                                    yet.
                                                </td>
                                            </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div id="vend" class="panel">
                <div class="dashboard-header">
                    <div>
                        <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                class="fas fa-address-book text-primary me-2"></i> Vendor Directory</h1>
                        <p class="text-muted m-0">Manage your supplier and vendor contacts.</p>
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <div class="export-group">
                            <button class="btn-export" onclick="exportTable('vend-table', 'excel')"><i
                                    class="fas fa-file-excel text-success"></i> Excel</button>
                            <button class="btn-export" onclick="exportTable('vend-table', 'pdf')"><i
                                    class="fas fa-file-pdf text-danger"></i> PDF</button>
                            <button class="btn-export" onclick="exportTable('vend-table', 'word')"><i
                                    class="fas fa-file-word text-primary"></i> Word</button>
                        </div>
                        <button class="btn-custom btn-secondary-custom"
                            onclick="window.open('report_viewer.php?type=vendors', '_blank')">
                            <i class="fas fa-print"></i> Reports
                        </button>
                        <button class="btn-custom btn-primary-custom"
                            onclick="window.open('add_vendor.php', 'AddVendor', 'width=800,height=900')">
                            <i class="fas fa-plus"></i> Add Vendor
                        </button>
                    </div>
                </div>
                <div class="compact-search-area">
                    <form action="index.php" method="GET">
                        <input type="hidden" name="panel" value="vend">
                        <div class="search-input-group">
                            <label class="text-muted fw-bold">Search Company</label>
                            <input type="text" name="search" class="form-control-custom" placeholder="Name or person..."
                                value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">From</label>
                            <input type="date" name="from_date" class="form-control-custom"
                                value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>">
                        </div>
                        <div class="date-input-group">
                            <label class="text-muted fw-bold">To</label>
                            <input type="date" name="to_date" class="form-control-custom"
                                value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">
                        </div>
                        <div class="ms-auto pt-4 d-flex gap-2">
                            <button type="submit" class="btn-custom btn-primary-custom px-4">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if (!empty($_GET['search']) || !empty($_GET['from_date']) || !empty($_GET['to_date'])): ?>
                                    <a href="index.php?panel=vend" class="btn btn-sm btn-secondary-custom p-2 px-3">
                                        <i class="fas fa-undo"></i>
                                    </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="card-custom">

                    <div class="table-container-custom">
                        <table class="table-custom" id="vend-table">
                            <thead>
                                <tr>
                                    <th>Reg. Date</th>
                                    <th>Company</th>
                                    <th>Main Product</th>
                                    <th>Qty</th>
                                    <th>Contact Person</th>
                                    <th>Phone</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $where = "WHERE 1=1";
                                if (!empty($_GET['search'])) {
                                    $s = mysqli_real_escape_string($conn, $_GET['search']);
                                    $where .= " AND (company_name LIKE '%$s%' OR contact_person LIKE '%$s%' OR product_name LIKE '%$s%')";
                                }
                                if (!empty($_GET['from_date'])) {
                                    $f = mysqli_real_escape_string($conn, $_GET['from_date']);
                                    $where .= " AND DATE(created_at) >= '$f'";
                                }
                                if (!empty($_GET['to_date'])) {
                                    $t = mysqli_real_escape_string($conn, $_GET['to_date']);
                                    $where .= " AND DATE(created_at) <= '$t'";
                                }
                                $q = mysqli_query($conn, "SELECT * FROM suppliers $where ORDER BY id DESC");
                                while ($r = mysqli_fetch_assoc($q)) {
                                    $prod_name = !empty($r['product_name']) ? $r['product_name'] : '<span class="text-muted">N/A</span>';
                                    $prod_qty = (int) $r['product_quantity'] > 0 ? "<span class='badge bg-primary'>{$r['product_quantity']}</span>" : '<span class="text-muted">-</span>';
                                    echo "<tr>
                                        <td data-label='Reg. Date'><div class='fw-bold' style='color: var(--text-main);'>" . date('d M, Y', strtotime($r['created_at'])) . "</div></td>
                                        <td data-label='Company' class='fw-bold text-primary'>{$r['company_name']}</td>
                                        <td data-label='Main Product'>{$prod_name}</td>
                                        <td data-label='Qty'>{$prod_qty}</td>
                                        <td data-label='Contact Person'>{$r['contact_person']}</td>
                                        <td data-label='Phone'><code>{$r['phone']}</code></td>
                                        <td data-label='Actions'>
                                            <div class='d-flex gap-2'>
                                                <button class='btn btn-sm btn-secondary-custom' onclick=\"window.open('add_vendor.php?id={$r['id']}', 'EditVendor', 'width=800,height=900')\">
                                                    <i class='fas fa-edit'></i>
                                                </button>
                                                <form action='index.php' method='POST' onsubmit='return confirm(\"Are you sure you want to delete this vendor?\")' style='display:inline;'>
                                                    <input type='hidden' name='action' value='delete_vendor'>
                                                    <input type='hidden' name='id' value='{$r['id']}'>
                                                    <button type='submit' class='btn btn-sm btn-secondary-custom text-danger'>
                                                        <i class='fas fa-trash'></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                      </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="cust" class="panel">
                <div class="dashboard-header">
                    <div>
                        <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                class="fas fa-users text-primary me-2"></i> Customer Base</h1>
                        <p class="text-muted m-0">Maintain records of your valuable clients.</p>
                    </div>
                    <div class="export-group">
                        <button class="btn-export" onclick="exportTable('cust-table', 'excel')"><i
                                class="fas fa-file-excel text-success"></i> Excel</button>
                        <button class="btn-export" onclick="exportTable('cust-table', 'pdf')"><i
                                class="fas fa-file-pdf text-danger"></i> PDF</button>
                    </div>
                </div>
                <div class="card-custom">
                    <div class="table-container-custom">
                        <table class="table-custom" id="cust-table">
                            <thead>
                                <tr>
                                    <th>Full Name</th>
                                    <th>Phone Number</th>
                                    <th>Joined Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $q = mysqli_query($conn, "SELECT * FROM customers ORDER BY id DESC");
                                while ($r = mysqli_fetch_assoc($q))
                                    echo "<tr><td class='fw-bold'>{$r['name']}</td><td><code>{$r['phone']}</code></td><td>" . date('M Y', strtotime($r['created_at'])) . "</td></tr>";
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- Users & Roles Panel -->
            <?php if (hasPermission('manage_users')): ?>
                    <div id="users" class="panel">
                        <div class="dashboard-header">
                            <div>
                                <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                        class="fas fa-user-shield text-primary me-2"></i> Users & Roles</h1>
                                <p class="text-muted m-0">Manage system access and staff permissions.</p>
                            </div>
                        </div><!-- end header -->

                        <!-- User Management Section -->
                        <div class="card-custom mb-5">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="m-0"><i class="fas fa-users"></i> Staff & Accounts</h3>
                                <div class="d-flex gap-3">
                                    <button class="btn-custom btn-primary-custom"
                                        onclick="window.open('add_user.php', 'AddUser', 'width=500,height=600')">
                                        <i class="fas fa-user-plus me-2"></i> New User
                                    </button>
                                    <button class="btn-custom btn-secondary-custom"
                                        onclick="window.open('add_role.php', 'AddRole', 'width=500,height=500')">
                                        <i class="fas fa-shield-alt me-2"></i> New Role
                                    </button>
                                </div>
                            </div>

                            <div class="table-container-custom">
                                <table class="table-custom">
                                    <thead>
                                        <tr>
                                            <th>Username</th>
                                            <th>Permission</th>
                                            <th>Current Role</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $users_q = mysqli_query($conn, "SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id ORDER BY u.id");
                                        while ($user = mysqli_fetch_assoc($users_q)):
                                            ?>
                                                <tr id="user-<?php echo $user['id']; ?>">
                                                    <tddata-label='Username'><code><?php echo $user['username']; ?></code></td>
                                                        <td data-label='Permissions'>
                                                            <button type="button" class="btn btn-sm btn-primary-custom"
                                                                onclick="togglePermissionsRow(<?php echo $user['id']; ?>); return false;">
                                                                <i class="fas fa-shield-halved me-1"></i> Permission
                                                            </button>
                                                        </td>
                                                        <td data-label='Role'>
                                                            <form action="index.php" method="POST" style="display: inline;">
                                                                <input type="hidden" name="action" value="update_user_role">
                                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                                <input type="hidden" name="panel" value="users">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <select name="role_id" class="form-control-custom"
                                                                        style="width: auto; padding: 0.4rem;">
                                                                        <?php
                                                                        $row_roles_q = mysqli_query($conn, "SELECT * FROM roles ORDER BY id");
                                                                        while ($role = mysqli_fetch_assoc($row_roles_q)) {
                                                                            $selected = ($user['role_id'] == $role['id']) ? 'selected' : '';
                                                                            echo "<option value='{$role['id']}' $selected>{$role['name']}</option>";
                                                                        }
                                                                        ?>
                                                                    </select>
                                                                    <button type="submit" class="btn btn-sm btn-primary-custom"
                                                                        title="Update Role">
                                                                        <i class="fas fa-check"></i>
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </td>
                                                        <td data-label='Status'>
                                                            <span
                                                                class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                                <?php echo ucfirst($user['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td data-label='Actions'>
                                                            <div class="d-flex gap-2">
                                                                <form action="index.php" method="POST" style="display: inline;"
                                                                    onsubmit="return confirm('Toggle user status?')">
                                                                    <input type="hidden" name="action" value="toggle_user_status">
                                                                    <input type="hidden" name="user_id"
                                                                        value="<?php echo $user['id']; ?>">
                                                                    <input type="hidden" name="panel" value="users">
                                                                    <button type="submit" class="btn btn-sm btn-secondary-custom"
                                                                        title="Toggle Status">
                                                                        <i class="fas fa-power-off"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                </tr>
                                                <tr id="perm-row-<?php echo $user['id']; ?>" class="d-none"
                                                    style="background: rgba(0,0,0,0.02);">
                                                    <td colspan="5" class="p-3">
                                                        <div class="card-custom border-0 shadow-sm">
                                                            <form action="index.php" method="POST">
                                                                <input type="hidden" name="action" value="update_bulk_permissions">
                                                                <input type="hidden" name="role_id"
                                                                    value="<?php echo $user['role_id']; ?>">
                                                                <input type="hidden" name="panel" value="users">

                                                                <div
                                                                    class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                                                                    <h6 class="fw-bold m-0 text-primary">
                                                                        <i class="fas fa-user-shield me-2"></i>
                                                                        Permissions for Role: <span class="text-secondary">
                                                                            <?php echo $user['role_name']; ?>
                                                                        </span>
                                                                    </h6>
                                                                    <div class="d-flex gap-2">
                                                                        <button type="button" class="btn btn-sm btn-secondary-custom"
                                                                            onclick="togglePermissionsRow(<?php echo $user['id']; ?>)">
                                                                            Close
                                                                        </button>
                                                                        <button type="submit" class="btn btn-sm btn-primary-custom"
                                                                            style="padding: 0.4rem 1rem;">
                                                                            <i class="fas fa-save me-1"></i> Save Changes
                                                                        </button>
                                                                    </div>
                                                                </div>

                                                                <div class="row g-3">
                                                                    <?php
                                                                    $r_id = $user['role_id'];
                                                                    // Ensure separate query resource for permissions
                                                                    $perms_res = mysqli_query($conn, "SELECT * FROM permissions ORDER BY name");
                                                                    if ($perms_res && mysqli_num_rows($perms_res) > 0) {
                                                                        while ($p = mysqli_fetch_assoc($perms_res)):
                                                                            $has_p = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM role_permissions WHERE role_id=$r_id AND permission_id={$p['id']}")) > 0;
                                                                            ?>
                                                                                    <div class="col-md-3">
                                                                                        <div class="form-check">
                                                                                            <input class="form-check-input" type="checkbox"
                                                                                                name="permissions[]" value="<?php echo $p['id']; ?>"
                                                                                                id="chk-<?php echo $user['id']; ?>-<?php echo $p['id']; ?>"
                                                                                                <?php echo $has_p ? 'checked' : ''; ?>>
                                                                                            <label
                                                                                                class="form-check-label small <?php echo $has_p ? 'fw-bold text-success' : 'text-muted'; ?>"
                                                                                                for="chk-<?php echo $user['id']; ?>-<?php echo $p['id']; ?>">
                                                                                                <?php echo $p['name']; ?>
                                                                                            </label>
                                                                                        </div>
                                                                                    </div>
                                                                            <?php endwhile;
                                                                    } else {
                                                                        echo '<div class="col-12 text-center text-muted p-4">No permissions defined in the system. <br><small>Run setup_rbac_safe.php to initialize permissions.</small></div>';
                                                                    }
                                                                    ?>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Roles & Permissions Matrix -->
                        <div class="card-custom mt-4">
                            <h3 class="mb-4"><i class="fas fa-key"></i> Role Permissions</h3>
                            <div class="table-container-custom">
                                <table class="table-custom">
                                    <thead>
                                        <tr>
                                            <th>Permission</th>
                                            <?php
                                            $matrix_roles_q = mysqli_query($conn, "SELECT * FROM roles ORDER BY id");
                                            if ($matrix_roles_q) {
                                                while ($role = mysqli_fetch_assoc($matrix_roles_q)) {
                                                    echo "<th class='text-center'>{$role['name']}</th>";
                                                }
                                            }
                                            ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $perms_q = mysqli_query($conn, "SELECT * FROM permissions ORDER BY name");
                                        while ($perm = mysqli_fetch_assoc($perms_q)):
                                            ?>
                                                <tr>
                                                    <td>
                                                        <strong>
                                                            <?php echo $perm['name']; ?>
                                                        </strong><br>
                                                        <small class="text-muted">
                                                            <?php echo $perm['description']; ?>
                                                        </small>
                                                    </td>
                                                    <?php
                                                    if ($matrix_roles_q) {
                                                        mysqli_data_seek($matrix_roles_q, 0);
                                                        while ($role = mysqli_fetch_assoc($matrix_roles_q)) {
                                                            $has_perm = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM role_permissions WHERE role_id={$role['id']} AND permission_id={$perm['id']}"))[0];
                                                            ?>
                                                                    <td class="text-center">
                                                                        <form action="index.php" method="POST" style="display: inline;">
                                                                            <input type="hidden" name="action" value="toggle_permission">
                                                                            <input type="hidden" name="role_id" value="<?php echo $role['id']; ?>">
                                                                            <input type="hidden" name="permission_id"
                                                                                value="<?php echo $perm['id']; ?>">
                                                                            <input type="hidden" name="panel" value="users">
                                                                            <button type="submit"
                                                                                class="btn btn-sm <?php echo $has_perm ? 'btn-success-custom' : 'btn-secondary-custom'; ?>">
                                                                                <i class="fas fa-<?php echo $has_perm ? 'check' : 'times'; ?>"></i>
                                                                            </button>
                                                                        </form>
                                                                    </td>
                                                            <?php }
                                                    } ?>
                                                </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            <?php endif; ?>

            <!-- Categories Panel -->
            <?php if (hasPermission('manage_products')): ?>
                    <div id="categories" class="panel">
                        <div class="dashboard-header">
                            <div>
                                <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                        class="fas fa-tags text-primary me-2"></i>
                                    Product Categories</h1>
                                <p class="text-muted m-0">Organize your inventory into manageable groups.</p>
                            </div>
                        </div><!-- end header -->

                        <div class="row g-4">
                            <!-- Left Column: Add Category -->
                            <div class="col-md-4">
                                <div class="card-custom">
                                    <h3 class="mb-4"><i class="fas fa-plus-circle"></i> Add New Category</h3>
                                    <form action="index.php" method="POST">
                                        <input type="hidden" name="action" value="add_category">
                                        <input type="hidden" name="panel" value="categories">

                                        <div class="mb-3">
                                            <label class="form-label small text-muted fw-bold">Category Name</label>
                                            <input type="text" name="category_name" class="form-control-custom" required
                                                placeholder="e.g. Smartphones, Accessories, Tablets">
                                        </div>

                                        <button type="submit" class="btn-custom btn-primary-custom w-100">
                                            <i class="fas fa-plus"></i> Add Category
                                        </button>
                                    </form>
                                </div>

                                <!-- Category Statistics -->
                                <div class="card-custom mt-4">
                                    <h3 class="mb-4"><i class="fas fa-chart-pie"></i> Statistics</h3>
                                    <?php
                                    $total_categories = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM categories"))[0];
                                    $products_with_cat = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(DISTINCT category_id) FROM products WHERE category_id IS NOT NULL"))[0];
                                    ?>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Total Categories</span>
                                            <span class="fw-bold" style="font-size: 1.5rem; color: var(--primary);">
                                                <?php echo $total_categories; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Categories in Use</span>
                                            <span class="fw-bold" style="font-size: 1.5rem; color: var(--success);">
                                                <?php echo $products_with_cat; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column: Categories List -->
                            <div class="col-md-8">
                                <div class="card-custom">
                                    <h3 class="mb-4"><i class="fas fa-list"></i> All Categories</h3>
                                    <div class="table-container-custom">
                                        <table class="table-custom">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Category Name</th>
                                                    <th>Products Count</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $categories_q = mysqli_query($conn, "SELECT c.*, COUNT(p.id) as product_count 
                                                                          FROM categories c 
                                                                          LEFT JOIN products p ON c.id = p.category_id 
                                                                          GROUP BY c.id 
                                                                          ORDER BY c.name");
                                                while ($cat = mysqli_fetch_assoc($categories_q)):
                                                    ?>
                                                        <tr>
                                                            <td><code>#<?php echo $cat['id']; ?></code></td>
                                                            <td>
                                                                <form action="index.php" method="POST" style="display: inline;">
                                                                    <input type="hidden" name="action" value="update_category">
                                                                    <input type="hidden" name="category_id"
                                                                        value="<?php echo $cat['id']; ?>">
                                                                    <input type="hidden" name="panel" value="categories">
                                                                    <div class="d-flex align-items-center gap-2"
                                                                        style="min-width: 250px;">
                                                                        <input type="text" name="category_name"
                                                                            value="<?php echo htmlspecialchars($cat['name']); ?>"
                                                                            class="form-control-custom m-0"
                                                                            style="flex: 1; padding: 0.5rem 1rem;">
                                                                        <button type="submit" class="btn btn-sm btn-primary-custom"
                                                                            title="Save Changes">
                                                                            <i class="fas fa-save"></i>
                                                                        </button>
                                                                    </div>
                                                                </form>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info">
                                                                    <?php echo $cat['product_count']; ?> products
                                                                </span>
                                                            </td>
                                                            <td class="text-end">
                                                                <form action="index.php" method="POST" style="display: inline;"
                                                                    onsubmit="return confirm('Delete this category? This cannot be undone.')">
                                                                    <input type="hidden" name="action" value="delete_category">
                                                                    <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                                    <input type="hidden" name="panel" value="categories">
                                                                    <button type="submit"
                                                                        class="btn btn-sm btn-secondary-custom text-danger">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                <?php endwhile; ?>
                                                <?php if (mysqli_num_rows($categories_q) == 0): ?>
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted" style="padding: 2rem;">
                                                                <i class="fas fa-inbox fa-3x mb-3" style="opacity: 0.3;"></i><br>
                                                                No categories yet. Add your first category above!
                                                            </td>
                                                        </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
            <?php endif; ?>

            <!-- Expense Setup Panels -->
            <?php if (hasPermission('manage_sales')): ?>
                    <!-- Expense Heads -->
                    <div id="expense_heads" class="panel">
                        <div class="dashboard-header">
                            <div>
                                <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                        class="fas fa-heading text-primary me-2"></i>
                                    Expense Heads</h1>
                                <p class="text-muted m-0">Define categories for granular expense tracking.</p>
                            </div>
                            <button class="btn-custom btn-primary-custom"
                                onclick="window.open('add_expense_head.php', 'AddHead', 'width=600,height=600')">
                                <i class="fas fa-plus"></i> Add New Head
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card-custom">
                                    <h3 class="mb-4"><i class="fas fa-list"></i> Head Directory</h3>
                                    <div class="table-container-custom">
                                        <table class="table-custom" id="expense-heads-table">
                                            <thead>
                                                <tr>
                                                    <th>Reg. Date</th>
                                                    <th>Head Name</th>
                                                    <th>Category</th>
                                                    <th class="text-end">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $heads = mysqli_query($conn, "SELECT h.*, c.name as cat_name FROM expense_heads h LEFT JOIN expense_categories c ON h.category_id = c.id ORDER BY h.created_at DESC");
                                                if ($heads && mysqli_num_rows($heads) > 0):
                                                    while ($h = mysqli_fetch_assoc($heads)): ?>
                                                                <tr>
                                                                    <td>
                                                                        <div class="fw-bold text-primary bg-primary-subtle px-2 py-1 rounded-pill d-inline-block"
                                                                            style="font-size: 0.75rem;">
                                                                            <i class="far fa-calendar-alt me-1"></i>
                                                                            <?php echo date('d M, Y', strtotime($h['created_at'])); ?>
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        <div class="fw-bold text-primary">
                                                                            <?php echo $h['name']; ?>
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        <span
                                                                            class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                                            <?php echo $h['cat_name'] ?: 'Uncategorized'; ?>
                                                                        </span>
                                                                    </td>
                                                                    <td class="text-end">
                                                                        <div class="d-flex gap-2 justify-content-end">
                                                                            <button class="btn btn-sm btn-secondary-custom" title="Edit Head"
                                                                                onclick="window.open('add_expense_head.php?id=<?php echo $h['id']; ?>', 'EditHead', 'width=600,height=600')">
                                                                                <i class="fas fa-edit"></i>
                                                                            </button>
                                                                            <form action="index.php" method="POST" style="display:inline;">
                                                                                <input type="hidden" name="action" value="delete_expense_head">
                                                                                <input type="hidden" name="id" value="<?php echo $h['id']; ?>">
                                                                                <input type="hidden" name="panel" value="expense_heads">
                                                                                <button type="submit"
                                                                                    class="btn btn-sm btn-secondary-custom text-danger"
                                                                                    onclick="return confirm('Delete?')"><i
                                                                                        class="fas fa-trash"></i></button>
                                                                            </form>
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                        <?php endwhile;
                                                else: ?>
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted p-4">No heads registered yet.
                                                            </td>
                                                        </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Expense Categories -->
                    <div id="expense_cats" class="panel">
                        <div class="dashboard-header">
                            <div>
                                <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                        class="fas fa-folder-tree text-primary me-2"></i> Expense Categories</h1>
                                <p class="text-muted m-0">Group your expenses into high-level buckets.</p>
                            </div>
                            <button class="btn-custom btn-primary-custom"
                                onclick="window.open('add_expense_cat.php', 'AddCat', 'width=600,height=500')">
                                <i class="fas fa-plus"></i> Add Category
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card-custom">
                                    <h3 class="mb-4"><i class="fas fa-list"></i> Category Master
                                        <?php $cq = mysqli_query($conn, "SELECT COUNT(*) FROM expense_categories");
                                        echo "(" . ($cq ? mysqli_fetch_row($cq)[0] : 0) . ")"; ?>
                                    </h3>
                                    <div class="table-container-custom">
                                        <table class="table-custom" id="expense-cats-table">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Reg. Date</th>
                                                    <th>Category Name</th>
                                                    <th>Links (Heads)</th>
                                                    <th>Total Spending</th>
                                                    <th class="text-end">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $cats = mysqli_query($conn, "SELECT c.*, (SELECT COUNT(*) FROM expense_heads WHERE category_id = c.id) as h_count FROM expense_categories c ORDER BY created_at DESC");
                                                if ($cats && mysqli_num_rows($cats) > 0):
                                                    while ($c = mysqli_fetch_assoc($cats)): ?>
                                                                <tr>
                                                                    <td><code>#<?php echo $c['id']; ?></code></td>
                                                                    <td>
                                                                        <div class="fw-bold text-primary bg-primary-subtle px-2 py-1 rounded-pill d-inline-block"
                                                                            style="font-size: 0.75rem;">
                                                                            <i class="far fa-calendar-alt me-1"></i>
                                                                            <?php echo date('d M, Y', strtotime($c['created_at'])); ?>
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        <div class="fw-bold text-primary">
                                                                            <?php echo htmlspecialchars($c['name']); ?>
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                                            <?php echo $c['h_count']; ?> Heads
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <?php
                                                                        $slug = mysqli_real_escape_string($conn, $c['name']);
                                                                        $spend_q = mysqli_query($conn, "SELECT SUM(amount) FROM expenses WHERE category = '$slug'");
                                                                        $spend = $spend_q ? mysqli_fetch_row($spend_q)[0] : 0;
                                                                        ?>
                                                                        <span class="fw-bold text-danger">Rs.
                                                                            <?php echo number_format($spend ?: 0); ?>
                                                                        </span>
                                                                    </td>
                                                                    <td class="text-end">
                                                                        <div class="d-flex gap-2 justify-content-end">
                                                                            <button class="btn btn-sm btn-secondary-custom"
                                                                                title="Edit Category"
                                                                                onclick="window.open('add_expense_cat.php?id=<?php echo $c['id']; ?>', 'EditCat', 'width=600,height=500')">
                                                                                <i class="fas fa-edit"></i>
                                                                            </button>
                                                                            <form action="index.php" method="POST" style="display:inline;">
                                                                                <input type="hidden" name="action" value="delete_expense_cat">
                                                                                <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                                                                <input type="hidden" name="panel" value="expense_cats">
                                                                                <button type="submit"
                                                                                    class="btn btn-sm btn-secondary-custom text-danger"
                                                                                    onclick="return confirm('Delete?')"><i
                                                                                        class="fas fa-trash"></i></button>
                                                                            </form>
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                        <?php endwhile;
                                                else: ?>
                                                        <tr>
                                                            <td colspan="6" class="text-center text-muted p-5">
                                                                No categories created yet.
                                                            </td>
                                                        </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Expense Vendors -->
                    <div id="expense_vends" class="panel">
                        <div class="dashboard-header">
                            <div>
                                <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                        class="fas fa-truck-ramp-box text-primary me-2"></i> Expense Vendors</h1>
                                <p class="text-muted m-0">Manage your frequent expense suppliers.</p>
                            </div>
                            <button class="btn-custom btn-primary-custom" onclick="toggleExpenseVendorForm()">
                                <i class="fas fa-plus"></i> Register Vendor
                            </button>
                        </div>

                        <!-- Vendor Search & Filter -->
                        <div class="card-custom mb-4">
                            <form action="index.php" method="GET" class="row g-3 align-items-end">
                                <input type="hidden" name="panel" value="expense_vends">
                                <div class="col-md-5">
                                    <label class="form-label small text-muted fw-bold">Search Vendor</label>
                                    <input type="text" name="v_search" class="form-control-custom"
                                        placeholder="Name, Contact, Phone..."
                                        value="<?php echo isset($_GET['v_search']) ? $_GET['v_search'] : ''; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted fw-bold">Joined From</label>
                                    <input type="date" name="v_from" class="form-control-custom"
                                        value="<?php echo isset($_GET['v_from']) ? $_GET['v_from'] : ''; ?>">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn-custom btn-primary-custom w-100"><i
                                            class="fas fa-search"></i>
                                        Search</button>
                                </div>
                                <div class="col-md-2">
                                    <a href="index.php?panel=expense_vends"
                                        class="btn-custom btn-secondary-custom w-100 text-center"><i class="fas fa-undo"></i>
                                        Reset</a>
                                </div>
                            </form>
                        </div>

                        <!-- Inline Vendor Registration Form -->
                        <div id="add-expense-vendor-form" class="card-custom mb-4 d-none">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="m-0"><i class="fas fa-plus-circle text-primary me-2"></i> Register New Vendor</h3>
                                <button class="btn btn-sm btn-secondary-custom" onclick="toggleExpenseVendorForm()">✕
                                    Close</button>
                            </div>
                            <form action="index.php" method="POST">
                                <input type="hidden" name="action" value="add_expense_vend">
                                <input type="hidden" name="panel" value="expense_vends">

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted fw-bold">Company / Vendor Name</label>
                                        <input type="text" name="vend_name" class="form-control-custom w-100" required
                                            placeholder="e.g. Electric Co, City Cleaners">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted fw-bold">Contact Person</label>
                                        <input type="text" name="contact_person" class="form-control-custom w-100"
                                            placeholder="Full Name">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted fw-bold">Phone Number</label>
                                        <input type="text" name="phone" class="form-control-custom w-100"
                                            placeholder="03xx-xxxxxxx">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted fw-bold">Email Address</label>
                                        <input type="email" name="email" class="form-control-custom w-100"
                                            placeholder="vendor@example.com">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small text-muted fw-bold">Office Address</label>
                                        <input type="text" name="address" class="form-control-custom w-100"
                                            placeholder="Full street address, city...">
                                    </div>
                                </div>
                                <div class="d-flex gap-3 mt-4">
                                    <button type="submit" class="btn-custom btn-primary-custom" style="padding: 0.8rem 2rem;">
                                        <i class="fas fa-save me-2"></i> Save Vendor Details
                                    </button>
                                    <button type="button" class="btn-custom btn-secondary-custom"
                                        onclick="toggleExpenseVendorForm()">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div class="card-custom mt-4">
                            <h3 class="mb-4"><i class="fas fa-list"></i> Vendor Directory</h3>
                            <div class="table-container-custom">
                                <table class="table-custom" id="expense-vends-table">
                                    <thead>
                                        <tr>
                                            <th>Reg. Date</th>
                                            <th>Vendor Name</th>
                                            <th>Contact Person</th>
                                            <th>Phone</th>
                                            <th>Email</th>
                                            <th>Total Spending</th>
                                            <th>Office Address</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $v_where = "WHERE 1=1";
                                        if (!empty($_GET['v_search'])) {
                                            $vs = mysqli_real_escape_string($conn, $_GET['v_search']);
                                            $v_where .= " AND (name LIKE '%$vs%' OR contact_person LIKE '%$vs%' OR phone LIKE '%$vs%')";
                                        }
                                        if (!empty($_GET['v_from'])) {
                                            $vf = mysqli_real_escape_string($conn, $_GET['v_from']);
                                            $v_where .= " AND DATE(created_at) >= '$vf'";
                                        }

                                        $vends = mysqli_query($conn, "SELECT * FROM expense_vendors $v_where ORDER BY name");
                                        if (mysqli_num_rows($vends) > 0) {
                                            while ($v = mysqli_fetch_assoc($vends)): ?>
                                                        <tr>
                                                            <td>
                                                                <div class="fw-bold text-primary bg-primary-subtle px-2 py-1 rounded-pill d-inline-block"
                                                                    style="font-size: 0.75rem;">
                                                                    <i class="far fa-calendar-alt me-1"></i>
                                                                    <?php echo date('d M, Y', strtotime($v['created_at'])); ?>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <div class="fw-bold text-primary">
                                                                    <?php echo $v['name']; ?>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <?php echo $v['contact_person'] ?: '<span class="text-muted small">Not Set</span>'; ?>
                                                            </td>
                                                            <td><code><?php echo $v['phone'] ?: '-'; ?></code></td>
                                                            <td>
                                                                <?php echo $v['email'] ?: '-'; ?>
                                                            </td>
                                                            <td>
                                                                <?php
                                                                $v_name_esc = mysqli_real_escape_string($conn, $v['name']);
                                                                $spent_q = mysqli_query($conn, "SELECT SUM(amount) FROM expenses WHERE vendor = '$v_name_esc'");
                                                                $spent = $spent_q ? mysqli_fetch_row($spent_q)[0] : 0;
                                                                ?>
                                                                <span class="fw-bold text-danger">Rs.
                                                                    <?php echo number_format($spent ?: 0); ?>
                                                                </span>
                                                            </td>
                                                            <td><span class="text-muted small">
                                                                    <?php echo $v['address'] ?: 'N/A'; ?>
                                                                </span></td>
                                                            <td class="text-end">
                                                                <div class="d-flex gap-2 justify-content-end">
                                                                    <button class="btn btn-sm btn-secondary-custom" title="Edit Vendor"
                                                                        onclick="editExpenseVendor(<?php echo $v['id']; ?>, <?php echo htmlspecialchars(json_encode($v['name'])); ?>, <?php echo htmlspecialchars(json_encode($v['contact_person'] ?: '')); ?>, <?php echo htmlspecialchars(json_encode($v['phone'] ?: '')); ?>, <?php echo htmlspecialchars(json_encode($v['email'] ?: '')); ?>, <?php echo htmlspecialchars(json_encode($v['address'] ?: '')); ?>)">
                                                                        <i class="fas fa-edit"></i>
                                                                    </button>
                                                                    <form action="index.php" method="POST" style="display:inline;">
                                                                        <input type="hidden" name="action" value="delete_expense_vend">
                                                                        <input type="hidden" name="id" value="<?php echo $v['id']; ?>">
                                                                        <input type="hidden" name="panel" value="expense_vends">
                                                                        <button type="submit"
                                                                            class="btn btn-sm btn-secondary-custom text-danger"
                                                                            onclick="return confirm('Delete This Vendor?')">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                <?php endwhile;
                                        } else {
                                            echo "<tr><td colspan='8' class='text-center text-muted p-5'>No expense vendors found.</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            <?php endif; ?>

            <!-- Expenses Panel -->
            <?php if (hasPermission('manage_sales')): ?>
                    <div id="expenses" class="panel">
                        <div class="dashboard-header">
                            <div>
                                <h1 class="fw-bold m-0" style="font-size: 1.75rem;"><i
                                        class="fas fa-receipt text-primary me-2"></i>
                                    Expense Management</h1>
                                <p class="text-muted m-0">Track and monitor your business operational costs.</p>
                            </div>
                            <div class="d-flex gap-3">
                                <div class="export-group">
                                    <button class="btn-export" onclick="exportTable('expenses-table', 'excel')"><i
                                            class="fas fa-file-excel text-success"></i> Excel</button>
                                    <button class="btn-export" onclick="exportTable('expenses-table', 'pdf')"><i
                                            class="fas fa-file-pdf text-danger"></i> PDF</button>
                                </div>
                                <button class="btn-custom btn-secondary-custom me-2"
                                    onclick="window.open('report_viewer.php?type=expense', '_blank')">
                                    <i class="fas fa-chart-pie"></i> Reports
                                </button>
                                <button class="btn-custom btn-primary-custom" onclick="toggleExpenseForm()">
                                    <i class="fas fa-plus"></i> Record Expense
                                </button>
                            </div>
                        </div>

                        <!-- Separate Inline Add Expense Form -->
                        <div id="add-expense-form" class="card-custom mb-4 d-none">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="m-0"><i class="fas fa-plus-circle text-primary me-2"></i> Record New Expense</h3>
                                <button class="btn btn-sm btn-secondary-custom" onclick="toggleExpenseForm()">✕
                                    Close</button>
                            </div>
                            <form action="index.php" method="POST">
                                <input type="hidden" name="action" value="add_expense">
                                <input type="hidden" name="panel" value="expenses">

                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-bold">Date</label>
                                        <input type="date" name="expense_date" class="form-control-custom w-100" required
                                            value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-bold">Expense Head</label>
                                        <select name="expense_head" id="expense_head_select" class="form-control-custom w-100"
                                            required onchange="syncExpenseCategory()">
                                            <option value="">Select Head</option>
                                            <?php
                                            $eh_q = mysqli_query($conn, "SELECT h.*, c.name as cat_name FROM expense_heads h LEFT JOIN expense_categories c ON h.category_id = c.id ORDER BY h.name");
                                            while ($eh = mysqli_fetch_assoc($eh_q))
                                                echo "<option value='{$eh['name']}' data-cat='{$eh['cat_name']}'>{$eh['name']}</option>";
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-bold">Category</label>
                                        <select name="category" id="expense_cat_select" class="form-control-custom w-100"
                                            required>
                                            <option value="">Select Category</option>
                                            <?php
                                            $ec_q = mysqli_query($conn, "SELECT * FROM expense_categories ORDER BY name");
                                            while ($ec = mysqli_fetch_assoc($ec_q))
                                                echo "<option value='{$ec['name']}'>{$ec['name']}</option>";
                                            ?>
                                            <option value="Other">Other / Misc</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-bold">Paid To (Vendor)</label>
                                        <select name="vendor" class="form-control-custom w-100">
                                            <option value="N/A">N/A</option>
                                            <?php
                                            $ev_q = mysqli_query($conn, "SELECT * FROM expense_vendors ORDER BY name");
                                            while ($ev = mysqli_fetch_assoc($ev_q))
                                                echo "<option value='{$ev['name']}'>{$ev['name']}</option>";
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted fw-bold">Description / Particulars</label>
                                        <input type="text" name="description" class="form-control-custom w-100" required
                                            placeholder="e.g. Electricity bill for Jan 2024">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-bold">Amount (Rs.)</label>
                                        <input type="number" name="amount" step="0.01" class="form-control-custom w-100"
                                            required placeholder="0.00">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted fw-bold">Payment Method</label>
                                        <select name="payment_method" class="form-control-custom w-100" required>
                                            <option value="Cash">Cash</option>
                                            <option value="Bank Transfer">Bank Transfer</option>
                                            <option value="EasyPaisa">EasyPaisa</option>
                                            <option value="JazzCash">JazzCash</option>
                                            <option value="Cheque">Cheque</option>
                                        </select>
                                    </div>
                                    <div class="col-12 mt-4">
                                        <button type="submit" class="btn-custom btn-primary-custom w-100">
                                            <i class="fas fa-save me-2"></i> Save Expense Record
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="compact-search-area">
                            <form action="index.php" method="GET">
                                <input type="hidden" name="panel" value="expenses">
                                <div class="search-input-group">
                                    <label class="text-muted fw-bold">Search Record</label>
                                    <input type="text" name="search" class="form-control-custom"
                                        placeholder="Description, Vendor, Category..."
                                        value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>">
                                </div>
                                <div class="date-input-group">
                                    <label class="text-muted fw-bold">From</label>
                                    <input type="date" name="from_date" class="form-control-custom"
                                        value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01'); ?>">
                                </div>
                                <div class="date-input-group">
                                    <label class="text-muted fw-bold">To</label>
                                    <input type="date" name="to_date" class="form-control-custom"
                                        value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d'); ?>">
                                </div>
                                <div class="ms-auto pt-4 d-flex gap-2">
                                    <button type="submit" class="btn-custom btn-primary-custom px-4">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                    <a href="index.php?panel=expenses" class="btn btn-sm btn-secondary-custom p-2 px-3"
                                        title="Reset Filters">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                </div>
                            </form>
                        </div>

                        <div class="card-custom">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="m-0"><i class="fas fa-list"></i> Expense Ledger</h3>

                                <?php
                                $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-01-01');
                                $to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
                                $where = "WHERE expense_date BETWEEN '$from_date' AND '$to_date'";

                                if (!empty($_GET['search'])) {
                                    $s = mysqli_real_escape_string($conn, $_GET['search']);
                                    $where .= " AND (description LIKE '%$s%' OR vendor LIKE '%$s%' OR category LIKE '%$s%')";
                                }

                                $te_q = mysqli_query($conn, "SELECT SUM(amount) FROM expenses $where");
                                $total_expense = ($te_q) ? mysqli_fetch_row($te_q)[0] : 0;
                                ?>
                                <div class="summary-box">
                                    <span class="summary-label">Total Spending</span>
                                    <span class="summary-value">Rs.
                                        <?php echo number_format((float) $total_expense); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="table-container-custom">
                                <table class="table-custom" id="expenses-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Head</th>
                                            <th>Description</th>
                                            <th>Paid To</th>
                                            <th>Vendor Contact</th>
                                            <th>Category</th>
                                            <th>Method</th>
                                            <th>Amount</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $exp_q = mysqli_query($conn, "SELECT * FROM expenses $where ORDER BY expense_date DESC");
                                        if ($exp_q && mysqli_num_rows($exp_q) > 0) {
                                            while ($exp = mysqli_fetch_assoc($exp_q)):
                                                $method_badge = ($exp['payment_method'] == 'Cash') ? 'bg-success' : 'bg-primary';
                                                $v_q = mysqli_query($conn, "SELECT contact_person, phone FROM expense_vendors WHERE name = '" . mysqli_real_escape_string($conn, $exp['vendor']) . "' LIMIT 1");
                                                $v_row = $v_q ? mysqli_fetch_assoc($v_q) : null;
                                                $v_meta = ($v_row) ? "<div class='small text-muted fw-normal' style='font-size:0.7rem;'><i class='fas fa-user-circle me-1'></i>" . ($v_row['contact_person'] ?: 'N/A') . " | <i class='fas fa-phone-alt me-1'></i>" . ($v_row['phone'] ?: 'N/A') . "</div>" : "";
                                                ?>
                                                        <tr>
                                                            <td data-label='Date'>
                                                                <div class='fw-semibold'>
                                                                    <?php echo date('d M, Y', strtotime($exp['expense_date'])); ?>
                                                                </div>
                                                            </td>
                                                            <td data-label='Head'><span
                                                                    class='badge bg-light text-dark border border-secondary-subtle'>
                                                                    <?php echo $exp['expense_head']; ?>
                                                                </span>
                                                            </td>
                                                            <td data-label='Description'>
                                                                <?php echo $exp['description']; ?>
                                                            </td>
                                                            <td data-label='Paid To' class='fw-bold' style='color: #0f172a;'>
                                                                <?php echo $exp['vendor']; ?>
                                                            </td>
                                                            <td data-label='Vendor Contact'>
                                                                <?php echo $v_meta; ?>
                                                            </td>
                                                            <td data-label='Category'><span class='badge bg-secondary'>
                                                                    <?php echo $exp['category']; ?>
                                                                </span></td>
                                                            <td data-label='Method'><span class='badge <?php echo $method_badge; ?>'
                                                                    style='font-size:0.7rem;'>
                                                                    <?php echo $exp['payment_method']; ?>
                                                                </span></td>
                                                            <td data-label='Amount' class='fw-bold text-danger'>Rs.
                                                                <?php echo number_format($exp['amount']); ?>
                                                            </td>
                                                            <td data-label='Actions'>
                                                                <div class='d-flex gap-2'>
                                                                    <button class='btn btn-sm btn-secondary-custom' onclick='window.print()'
                                                                        title='Print Record'><i class='fas fa-print'></i></button>
                                                                    <button class='btn btn-sm btn-secondary-custom' title='Edit Expense'
                                                                        onclick="window.open('edit_expense.php?id=<?php echo $exp['id']; ?>', 'EditExpense', 'width=700,height=800')"><i
                                                                            class='fas fa-edit'></i></button>
                                                                    <form action='index.php' method='POST'
                                                                        onsubmit='return confirm("Delete this expense?")'>
                                                                        <input type='hidden' name='action' value='delete_expense'>
                                                                        <input type='hidden' name='id' value='<?php echo $exp['id']; ?>'>
                                                                        <input type='hidden' name='panel' value='expenses'>
                                                                        <button type='submit'
                                                                            class='btn btn-sm btn-secondary-custom text-danger'
                                                                            title='Delete'><i class='fas fa-trash'></i></button>
                                                                    </form>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                <?php endwhile;
                                        } else {
                                            echo "<tr><td colspan='9' class='text-center text-muted p-5'>No expenses matched your search criteria.</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            <?php endif; ?>

        </div> <!-- end content-wrapper -->
    </main>

    <!-- Modals -->

    <!-- Sale Modal -->
    <div class="modal fade" id="saleModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-custom">
                <h2 id="saleTitle" class="fw-bold mb-4">Process New Sale</h2>
                <form action="index.php" method="POST">
                    <input type="hidden" name="action" value="process_sale">
                    <input type="hidden" name="panel" id="salePanel">
                    <div class="mb-3">
                        <label>Select Product from Stock</label>
                        <select name="product_id" class="form-control-custom">
                            <?php
                            $q = mysqli_query($conn, "SELECT p.*, c.name as category_name 
                                                      FROM products p 
                                                      LEFT JOIN categories c ON p.category_id = c.id 
                                                      WHERE p.stock_quantity>0 
                                                      ORDER BY p.name");
                            while ($p = mysqli_fetch_assoc($q)) {
                                $cat_text = $p['category_name'] ? " [{$p['category_name']}]" : "";
                                echo "<option value='{$p['id']}'>{$p['name']}$cat_text (Rs. " . number_format($p['selling_price']) . ")</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>IMEI / Serial Number</label>
                        <input type="text" name="imei" class="form-control-custom" placeholder="15-digit IMEI" required>
                    </div>
                    <div class="mb-3">
                        <label>Confirm Sale Amount (Rs.)</label>
                        <input type="number" name="paid_amount" class="form-control-custom" required>
                    </div>
                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" class="btn-custom btn-primary-custom flex-grow-1">Finalize
                            Transaction</button>
                        <button type="button" class="btn-custom btn-secondary-custom"
                            data-bs-dismiss="modal">Discard</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

    <!-- Export Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('active');
            document.querySelector('.sidebar-overlay').classList.toggle('active');
        }

        // Add padding-top to main-content on mobile
        function adjustMobileLayout() {
            const mainContent = document.querySelector('.main-content');
            if (window.innerWidth <= 992) {
                mainContent.style.paddingTop = '90px';
            } else {
                mainContent.style.paddingTop = '2.5rem';
            }
        }
        window.addEventListener('resize', adjustMobileLayout);
        window.addEventListener('DOMContentLoaded', adjustMobileLayout);

        // Theme Management
        function setTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            const icon = document.getElementById('theme-icon');
            const text = document.getElementById('theme-text');
            if (icon && text) {
                if (theme === 'dark') {
                    icon.className = 'fas fa-sun';
                    text.innerText = 'Light Mode';
                } else {
                    icon.className = 'fas fa-moon';
                    text.innerText = 'Dark Mode';
                }
            }
        }

        function toggleTheme() {
            const currentTheme = localStorage.getItem('theme') || 'light';
            setTheme(currentTheme === 'light' ? 'dark' : 'light');
        }

        // Apply theme immediately to prevent flash
        (function () {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();

        $(document).ready(function () {
            // Update UI after DOM ready
            const savedTheme = localStorage.getItem('theme') || 'light';
            setTheme(savedTheme);

            // Initialize DataTables for all tables with .table-custom
            $('.table-custom').each(function () {
                // Only init if table has data and no colspan (empty state) rows
                if ($(this).find('tbody tr').length > 0 && !$(this).find('td[colspan]').length) {
                    var tableId = $(this).attr('id');
                    var config = {
                        responsive: true,
                        pageLength: 10,
                        order: [], // Keep server-side order by default
                        columnDefs: [
                            { orderable: false, targets: -1 } // Disable sorting on Actions column
                        ],
                        language: {
                            search: "_INPUT_",
                            searchPlaceholder: "Search records...",
                        }
                    };

                    // Disable search for tables with custom search forms
                    const noSearchTables = [
                        'inv-table', 'purc-table', 'new_s-table', 'used_s-table',
                        'expenses-table', 'vend-table', 'expense-heads-table',
                        'expense-cats-table', 'expense-vends-table', 'claims-table'
                    ];

                    if (noSearchTables.includes(tableId)) {
                        config.searching = false;
                    }

                    var dt = $(this).DataTable(config);
                    // Ensure responsiveness on tab/panel switch
                    $('button[onclick*="showP"]').on('click', function () {
                        setTimeout(() => dt.responsive.recalc(), 200);
                    });
                }
            });
        });

        function exportTable(tableId, format) {
            const table = document.getElementById(tableId);
            const title = tableId.split('-')[0].charAt(0).toUpperCase() + tableId.split('-')[0].slice(1) + " Record";

            if (format === 'excel') {
                const wb = XLSX.utils.table_to_book(table);
                XLSX.writeFile(wb, title + ".xlsx");
            } else if (format === 'pdf') {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF();
                doc.text(title, 14, 15);
                doc.autoTable({ html: '#' + tableId, startY: 20 });
                doc.save(title + ".pdf");
            } else if (format === 'word') {
                let html = '<html><head><meta charset="utf-8"></head><body>';
                html += '<h2>' + title + '</h2>';
                html += table.outerHTML;
                html += '</body></html>';

                const blob = new Blob(['\ufeff', html], {
                    type: 'application/msword'
                });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = title + ".doc";
                link.click();
            }
        }

        function printInvoice(saleId) {
            window.open('print_invoice.php?id=' + saleId, 'PrintInvoice', 'width=900,height=700,scrollbars=yes,resizable=yes');
        }

        function togglePermissionsRow(userId) {
            const row = document.getElementById('perm-row-' + userId);
            if (row.classList.contains('d-none')) {
                row.classList.remove('d-none');
            } else {
                row.classList.add('d-none');
            }
        }
        function toggleExpenseForm() {
            const form = document.getElementById('add-expense-form');
            if (form.classList.contains('d-none')) {
                form.classList.remove('d-none');
                window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
            } else {
                form.classList.add('d-none');
            }
        }
        function toggleExpenseVendorForm() {
            const form = document.getElementById('add-expense-vendor-form');
            if (form.classList.contains('d-none')) {
                form.classList.remove('d-none');
                window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
            } else {
                form.classList.add('d-none');
            }
        }
        function editExpenseVendor(id, name, contact, phone, email, address) {
            const formContainer = document.getElementById('add-expense-vendor-form');
            formContainer.classList.remove('d-none');

            const form = formContainer.querySelector('form');
            form.querySelector('[name="action"]').value = 'update_expense_vend';
            formContainer.querySelector('h3').innerHTML = '<i class="fas fa-edit"></i> Edit Vendor: ' + name;

            // Add ID field if not exists
            if (!form.querySelector('[name="id"]')) {
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'id';
                form.appendChild(idInput);
            }

            form.querySelector('[name="id"]').value = id;
            form.querySelector('[name="vend_name"]').value = name;
            form.querySelector('[name="contact_person"]').value = contact;
            form.querySelector('[name="phone"]').value = phone;
            form.querySelector('[name="email"]').value = email;
            form.querySelector('[name="address"]').value = address;

            form.querySelector('button[type="submit"]').innerHTML = '<i class="fas fa-save me-2"></i> Update Vendor';

            window.scrollTo({ top: formContainer.offsetTop - 50, behavior: 'smooth' });
        }
        function toggleClaimForm() {
            const form = document.getElementById('add-claim-form');
            if (form.classList.contains('d-none')) {
                form.classList.remove('d-none');
                document.getElementById('claimFormTitle').innerHTML = '<i class="fas fa-plus-circle text-primary me-2"></i> Record New Claim';
                form.querySelector('form').reset();
                document.getElementById('claim_id').value = '';
                window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
            } else {
                form.classList.add('d-none');
            }
        }

        function editClaim(data) {
            const form = document.getElementById('add-claim-form');
            form.classList.remove('d-none');
            document.getElementById('claimFormTitle').innerHTML = '<i class="fas fa-edit text-primary me-2"></i> Edit Claim: ' + data.imei_serial;

            document.getElementById('claim_id').value = data.id;
            form.querySelector('[name="imei_serial"]').value = data.imei_serial;
            form.querySelector('[name="customer_name"]').value = data.customer_name;
            form.querySelector('[name="customer_phone"]').value = data.customer_phone;
            form.querySelector('[name="brand_vendor"]').value = data.brand_vendor;
            form.querySelector('[name="fault_description"]').value = data.fault_description;
            form.querySelector('[name="tracking_no"]').value = data.tracking_no;
            form.querySelector('[name="status"]').value = data.status;

            window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
        }

        function toggleRepairForm() {
            const form = document.getElementById('repair-entry-form');
            if (form.classList.contains('d-none')) {
                form.classList.remove('d-none');
                document.getElementById('repairFormTitle').innerHTML = '<i class="fas fa-plus-circle text-primary me-2"></i> New Repair Job';
                form.querySelector('form').reset();
                document.getElementById('repair_id').value = '';
                window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
            } else {
                form.classList.add('d-none');
            }
        }

        function editRepair(data) {
            const form = document.getElementById('repair-entry-form');
            form.classList.remove('d-none');
            document.getElementById('repairFormTitle').innerHTML = '<i class="fas fa-edit text-primary me-2"></i> Edit Repair: #' + data.id;

            document.getElementById('repair_id').value = data.id;
            form.querySelector('[name="device_name"]').value = data.device_name;
            form.querySelector('[name="imei_serial"]').value = data.imei_serial;
            form.querySelector('[name="customer_name"]').value = data.customer_name;
            form.querySelector('[name="customer_phone"]').value = data.customer_phone;
            form.querySelector('[name="problem_description"]').value = data.problem_description;
            form.querySelector('[name="estimated_cost"]').value = data.estimated_cost;
            form.querySelector('[name="actual_cost"]').value = data.actual_cost;
            form.querySelector('[name="status"]').value = data.status;
            form.querySelector('[name="image"]').value = data.image;

            window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
        }

        function showP(id, el) {
            document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            document.querySelectorAll('.nav-link-custom').forEach(i => i.classList.remove('active'));
            if (el) el.classList.add('active');

            // Persist panel via URL without reload
            const url = new URL(window.location);
            url.searchParams.set('panel', id);
            window.history.pushState({}, '', url);

            // Close sidebar on mobile after selection
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            if (sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        }

        // State management for current sale
        function setSaleType(p) {
            document.getElementById('salePanel').value = p;
            document.getElementById('saleTitle').innerText = (p == 'new_s' ? 'New Mobile Sale' : 'Used Mobile Sale');
        }

        // State management for current sale

        // Real-time IMEI/Model Lookup
        const imeiInput = document.querySelector('input[name="imei"]');
        const productSelect = document.querySelector('select[name="product_id"]');
        const priceInput = document.querySelector('input[name="paid_amount"]');

        if (imeiInput) {
            imeiInput.addEventListener('input', function (e) {
                const query = e.target.value;
                if (query.length >= 4) { // Trigger after 4 chars for flex lookup
                    fetch(`index.php?ajax=lookup&query=${query}`)
                        .then(res => res.json())
                        .then(res => {
                            if (res.success) {
                                // Auto-select product
                                productSelect.value = res.data.id;
                                // Auto-fill price if empty
                                if (!priceInput.value) priceInput.value = res.data.selling_price;

                                // Visual feedback
                                imeiInput.style.borderColor = 'var(--primary)';
                                imeiInput.style.boxShadow = '0 0 0 4px var(--primary-glow)';
                            }
                        });
                }
            });
        }

        function syncExpenseCategory() {
            const headSelect = document.getElementById('expense_head_select');
            const catSelect = document.getElementById('expense_cat_select');
            const selectedOption = headSelect.options[headSelect.selectedIndex];
            const categoryName = selectedOption.getAttribute('data-cat');

            if (categoryName && categoryName !== '') {
                for (let i = 0; i < catSelect.options.length; i++) {
                    if (catSelect.options[i].value === categoryName) {
                        catSelect.selectedIndex = i;
                        break;
                    }
                }
            }
        }

        // URL Routing Logic
        const params = new URLSearchParams(window.location.search);
        const active = params.get('panel');
        if (active) {
            const btn = document.querySelector(`[onclick*="'${active}'"]`);
            if (btn) showP(active, btn);
        }

        // Global Search Functionality
        function searchGlobal(query) {
            const activePanel = document.querySelector('.panel.active');
            if (!activePanel) return;

            // Try to find a search input in the active panel and sync it
            const panelSearchInput = activePanel.querySelector('input[name="search"]');

            // Handle DataTables Filtering
            const table = activePanel.querySelector('table');
            if (table && table.id) {
                if ($.fn.DataTable.isDataTable('#' + table.id)) {
                    $('#' + table.id).DataTable().search(query).draw();
                }
            }
        }

        // Warranty Claims Functions
        function toggleClaimForm() {
            const form = document.getElementById('add-claim-form');
            if (form.classList.contains('d-none')) {
                form.classList.remove('d-none');
                // Reset form
                form.querySelector('form').reset();
                document.getElementById('claim_id').value = '';
                document.getElementById('claimFormTitle').innerHTML = '<i class="fas fa-plus-circle text-primary me-2"></i> Record New Claim';
                window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
            } else {
                form.classList.add('d-none');
            }
        }

        function editClaim(data) {
            const form = document.getElementById('add-claim-form');
            form.classList.remove('d-none');

            document.getElementById('claim_id').value = data.id;
            document.getElementById('claimFormTitle').innerHTML = '<i class="fas fa-edit text-warning me-2"></i> Edit Claim #' + data.id;

            // Populate form fields
            document.getElementById('sale_id_hidden').value = data.sale_id || '';
            document.getElementById('sale_id_lookup').value = data.sale_id || '';

            document.getElementById('product_name').value = data.product_name || '';
            document.getElementById('product_name_display').innerText = data.product_name || 'N/A';

            document.getElementById('imei_serial').value = data.imei_serial || '';
            document.getElementById('imei_display').innerText = data.imei_serial || '-';

            document.getElementById('customer_name').value = data.customer_name || '';
            document.getElementById('customer_phone').value = data.customer_phone || '';
            document.getElementById('brand_vendor').value = data.brand_vendor || '';
            document.getElementById('fault_description').value = data.fault_description || '';
            document.getElementById('claim_status').value = data.status || 'pending';

            // Note: sale_date is not stored in claims table, so we provide context
            document.getElementById('sale_date').value = 'Search again to view date';

            window.scrollTo({ top: form.offsetTop - 100, behavior: 'smooth' });
        }

        // Sale ID Lookup for Claims
        document.addEventListener('DOMContentLoaded', function () {
            const saleIdInput = document.getElementById('sale_id_lookup');
            if (saleIdInput) {
                let typingTimer;
                const doneTypingInterval = 800; // Wait 800ms after user stops typing

                saleIdInput.addEventListener('input', function () {
                    clearTimeout(typingTimer);
                    const saleId = this.value.trim();

                    if (saleId.length >= 3) {
                        typingTimer = setTimeout(function () {
                            fetchSaleDetails(saleId);
                        }, doneTypingInterval);
                    }
                });

                saleIdInput.addEventListener('blur', function () {
                    const saleId = this.value.trim();
                    if (saleId.length >= 3) {
                        fetchSaleDetails(saleId);
                    }
                });
            }
        });

        function fetchSaleDetails(saleId) {
            // Show loading state
            const saleIdInput = document.getElementById('sale_id_lookup');
            const poductNameDisplay = document.getElementById('product_name_display');
            poductNameDisplay.innerText = 'Searching...';
            saleIdInput.style.borderColor = '#3b82f6';

            fetch('get_sale_details.php?sale_id=' + encodeURIComponent(saleId))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Populate form fields
                        document.getElementById('sale_id_hidden').value = data.data.sale_id;
                        document.getElementById('product_name').value = data.data.product_name;
                        document.getElementById('product_name_display').innerText = data.data.product_name || 'N/A';

                        document.getElementById('imei_serial').value = data.data.imei_number;
                        document.getElementById('imei_display').innerText = data.data.imei_number || 'N/A';

                        document.getElementById('customer_name').value = data.data.customer_name;
                        document.getElementById('customer_phone').value = data.data.customer_phone;

                        // Populate Sale Date
                        const saleDate = new Date(data.data.sale_date);
                        const formattedDate = saleDate.toLocaleDateString('en-GB', {
                            day: '2-digit', month: 'short', year: 'numeric'
                        });
                        document.getElementById('sale_date').value = formattedDate;

                        // Success feedback
                        saleIdInput.style.borderColor = '#10b981';
                        setTimeout(() => {
                            saleIdInput.style.borderColor = '';
                        }, 2000);
                    } else {
                        // Error feedback
                        resetClaimFormAutoFields();
                        poductNameDisplay.innerText = 'Sale Not Found';

                        saleIdInput.style.borderColor = '#ef4444';
                        setTimeout(() => {
                            saleIdInput.style.borderColor = '';
                            poductNameDisplay.innerText = 'Waiting for Sale ID...';
                        }, 3000);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    resetClaimFormAutoFields();
                    poductNameDisplay.innerText = 'Error Loading Data';
                    saleIdInput.style.borderColor = '#ef4444';
                    setTimeout(() => {
                        saleIdInput.style.borderColor = '';
                        poductNameDisplay.innerText = 'Waiting for Sale ID...';
                    }, 3000);
                });
        }

        function resetClaimFormAutoFields() {
            document.getElementById('sale_id_hidden').value = '';
            document.getElementById('product_name').value = '';
            document.getElementById('product_name_display').innerText = 'Waiting for Sale ID...';
            document.getElementById('imei_serial').value = '';
            document.getElementById('imei_display').innerText = '-';
            document.getElementById('customer_name').value = '';
            document.getElementById('customer_phone').value = '';
            document.getElementById('sale_date').value = '';
        }
    </script>
</body>

</html>