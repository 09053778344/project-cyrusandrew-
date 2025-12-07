<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/paystack_config.php';

// Require login to proceed to payment (email is used by Paystack)
if (!isset($_SESSION['customer_email']) || $_SESSION['customer_email'] === 'unset') {
    echo "<script>alert('Please login to proceed to payment.');</script>";
    echo "<script>window.location.href='account.php';</script>";
    exit;
}

$c_id_email = $_SESSION['customer_email'];
$notes = isset($_GET['notes']) ? (string)$_GET['notes'] : '';
$_SESSION['checkout_order_notes'] = $notes;

// Compute cart totals
$total_qty = 0;
$total_amount = 0; // NGN as integer
$items = [];

$cart_sql = "SELECT * FROM cart WHERE c_id = '".mysqli_real_escape_string($con, $c_id_email)."'";
$cart_res = mysqli_query($con, $cart_sql);
if (!$cart_res || mysqli_num_rows($cart_res) === 0) {
    echo "<script>alert('Your cart is empty.');</script>";
    echo "<script>window.location.href='shopping-cart.php';</script>";
    exit;
}

while ($c = mysqli_fetch_assoc($cart_res)) {
    $p_id = (int)$c['products_id'];
    $qty = (int)$c['qty'];
    if ($qty < 1) { $qty = 1; }
    $prod_res = mysqli_query($con, "SELECT products_id, product_title, product_price FROM products WHERE products_id = $p_id");
    if ($prod_res && ($p = mysqli_fetch_assoc($prod_res))) {
        $line = (int)$p['product_price'] * $qty;
        $total_qty += $qty;
        $total_amount += $line;
        $items[] = [
            'id' => $p['products_id'],
            'name' => $p['product_title'],
            'qty' => $qty,
            'price' => (int)$p['product_price'],
            'line_total' => $line,
        ];
    }
}

// Lookup customer record for email confirmation
$customer = mysqli_fetch_assoc(mysqli_query($con, "SELECT customer_id, customer_email FROM customer WHERE customer_email='".mysqli_real_escape_string($con, $c_id_email)."' LIMIT 1"));
$pay_email = $customer && !empty($customer['customer_email']) ? $customer['customer_email'] : $c_id_email;

// Prepare Paystack initialize
$reference = 'psk_'.uniqid();
$callback_url = PAYSTACK_CALLBACK_URL;
$amount_kobo = $total_amount * 100; // Paystack expects amount in Kobo

$payload = [
    'email' => $pay_email,
    'amount' => $amount_kobo,
    'reference' => $reference,
    'currency' => PAYSTACK_CURRENCY,
    'callback_url' => $callback_url,
    'metadata' => [
        'customer_email' => $pay_email,
        'cart_qty' => $total_qty,
        'cart_amount_ngn' => $total_amount,
    ],
];

$ch = curl_init('https://api.paystack.co/transaction/initialize');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer '.PAYSTACK_SECRET_KEY,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

$response = curl_exec($ch);
$err = curl_error($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err || !$response) {
    echo "<script>alert('Payment initialization failed. Please try again.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

$data = json_decode($response, true);
if (!$data || !isset($data['status']) || $data['status'] !== true) {
    $msg = isset($data['message']) ? $data['message'] : 'Unknown error';
    echo "<script>alert('Paystack error: ".htmlspecialchars($msg, ENT_QUOTES)."');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

// Save reference and expected amount in session for verification
$_SESSION['paystack_ref'] = $reference;
$_SESSION['paystack_amount'] = $total_amount; // NGN

$auth_url = $data['data']['authorization_url'] ?? '';
if (!$auth_url) {
    echo "<script>alert('Could not get authorization URL.');</script>";
    echo "<script>window.location.href='check-out.php';</script>";
    exit;
}

header('Location: '.$auth_url);
exit;
