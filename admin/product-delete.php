<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $res = mysqli_query($con, "SELECT product_img1 FROM products WHERE products_id=$id");
    if ($res && mysqli_num_rows($res)===1) {
        $imgs = mysqli_fetch_assoc($res);
        mysqli_query($con, "DELETE FROM products WHERE products_id=$id");
        // Optional: remove files if exist
        foreach (['product_img1'] as $k) {
            $fn = $imgs[$k];
            $path = __DIR__.'/../img/products/'.$fn;
            if ($fn && is_file($path)) { @unlink($path); }
        }
    }
}
header('Location: products.php');
exit;
