<?php
require_once('config.php');
checkLogin();

header('Content-Type: application/json');

if (isset($_GET['sale_id'])) {
    $sale_id = mysqli_real_escape_string($conn, $_GET['sale_id']);

    // Query to get sale details with customer and product info
    $query = "SELECT 
                s.id,
                s.sale_invoice_id,
                s.customer_name,
                s.customer_phone,
                p.name as product_name,
                it.imei_number,
                s.created_at,
                s.paid_amount
              FROM sales s
              LEFT JOIN sale_items si ON s.id = si.sale_id
              LEFT JOIN products p ON si.product_id = p.id
              LEFT JOIN imei_tracking it ON si.imei_id = it.id
              WHERE s.sale_invoice_id = '$sale_id' OR s.id = '$sale_id'
              LIMIT 1";

    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);
        echo json_encode([
            'success' => true,
            'data' => [
                'sale_id' => $data['id'],
                'sale_invoice_id' => $data['sale_invoice_id'],
                'customer_name' => $data['customer_name'] ?: 'Walk-in Customer',
                'customer_phone' => $data['customer_phone'] ?: '',
                'product_name' => $data['product_name'] ?: '',
                'imei_number' => $data['imei_number'] ?: '',
                'sale_date' => $data['created_at'],
                'amount' => $data['paid_amount']
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Sale ID not found. Please check and try again.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No Sale ID provided.'
    ]);
}
?>