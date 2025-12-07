<?php
// Paystack configuration - replace with your actual keys
// IMPORTANT: Do not commit real secret keys to a public repo.

if (!defined('PAYSTACK_PUBLIC_KEY')) {
    define('PAYSTACK_PUBLIC_KEY', ''); // pk_test_xxx or pk_live_xxx
}
if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_SECRET_KEY', ''); // sk_test_xxx or sk_live_xxx
}
if (!defined('PAYSTACK_CURRENCY')) {
    define('PAYSTACK_CURRENCY', 'NGN');
}
// Adjust to your local dev URL or production domain
if (!defined('PAYSTACK_CALLBACK_URL')) {
    // Example for XAMPP localhost path
    define('PAYSTACK_CALLBACK_URL', 'http://localhost/Ecommerce-Clothing-Website/paystack-callback.php');
}
