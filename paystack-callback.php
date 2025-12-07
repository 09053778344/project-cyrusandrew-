<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/paystack_config.php';

// Paystack sends ?reference=... to this URL
if (!isset($_GET['reference'])) {
    echo "<script>alert('Missing payment reference.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

$reference = preg_replace('/[^A-Za-z0-9_\-]/', '', $_GET['reference']);

// Verify payment with Paystack
$ch = curl_init('https://api.paystack.co/transaction/verify/'.urlencode($reference));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer '.PAYSTACK_SECRET_KEY,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$err = curl_error($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err || !$response) {
    echo "<script>alert('Verification failed. Please contact support.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

$data = json_decode($response, true);
$ok = $data && isset($data['status']) && $data['status'] === true && isset($data['data']) && $data['data']['status'] === 'success';

if (!$ok) {
    $msg = $data['message'] ?? 'Payment not successful';
    echo "<script>alert('Payment not successful: ".htmlspecialchars($msg, ENT_QUOTES)."');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

// Optional amount check using session
$amount_kobo = (int)$data['data']['amount'];
$amount_ngn = (int)round($amount_kobo / 100);
if (isset($_SESSION['paystack_amount']) && (int)$_SESSION['paystack_amount'] !== $amount_ngn) {
    // amounts mismatch -> do not proceed
    echo "<script>alert('Amount verification mismatch.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

// Build order from current cart to avoid tampering
if (!isset($_SESSION['customer_email']) || $_SESSION['customer_email'] === 'unset') {
    echo "<script>alert('Session expired. Please login.');</script>";
    echo "<script>window.location.href='account.php';</script>";
    exit;
}

$c_id_email = $_SESSION['customer_email'];

$cart_sql = "SELECT * FROM cart WHERE c_id = '".mysqli_real_escape_string($con, $c_id_email)."'";
$cart_res = mysqli_query($con, $cart_sql);
if (!$cart_res || mysqli_num_rows($cart_res) === 0) {
    echo "<script>alert('No items in cart.');</script>";
    echo "<script>window.location.href='shopping-cart.php';</script>";
    exit;
}

$total_q = 0;
$final_price = 0;
$rows = [];
while ($row_items = mysqli_fetch_assoc($cart_res)) {
    $p_id = (int)$row_items['products_id'];
    $qty = (int)$row_items['qty'];
    if ($qty < 1) { $qty = 1; }
    $size = isset($row_items['size']) ? (string)$row_items['size'] : '';
    $run_item = mysqli_query($con, "SELECT products_id, product_price FROM products WHERE products_id = $p_id");
    if ($run_item && ($p = mysqli_fetch_assoc($run_item))) {
        $price = (int)$p['product_price'];
        $total_q += $qty;
        $final_price += $price * $qty;
        $rows[] = ['pid' => $p_id, 'qty' => $qty, 'price' => $price, 'size' => $size];
    }
}

// Prepare notes and ensure schema before transaction (DDL may auto-commit)
$notes = isset($_SESSION['checkout_order_notes']) ? (string)$_SESSION['checkout_order_notes'] : '';
mysqli_query($con, "ALTER TABLE orders ADD COLUMN IF NOT EXISTS order_notes TEXT NULL");
mysqli_query($con, "ALTER TABLE order_items ADD COLUMN IF NOT EXISTS size VARCHAR(32) DEFAULT NULL");

// Create order and items
mysqli_begin_transaction($con);
$order_q = sprintf(
    "INSERT INTO orders (order_qty, order_price, c_id, date, order_notes) VALUES (%d, %d, (SELECT customer_id FROM customer WHERE customer_email='%s' LIMIT 1), NOW(), '%s')",
    $total_q,
    $final_price,
    mysqli_real_escape_string($con, $c_id_email),
    mysqli_real_escape_string($con, $notes)
);
$run_order = mysqli_query($con, $order_q);
if (!$run_order) {
    mysqli_rollback($con);
    echo "<script>alert('Failed to create order.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

$order_id = mysqli_insert_id($con);
if ($order_id <= 0) {
    mysqli_rollback($con);
    echo "<script>alert('Failed to obtain new order ID.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

// Ensure order_items table exists
mysqli_query($con, "CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT(10) NOT NULL AUTO_INCREMENT,
    order_id INT(10) NOT NULL,
    product_id INT(10) NOT NULL,
    qty INT(10) NOT NULL,
    price_at_purchase INT(10) NOT NULL,
    size VARCHAR(32) DEFAULT NULL,
    PRIMARY KEY (order_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
foreach ($rows as $r) {
    $sizeEsc = mysqli_real_escape_string($con, isset($r['size']) ? (string)$r['size'] : '');
    $ok_item = mysqli_query($con, sprintf(
        "INSERT INTO order_items (order_id, product_id, qty, price_at_purchase, size) VALUES (%d, %d, %d, %d, '%s')",
        $order_id, (int)$r['pid'], (int)$r['qty'], (int)$r['price'], $sizeEsc
    ));
    if (!$ok_item) {
        mysqli_rollback($con);
        echo "<script>alert('Failed to add order items.');</script>";
        echo "<script>window.location.href='check-out.php';</script>";
        exit;
    }
}

// Ensure payments table exists and store successful payment
mysqli_query($con, "CREATE TABLE IF NOT EXISTS payments (
    payment_id INT(10) NOT NULL AUTO_INCREMENT,
    order_id INT(10) NOT NULL,
    status VARCHAR(32) NOT NULL,
    method VARCHAR(64) NOT NULL,
    reference VARCHAR(128) DEFAULT NULL,
    amount INT(10) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$ok_pay = mysqli_query($con, sprintf(
    "INSERT INTO payments (order_id, status, method, reference, amount) VALUES (%d, 'paid', 'paystack', '%s', %d)",
    $order_id,
    mysqli_real_escape_string($con, $reference),
    $final_price
));
if (!$ok_pay) {
    mysqli_rollback($con);
    echo "<script>alert('Failed to record payment.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

mysqli_commit($con);

// Clear cart
mysqli_query($con, "DELETE FROM cart WHERE c_id = '".mysqli_real_escape_string($con, $c_id_email)."'");

// Cleanup session refs
unset($_SESSION['paystack_ref'], $_SESSION['paystack_amount'], $_SESSION['checkout_order_notes']);

echo "<script>alert('Payment successful. Order placed!');</script>";
echo "<script>window.location.href='account.php?orders';</script>";
exit;
