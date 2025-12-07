<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/db.php';

if (!isset($_SESSION['customer_email']) || $_SESSION['customer_email'] === 'unset') {
    echo "<script>alert('Please login to place your order.');</script>";
    echo "<script>window.location.href='account.php';</script>";
    exit;
}

$c_id_email = $_SESSION['customer_email'];

$cart_sql = "SELECT * FROM cart WHERE c_id = '".mysqli_real_escape_string($con, $c_id_email)."'";
$cart_res = mysqli_query($con, $cart_sql);
if (!$cart_res || mysqli_num_rows($cart_res) === 0) {
    echo "<script>alert('Your cart is empty.');</script>";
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

if (empty($rows)) {
    echo "<script>alert('No valid products in cart.');</script>";
    echo "<script>window.location.href='shopping-cart.php';</script>";
    exit;
}

mysqli_begin_transaction($con);
$order_q = sprintf(
    "INSERT INTO orders (order_qty, order_price, c_id, date) VALUES (%d, %d, (SELECT customer_id FROM customer WHERE customer_email='%s' LIMIT 1), NOW())",
    $total_q,
    $final_price,
    mysqli_real_escape_string($con, $c_id_email)
);
$run_order = mysqli_query($con, $order_q);
if (!$run_order) {
    mysqli_rollback($con);
    echo "<script>alert('Failed to create order.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

// Ensure order_items table exists (safety)
mysqli_query($con, "CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT(10) NOT NULL AUTO_INCREMENT,
    order_id INT(10) NOT NULL,
    product_id INT(10) NOT NULL,
    qty INT(10) NOT NULL,
    price_at_purchase INT(10) NOT NULL,
    size VARCHAR(32) DEFAULT NULL,
    PRIMARY KEY (order_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
mysqli_query($con, "ALTER TABLE order_items ADD COLUMN IF NOT EXISTS size VARCHAR(32) DEFAULT NULL");

$order_id = mysqli_insert_id($con);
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

mysqli_commit($con);

mysqli_query($con, "DELETE FROM cart WHERE c_id = '".mysqli_real_escape_string($con, $c_id_email)."'");

echo "<script>alert('Order placed successfully!');</script>";
echo "<script>window.location.href='account.php?orders';</script>";
exit;
