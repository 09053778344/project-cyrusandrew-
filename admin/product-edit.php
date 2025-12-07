<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$res = mysqli_query($con, "SELECT * FROM products WHERE products_id=$id");
if (!$res || mysqli_num_rows($res)===0) { header('Location: products.php'); exit; }
$p = mysqli_fetch_assoc($res);
$cats = mysqli_query($con, "SELECT * FROM category");
$pcats = mysqli_query($con, "SELECT * FROM product_categories");
$msg = '';$err='';
if (isset($_GET['updated'])) { $msg = 'Product updated'; }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title = mysqli_real_escape_string($con, $_POST['product_title']);
    $price = (int)$_POST['product_price'];
    $kw = mysqli_real_escape_string($con, $_POST['product_keywords']);
    $desc = mysqli_real_escape_string($con, $_POST['product_desc']);
    $cat_id = (int)$_POST['cat_id'];
    $p_cat_id = (int)$_POST['p_cat_id'];
    $img1 = $p['product_img1'];
    $allowed_exts = ['jpg','jpeg','png','webp'];
    // Handle image 1
    if (!empty($_FILES['product_img1']['name'])) {
        $orig1 = $_FILES['product_img1']['name'];
        $tmp1 = $_FILES['product_img1']['tmp_name'];
        $ext1 = strtolower(pathinfo($orig1, PATHINFO_EXTENSION));
        if (in_array($ext1, $allowed_exts, true)) {
            $base1 = preg_replace('/[^A-Za-z0-9_-]/', '-', pathinfo($orig1, PATHINFO_FILENAME));
            $new1 = $base1.'-'.uniqid('', true).'.'.$ext1;
            $dest1 = __DIR__.'/../img/products/'.$new1;
            if (@move_uploaded_file($tmp1, $dest1)) {
                // remove old file if different
                if ($img1 && $img1 !== $new1) {
                    $old1 = __DIR__.'/../img/products/'.$img1;
                    if (is_file($old1)) { @unlink($old1); }
                }
                $img1 = $new1;
            } else {
                $err = 'Failed to store Image #1.';
            }
        } else {
            $err = 'Image #1 must be JPG, JPEG, PNG, or WEBP.';
        }
    }
    $q = "UPDATE products SET p_cat_id=$p_cat_id, cat_id=$cat_id, product_title='$title', product_img1='$img1', product_price=$price, product_keywords='$kw', product_desc='$desc' WHERE products_id=$id";
    if (!$err && mysqli_query($con, $q)) {
        header('Location: product-edit.php?id='.$id.'&updated=1');
        exit;
    } else if ($err) {
        // keep $err set
    } else {
        $err='Update failed';
    }
}
?>
<?php
$pageTitle = 'Edit Product';
$activePage = 'products';
include __DIR__.'/includes/admin_header.php';
?>

<div class="container px-6 mx-auto grid">
  <div class="flex items-center justify-between my-6">
    <h2 class="text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Edit Product #<?php echo $p['products_id']; ?>
    </h2>
    <a
      href="products.php"
      class="inline-flex items-center px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600"
    >
      Back to Products
    </a>
  </div>

  <?php if($msg): ?>
    <div class="px-4 py-3 mb-4 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100">
      <?php echo htmlspecialchars($msg); ?>
    </div>
  <?php endif; ?>

  <?php if($err): ?>
    <div class="px-4 py-3 mb-4 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100">
      <?php echo htmlspecialchars($err); ?>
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
            value="<?php echo htmlspecialchars($p['product_title']); ?>"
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
            <?php while($pc = mysqli_fetch_assoc($pcats)): ?>
              <option value="<?php echo $pc['p_cat_id']; ?>" <?php if($pc['p_cat_id']==$p['p_cat_id']) echo 'selected';?>>
                <?php echo htmlspecialchars($pc['p_cat_title']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Category</span>
          <select
            name="cat_id"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          >
            <?php while($c = mysqli_fetch_assoc($cats)): ?>
              <option value="<?php echo $c['cat_id']; ?>" <?php if($c['cat_id']==$p['cat_id']) echo 'selected';?>>
                <?php echo htmlspecialchars($c['cat_title']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </label>

        <div class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Image #1</span>
          <div class="mt-2 mb-2">
            <img
              src="../img/products/<?php echo htmlspecialchars($p['product_img1']); ?>"
              alt="Current product image"
              class="h-16 w-auto object-cover rounded"
            />
          </div>
          <input
            type="file"
            name="product_img1"
            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100"
          />
        </div>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Price</span>
          <input
            type="number"
            name="product_price"
            value="<?php echo (int)$p['product_price']; ?>"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          />
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Keywords</span>
          <input
            type="text"
            name="product_keywords"
            value="<?php echo htmlspecialchars($p['product_keywords']); ?>"
            required
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          />
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Product Description</span>
          <textarea
            name="product_desc"
            rows="4"
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          ><?php echo htmlspecialchars($p['product_desc']); ?></textarea>
        </label>

        <div class="flex justify-end">
          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
          >
            Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
