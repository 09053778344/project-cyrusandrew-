<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
$rows = mysqli_query($con, "SELECT * FROM customer ORDER BY customer_id DESC");
?>
<?php
$pageTitle = 'Customers';
$activePage = 'customers';
include __DIR__.'/includes/admin_header.php';
?>
<div class="container px-6 mx-auto grid">
  <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
    Customers
  </h2>

  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
    <div class="px-4 py-3 border-b dark:border-gray-700">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">All Customers</h3>
    </div>
    <div class="w-full overflow-x-auto">
      <table class="w-full whitespace-no-wrap">
        <thead>
          <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Name</th>
            <th class="px-4 py-3">Email</th>
            <th class="px-4 py-3">Address</th>
            <th class="px-4 py-3">Contact</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
          <?php while($r = mysqli_fetch_assoc($rows)): ?>
          <tr class="text-gray-700 dark:text-gray-400">
            <td class="px-4 py-3 text-sm"><?php echo $r['customer_id']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_name']); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_email']); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_address']); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_contact']); ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__.'/includes/admin_footer.php'; ?>
