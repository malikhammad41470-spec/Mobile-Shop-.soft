<?php
require_once('config.php');
checkLogin();

$edit_mode = false;
$vendor = [
    'id' => '',
    'company_name' => '',
    'contact_person' => '',
    'phone' => '',
    'email' => '',
    'product_name' => '',
    'product_quantity' => '',
    'address' => ''
];

if (isset($_GET['id'])) {
    $edit_mode = true;
    $id = (int) $_GET['id'];
    $res = mysqli_query($conn, "SELECT * FROM suppliers WHERE id = $id");
    if ($res && mysqli_num_rows($res) > 0) {
        $vendor = mysqli_fetch_assoc($res);
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $company = mysqli_real_escape_string($conn, $_POST['company_name']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact_person']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $product_quantity = (int) $_POST['product_quantity'];
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        $id = (int) $_POST['id'];
        $sql = "UPDATE suppliers SET company_name='$company', contact_person='$contact', phone='$phone', email='$email', product_name='$product_name', product_quantity=$product_quantity, address='$address' WHERE id=$id";
    } else {
        $sql = "INSERT INTO suppliers (company_name, contact_person, phone, email, product_name, product_quantity, address) VALUES ('$company', '$contact', '$phone', '$email', '$product_name', $product_quantity, '$address')";
    }

    if (mysqli_query($conn, $sql)) {
        echo "<script>
            if (window.opener) {
                window.opener.location.reload();
                window.close();
            } else {
                window.location.href = 'index.php?panel=vend&success=done';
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
        <?php echo $edit_mode ? 'Edit Vendor' : 'Add New Vendor'; ?> | Malik Mobile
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
            max-width: 600px;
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
        <h2 class="fw-bold mb-4"><i class="fas fa-truck me-2" style="color:var(--primary);"></i>
            <?php echo $edit_mode ? 'Update Vendor' : 'Register New Vendor'; ?>
        </h2>
        <form action="add_vendor.php" method="POST">
            <input type="hidden" name="id" value="<?php echo $vendor['id']; ?>">

            <div class="mb-3">
                <label>Company Name</label>
                <input type="text" name="company_name" class="form-control-custom w-100"
                    value="<?php echo $vendor['company_name']; ?>" placeholder="e.g. Samsung Pakistan" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Contact Person</label>
                    <input type="text" name="contact_person" class="form-control-custom w-100"
                        value="<?php echo $vendor['contact_person']; ?>" placeholder="Manager Name">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control-custom w-100"
                        value="<?php echo $vendor['phone']; ?>" placeholder="03xxxxxxxxx" required>
                </div>
            </div>

            <div class="mb-3">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control-custom w-100"
                    value="<?php echo $vendor['email']; ?>" placeholder="info@company.com">
            </div>

            <div class="row">
                <div class="col-md-8 mb-3">
                    <label>Main Product / Item Supplied</label>
                    <input type="text" name="product_name" class="form-control-custom w-100"
                        value="<?php echo $vendor['product_name']; ?>" placeholder="e.g. Samsung Galaxy S23 Mobile">
                </div>
                <div class="col-md-4 mb-3">
                    <label>Quantity</label>
                    <input type="number" name="product_quantity" class="form-control-custom w-100"
                        value="<?php echo $vendor['product_quantity']; ?>" placeholder="0">
                </div>
            </div>

            <div class="mb-3">
                <label>Business Address</label>
                <textarea name="address" class="form-control-custom w-100"
                    rows="3"><?php echo $vendor['address']; ?></textarea>
            </div>

            <button type="submit" class="btn-primary-custom">
                <?php echo $edit_mode ? 'Update Vendor Details' : 'Save Vendor Record'; ?>
            </button>
        </form>
    </div>
</body>

</html>