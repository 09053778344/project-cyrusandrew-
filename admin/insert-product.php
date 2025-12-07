<?php
require_once __DIR__.'/_auth.php';
include('../db.php');

$errors = [];
$success = '';
$old = [
    'product_title' => '',
    'p_cat_id' => '',
    'cat_id' => '',
    'product_price' => '',
    'product_keywords' => '',
    'product_desc' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    // Preserve form values
    $old['product_title'] = isset($_POST['product_title']) ? trim($_POST['product_title']) : '';
    $old['p_cat_id'] = isset($_POST['p_cat_id']) ? (int)$_POST['p_cat_id'] : '';
    $old['cat_id'] = isset($_POST['cat_id']) ? (int)$_POST['cat_id'] : '';
    $old['product_price'] = isset($_POST['product_price']) ? trim($_POST['product_price']) : '';
    $old['product_keywords'] = isset($_POST['product_keywords']) ? trim($_POST['product_keywords']) : '';
    $old['product_desc'] = isset($_POST['product_desc']) ? trim($_POST['product_desc']) : '';

    // Basic validations
    if (empty($old['product_title'])) {
        $errors[] = 'Product title is required.';
    }
    if (empty($old['p_cat_id']) || (int)$old['p_cat_id'] <= 0) {
        $errors[] = 'Please select a valid Product Category.';
    }
    if (empty($old['cat_id']) || (int)$old['cat_id'] <= 0) {
        $errors[] = 'Please select a valid Category.';
    }
    // Normalize price (support comma as decimal separator)
    $price_raw = str_replace(',', '.', $old['product_price']);
    if (!is_numeric($price_raw)) {
        $errors[] = 'Please enter a valid numeric price.';
    } else {
        $normalized_price = number_format((float)$price_raw, 2, '.', '');
    }

    // Image validation
    $allowed_exts = ['jpg','jpeg','png','webp'];
    $max_bytes = 5 * 1024 * 1024; // 5MB

    $product_img1 = isset($_FILES['product_img1']['name']) ? $_FILES['product_img1']['name'] : '';

    $tmp1 = isset($_FILES['product_img1']['tmp_name']) ? $_FILES['product_img1']['tmp_name'] : '';

    $err1 = isset($_FILES['product_img1']['error']) ? $_FILES['product_img1']['error'] : UPLOAD_ERR_NO_FILE;

    if ($err1 !== UPLOAD_ERR_OK) { $errors[] = 'Image #1 upload failed.'; }

    $final_img1 = '';
    

    if (empty($errors)) {
        // Validate sizes
        if (isset($_FILES['product_img1']['size']) && $_FILES['product_img1']['size'] > $max_bytes) {
            $errors[] = 'Image #1 exceeds 5MB.';
        }

        // Validate extensions
        $ext1 = strtolower(pathinfo($product_img1, PATHINFO_EXTENSION));
        if (!in_array($ext1, $allowed_exts, true)) {
            $errors[] = 'Image #1 must be JPG, JPEG, PNG, or WEBP.';
        }
    }

    if (empty($errors)) {
        // Generate unique filenames
        $base1 = preg_replace('/[^A-Za-z0-9_-]/', '-', pathinfo($product_img1, PATHINFO_FILENAME));
        $final_img1 = $base1 . '-' . uniqid('', true) . '.' . $ext1;

        // Move files
        $dest1 = __DIR__ . '/../img/products/' . $final_img1;
        $moved1 = @move_uploaded_file($tmp1, $dest1);
        if (!$moved1) { $errors[] = 'Failed to store Image #1.'; }
    }

    if (empty($errors)) {
        // Insert product using prepared statement (product_img2 removed)
        $stmt = mysqli_prepare($con, "INSERT INTO products (p_cat_id,cat_id,date,product_title,product_img1,product_price,product_keywords,product_desc)
        VALUES (?,?,NOW(),?,?,?,?,?)");
        if (!$stmt) {
            $errors[] = 'Insert failed (prepare): ' . mysqli_error($con);
        } else {
            // Bind requires variables by reference; do not pass array offsets or literals
            $bind_p_cat_id = (int)$old['p_cat_id'];
            $bind_cat_id = (int)$old['cat_id'];
            $bind_title = $old['product_title'];
            $bind_img1 = $final_img1;
            $bind_price = $normalized_price;
            $bind_keywords = $old['product_keywords'];
            $bind_desc = $old['product_desc'];

            mysqli_stmt_bind_param($stmt, "iisssss", $bind_p_cat_id, $bind_cat_id, $bind_title, $bind_img1, $bind_price, $bind_keywords, $bind_desc);
            $ok = mysqli_stmt_execute($stmt);
            if (!$ok) {
                $errors[] = 'Insert failed (execute): ' . mysqli_stmt_error($stmt);
                // Cleanup moved files on DB failure
                if (!empty($final_img1)) { $p1 = __DIR__ . '/../img/products/' . $final_img1; if (is_file($p1)) { @unlink($p1); } }
            }
            mysqli_stmt_close($stmt);
        }
    }

    if (empty($errors)) {
        // PRG: redirect to avoid duplicate form resubmission creating duplicate image files
        header('Location: products.php?insert=1');
        exit;
    }
}
?>

<?php
$pageTitle = 'Insert Product';
$activePage = 'insert-product';
include __DIR__.'/includes/admin_header.php';
?>

<div class="container px-6 mx-auto grid">
  <div class="flex items-center justify-between my-6">
    <h2 class="text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Insert Product
    </h2>
    <a
      href="products.php"
      class="inline-flex items-center px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600"
    >
      Back to Products
    </a>
  </div>

  <?php if (!empty($success)): ?>
    <div class="px-4 py-3 mb-4 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100">
      <?php echo htmlspecialchars($success, ENT_QUOTES); ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="px-4 py-3 mb-4 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100">
      <ul class="list-disc pl-5 space-y-1">
        <?php foreach ($errors as $e): ?>
          <li><?php echo htmlspecialchars($e, ENT_QUOTES); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
    <div class="px-4 py-3 border-b dark:border-gray-700">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
        Product Details
      </h3>
    </div>
    <div class="p-4">
      <form method="post" enctype="multipart/form-data" class="space-y-4">
        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Title/Name</span>
          <input
            type="text"
            name="product_title"
            value="<?php echo htmlspecialchars($old['product_title'], ENT_QUOTES); ?>"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          />
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Category</span>
          <select
            name="p_cat_id"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          >
            <option value="" disabled <?php echo $old['p_cat_id'] === '' ? 'selected' : ''; ?>>Select a Product Category</option>
            <?php
            $get_p_category = "select * from product_categories";
            $run_p_category = mysqli_query($con, $get_p_category);
            while ($p_cat_row = mysqli_fetch_array($run_p_category)) {
                $p_cat_id = $p_cat_row['p_cat_id'];
                $p_cat_title = $p_cat_row['p_cat_title'];
                $sel = ($old['p_cat_id'] !== '' && (int)$old['p_cat_id'] === (int)$p_cat_id) ? 'selected' : '';
                echo "<option value='$p_cat_id' $sel>$p_cat_title</option>";
            }
            ?>
          </select>
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Category</span>
          <select
            name="cat_id"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          >
            <option value="" disabled <?php echo $old['cat_id'] === '' ? 'selected' : ''; ?>>Select a Category</option>
            <?php
            $get_category = "select * from category";
            $run_category = mysqli_query($con, $get_category);
            while ($cat_row = mysqli_fetch_array($run_category)) {
                $cat_id = $cat_row['cat_id'];
                $cat_title = $cat_row['cat_title'];
                $sel2 = ($old['cat_id'] !== '' && (int)$old['cat_id'] === (int)$cat_id) ? 'selected' : '';
                echo "<option value='$cat_id' $sel2>$cat_title</option>";
            }
            ?>
          </select>
        </label>

        <div class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Image #1</span>
          <input
            type="file"
            name="product_img1"
            required
            class="block w-full mt-2 text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100"
          />
        </div>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Price</span>
          <input
            type="text"
            name="product_price"
            value="<?php echo htmlspecialchars($old['product_price'], ENT_QUOTES); ?>"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          />
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Keywords</span>
          <input
            type="text"
            name="product_keywords"
            value="<?php echo htmlspecialchars($old['product_keywords'], ENT_QUOTES); ?>"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          />
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Description</span>
          <textarea
            name="product_desc"
            rows="6"
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          ><?php echo htmlspecialchars($old['product_desc'], ENT_QUOTES); ?></textarea>
        </label>

        <div class="flex justify-end">
          <button
            type="submit"
            name="submit"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
          >
            Insert Product
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="tinymce/tinymce.min.js"></script>
<script>
    tinymce.init({
        selector: 'textarea'
    });
    (function(){
        var chk = document.getElementById('show-pass-temp');
        if(chk){}
    })();
</script>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
