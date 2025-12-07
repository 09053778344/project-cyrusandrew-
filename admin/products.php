<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
$products = mysqli_query($con, "SELECT * FROM products ORDER BY products_id DESC");
?>
<?php
$pageTitle = 'Products';
$activePage = 'products';
include __DIR__.'/includes/admin_header.php';
?>
<div class="container px-6 mx-auto grid">
  <div class="flex items-center justify-between my-6">
    <h2 class="text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Products
    </h2>
    <a
      href="insert-product.php"
      class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
    >
      Insert Product
    </a>
  </div>

  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
    <div class="px-4 py-3 border-b dark:border-gray-700">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">All Products</h3>
    </div>
    <div class="w-full overflow-x-auto">
      <table class="w-full whitespace-no-wrap">
        <thead>
          <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Title</th>
            <th class="px-4 py-3">Price</th>
            <th class="px-4 py-3">P-Cat</th>
            <th class="px-4 py-3">Cat</th>
            <th class="px-4 py-3">Image</th>
            <th class="px-4 py-3">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
          <?php while($row = mysqli_fetch_assoc($products)): ?>
          <tr class="text-gray-700 dark:text-gray-400">
            <td class="px-4 py-3 text-sm"><?php echo $row['products_id']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['product_title']); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo $row['product_price']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo $row['p_cat_id']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo $row['cat_id']; ?></td>
            <td class="px-4 py-3 text-sm">
              <img src="../img/products/<?php echo htmlspecialchars($row['product_img1']); ?>" alt="<?php echo htmlspecialchars($row['product_title']); ?>" class="h-10 w-auto object-cover rounded" />
            </td>
            <td class="px-4 py-3 text-sm space-x-2">
              <a
                class="px-2 py-1 text-xs font-semibold leading-tight text-purple-700 bg-purple-100 rounded-full dark:bg-purple-600 dark:text-white hover:bg-purple-200 dark:hover:bg-purple-500"
                href="product-edit.php?id=<?php echo $row['products_id']; ?>"
              >
                Edit
              </a>
              <a
                class="px-2 py-1 text-xs font-semibold leading-tight text-red-700 bg-red-100 rounded-full dark:bg-red-600 dark:text-white hover:bg-red-200 dark:hover:bg-red-500"
                href="product-delete.php?id=<?php echo $row['products_id']; ?>"
                onclick="return confirm('Delete this product?')"
              >
                Delete
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__.'/includes/admin_footer.php'; ?>
