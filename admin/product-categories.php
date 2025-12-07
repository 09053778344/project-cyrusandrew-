<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
$msg=''; $err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title = trim($_POST['p_cat_title'] ?? '');
    $desc = trim($_POST['p_cat_desc'] ?? '');
    if ($title==='') { $err='Title required'; }
    else {
        $t = mysqli_real_escape_string($con, $title);
        $d = mysqli_real_escape_string($con, $desc);
        if (mysqli_query($con, "INSERT INTO product_categories (p_cat_title, p_cat_desc) VALUES ('$t', '$d')")) $msg='Product category added'; else $err='Insert failed';
    }
}
if (isset($_GET['del'])) {
    $id = (int)$_GET['del'];
    mysqli_query($con, "DELETE FROM product_categories WHERE p_cat_id=$id");
    header('Location: product-categories.php');
    exit;
}
$rows = mysqli_query($con, "SELECT * FROM product_categories ORDER BY p_cat_id DESC");
?>
<?php
$pageTitle = 'Product Categories';
$activePage = 'product-categories';
include __DIR__.'/includes/admin_header.php';
?>
<div class="container px-6 mx-auto grid">
  <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
    Product Categories
  </h2>

  <div class="mb-6">
    <?php if($msg):?>
      <div class="px-4 py-3 mb-4 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100"><?php echo $msg; ?></div>
    <?php endif; ?>
    <?php if($err):?>
      <div class="px-4 py-3 mb-4 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100"><?php echo $err; ?></div>
    <?php endif; ?>

    <form method="post" class="grid gap-4 md:grid-cols-3">
      <div>
        <label class="block text-sm mb-1">
          <span class="text-gray-700 dark:text-gray-400">Title</span>
        </label>
        <input
          class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          name="p_cat_title"
          placeholder="Title"
          required
        />
      </div>
      <div>
        <label class="block text-sm mb-1">
          <span class="text-gray-700 dark:text-gray-400">Description</span>
        </label>
        <input
          class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          name="p_cat_desc"
          placeholder="Description"
        />
      </div>
      <div class="flex items-end mt-4 md:mt-0">
        <button
          class="w-full px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
        >
          Add
        </button>
      </div>
    </form>
  </div>

  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
    <div class="px-4 py-3 border-b dark:border-gray-700">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">All Product Categories</h3>
    </div>
    <div class="w-full overflow-x-auto">
      <table class="w-full whitespace-no-wrap">
        <thead>
          <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Title</th>
            <th class="px-4 py-3">Description</th>
            <th class="px-4 py-3">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
          <?php while($r = mysqli_fetch_assoc($rows)): ?>
          <tr class="text-gray-700 dark:text-gray-400">
            <td class="px-4 py-3 text-sm"><?php echo $r['p_cat_id']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['p_cat_title']); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['p_cat_desc']); ?></td>
            <td class="px-4 py-3 text-sm">
              <a
                class="px-2 py-1 text-xs font-semibold leading-tight text-red-700 bg-red-100 rounded-full dark:bg-red-600 dark:text-white hover:bg-red-200 dark:hover:bg-red-500"
                onclick="return confirm('Delete?')"
                href="product-categories.php?del=<?php echo $r['p_cat_id']; ?>"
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
