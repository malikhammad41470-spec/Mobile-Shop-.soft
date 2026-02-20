<?php
require_once('config.php');
checkLogin();

$edit_mode = false;
$product = [
    'id' => '',
    'name' => '',
    'model_no' => '',
    'category_id' => '',
    'cost_price' => '',
    'selling_price' => '',
    'stock_quantity' => '',
    'created_at' => date('Y-m-d')
];

if (isset($_GET['id'])) {
    $edit_mode = true;
    $id = (int) $_GET['id'];
    $res = mysqli_query($conn, "SELECT * FROM products WHERE id = $id");
    if ($res && mysqli_num_rows($res) > 0) {
        $product = mysqli_fetch_assoc($res);
        $product['created_at'] = explode(' ', $product['created_at'])[0];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $model = mysqli_real_escape_string($conn, $_POST['model']);
    $cat = (int) $_POST['category_id'];
    $cost = (float) $_POST['cost'];
    $price = (float) $_POST['price'];
    $stock = (int) $_POST['stock'];
    $date = mysqli_real_escape_string($conn, $_POST['date']);
    $image = mysqli_real_escape_string($conn, $_POST['image']);

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        $id = (int) $_POST['id'];
        $sql = "UPDATE products SET name='$name', model_no='$model', category_id=$cat, cost_price=$cost, selling_price=$price, stock_quantity=$stock, created_at='$date', image='$image' WHERE id=$id";
    } else {
        $sql = "INSERT INTO products (name, model_no, category_id, cost_price, selling_price, stock_quantity, created_at, image) VALUES ('$name', '$model', $cat, $cost, $price, $stock, '$date', '$image')";
    }

    if (mysqli_query($conn, $sql)) {
        $notif_msg = (isset($_POST['id']) && !empty($_POST['id'])) ? "Product updated: $name" : "New product entry: $name";
        add_notification($notif_msg, 'success');
        echo "<script>
            if (window.opener) {
                window.opener.location.reload();
                window.close();
            } else {
                window.location.href = 'index.php?panel=inv&success=done';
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
    <title>
        <?php echo $edit_mode ? 'Edit Product' : 'Add New Product'; ?> | Malik Mobile
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
            background: #ffffff !important;
            border: 1px solid var(--border) !important;
            color: var(--text-main) !important;
            padding: 0.75rem 1rem !important;
            border-radius: 0.5rem !important;
            margin-top: 0.5rem;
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
        <h2 class="fw-bold mb-4">
            <?php echo $edit_mode ? 'Update Product Record' : 'Add New Product'; ?>
        </h2>
        <form action="add_product.php" method="POST">
            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">

            <div class="mb-3">
                <label>Entry Date</label>
                <input type="date" name="date" class="form-control-custom w-100"
                    value="<?php echo $product['created_at']; ?>" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Product Model / Barcode <span id="scan-status" class="badge-status badge-success ms-2"
                            style="display:none; font-size: 0.6rem; padding: 2px 8px;">Scanner Ready</span></label>
                    <input type="text" name="model" id="barcode-input" class="form-control-custom w-100"
                        value="<?php echo $product['model_no']; ?>" placeholder="Scan or Type Here" required autofocus>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control-custom w-100"
                        value="<?php echo $product['name']; ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Category</label>
                    <select name="category_id" class="form-control-custom w-100">
                        <?php
                        $q = mysqli_query($conn, "SELECT * FROM categories");
                        while ($c = mysqli_fetch_assoc($q)) {
                            $sel = ($c['id'] == $product['category_id']) ? 'selected' : '';
                            echo "<option value='{$c['id']}' $sel>{$c['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Initial Stock Level</label>
                    <input type="number" name="stock" class="form-control-custom w-100"
                        value="<?php echo $product['stock_quantity']; ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Cost Price (Rs.)</label>
                    <input type="number" name="cost" class="form-control-custom w-100"
                        value="<?php echo $product['cost_price']; ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Selling Price (Rs.)</label>
                    <input type="number" name="price" class="form-control-custom w-100"
                        value="<?php echo $product['selling_price']; ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-12 mb-3">
                    <label>Product Image URL</label>
                    <input type="text" name="image" class="form-control-custom w-100"
                        value="<?php echo isset($product['image']) ? $product['image'] : ''; ?>"
                        placeholder="Paste image link here (e.g. https://example.com/phone.jpg)">
                    <div class="small text-muted mt-1">Provide a high-quality link to show the product on the dashboard.
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-primary-custom">
                <?php echo $edit_mode ? 'Update Product Record' : 'Save Product Entry'; ?>
            </button>
        </form>
    </div>

    <script>
        const barcodeInput = document.getElementById('barcode-input');
        const scanStatus = document.getElementById('scan-status');

        barcodeInput.addEventListener('focus', () => {
            scanStatus.style.display = 'inline-block';
            barcodeInput.style.borderColor = 'var(--primary)';
        });

        barcodeInput.addEventListener('blur', () => {
            scanStatus.style.display = 'none';
        });

        barcodeInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (this.value.length > 4) {
                    this.style.borderColor = '#10b981';
                    setTimeout(() => {
                        document.getElementsByName('name')[0].focus();
                    }, 100);
                }
            }
        });

        window.onload = () => barcodeInput.focus();
    </script>
</body>

</html>