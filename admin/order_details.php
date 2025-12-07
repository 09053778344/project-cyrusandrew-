<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';

if (!isset($_GET['order_id'])) {
	header('Location: orders.php');
	exit;
}

$order_id = (int)$_GET['order_id'];

// Ensure order_status column exists and handle status updates
mysqli_query($con, "ALTER TABLE orders ADD COLUMN IF NOT EXISTS order_status VARCHAR(32) NOT NULL DEFAULT 'pending'");
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
	$new_status = isset($_POST['order_status']) ? strtolower(trim($_POST['order_status'])) : '';
	$allowed_statuses = ['pending', 'shipped', 'delivered'];
	if (in_array($new_status, $allowed_statuses, true)) {
		$statusEsc = mysqli_real_escape_string($con, $new_status);
		// Update status without changing the date by explicitly setting date=date
		mysqli_query($con, "UPDATE orders SET order_status='" . $statusEsc . "', `date`=`date` WHERE order_id=" . $order_id . " LIMIT 1");
	}
	header("Location: order_details.php?order_id=" . $order_id);
	exit;
}

$sql = "SELECT o.*, c.customer_name, c.customer_email, c.customer_contact, c.customer_address
        FROM orders o
        LEFT JOIN customer c ON o.c_id = c.customer_id
        WHERE o.order_id = $order_id
        LIMIT 1";
$res = mysqli_query($con, $sql);
$order = $res ? mysqli_fetch_assoc($res) : null;

if (!$order) {
	header('Location: orders.php');
	exit;
}

// Normalize order status text
$order_status_value = isset($order['order_status']) && $order['order_status'] !== '' ? strtolower($order['order_status']) : 'pending';
if (!in_array($order_status_value, ['pending', 'shipped', 'delivered'], true)) {
	$order_status_value = 'pending';
}
$order_status_label = ucfirst($order_status_value);

// Fetch latest payment info for this order (if any)
$payment_status_text = 'Pending';
$payment_display_text = 'N/A';
$payRes = mysqli_query($con, "SELECT status, method, reference FROM payments WHERE order_id = $order_id ORDER BY payment_id DESC LIMIT 1");
if ($payRes && mysqli_num_rows($payRes) > 0) {
    $p = mysqli_fetch_assoc($payRes);
    $payment_status_text = isset($p['status']) && $p['status'] !== '' ? ucfirst($p['status']) : 'Pending';
    $parts = [];
    if (!empty($p['method'])) { $parts[] = $p['method']; }
    if (!empty($p['reference'])) { $parts[] = '(ref '. $p['reference'] .')'; }
    $payment_display_text = count($parts) ? implode(' ', $parts) : 'N/A';
}
?>

<?php
$pageTitle = 'Order #'.(int)$order['order_id'].' Details';
$activePage = 'orders';
include __DIR__.'/includes/admin_header.php';
?>

<div class="container px-6 mx-auto grid">
  <div class="flex items-center justify-between my-6">
    <h2 class="text-2xl font-semibold text-gray-700 dark:text-gray-200">
      Order #<?php echo htmlspecialchars($order['order_id']); ?> Details
    </h2>
    <a
      href="orders.php"
      class="inline-flex items-center px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600"
    >
      Back to Orders
    </a>
  </div>

  <div class="grid gap-6 mb-8 md:grid-cols-2">
    <!-- Order Info -->
    <div class="w-full overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
      <div class="px-4 py-3 border-b dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
          Order Info
        </h3>
      </div>
      <div class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 space-y-1">
        <p><span class="font-semibold">Order ID:</span> <?php echo (int)$order['order_id']; ?></p>
        <p><span class="font-semibold">Date:</span> <?php echo htmlspecialchars($order['date']); ?></p>
        <p><span class="font-semibold">Total Price:</span> <?php echo htmlspecialchars($order['order_price']); ?></p>
        <p><span class="font-semibold">Total Quantity:</span> <?php echo htmlspecialchars($order['order_qty']); ?></p>
        <p><span class="font-semibold">Payment Status:</span> <?php echo htmlspecialchars($payment_status_text); ?></p>
        <p><span class="font-semibold">Payment:</span> <?php echo htmlspecialchars($payment_display_text); ?></p>
        <p><span class="font-semibold">Order Status:</span> <?php echo htmlspecialchars($order_status_label); ?></p>

        <form method="post" class="mt-4 flex flex-col space-y-3 sm:flex-row sm:items-center sm:space-x-4 sm:space-y-0">
          <label class="block text-sm">
            <span class="text-gray-700 dark:text-gray-400 font-semibold">Order Status</span>
            <select
              name="order_status"
              id="order_status"
              class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
            >
              <option value="pending"   <?php echo $order_status_value === 'pending'   ? 'selected' : ''; ?>>Pending</option>
              <option value="shipped"   <?php echo $order_status_value === 'shipped'   ? 'selected' : ''; ?>>Shipped</option>
              <option value="delivered" <?php echo $order_status_value === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
            </select>
          </label>
          <div class="sm:mt-5 sm:ml-2">
            <button
              type="submit"
              name="update_status"
              class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
            >
              Update
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Customer & Shipping -->
    <div class="w-full overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
      <div class="px-4 py-3 border-b dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
          Customer &amp; Shipping
        </h3>
      </div>
      <div class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 space-y-1">
        <p><span class="font-semibold">Name (User Name):</span> <?php echo htmlspecialchars($order['customer_name'] ?? ''); ?></p>
        <p><span class="font-semibold">Email:</span> <?php echo htmlspecialchars($order['customer_email'] ?? ''); ?></p>
        <p><span class="font-semibold">Phone:</span> <?php echo htmlspecialchars($order['customer_contact'] ?? ''); ?></p>
        <p>
          <span class="font-semibold">Shipping Address:</span><br>
          <?php echo nl2br(htmlspecialchars($order['customer_address'] ?? '')); ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Items Table -->
  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
    <div class="px-4 py-3 border-b dark:border-gray-700 flex items-center justify-between">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
        Items
      </h3>
    </div>
    <div class="w-full overflow-x-auto">
      <?php
      $items_sql = "SELECT oi.*, p.product_title, p.product_img1
                    FROM order_items oi
                    LEFT JOIN products p ON oi.product_id = p.products_id
                    WHERE oi.order_id = $order_id";
      $items_res = mysqli_query($con, $items_sql);
      if ($items_res && mysqli_num_rows($items_res) > 0): ?>
        <table class="w-full whitespace-no-wrap">
          <thead>
            <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
              <th class="px-4 py-3">#</th>
              <th class="px-4 py-3">Image</th>
              <th class="px-4 py-3">Product</th>
              <th class="px-4 py-3">Size</th>
              <th class="px-4 py-3">Qty</th>
              <th class="px-4 py-3">Unit Price</th>
              <th class="px-4 py-3">Subtotal</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
            <?php $i=1; $items_total=0; while($it = mysqli_fetch_assoc($items_res)):
              $qty = (int)$it['qty'];
              $price = (int)$it['price_at_purchase'];
              $subtotal = $qty * $price;
              $items_total += $subtotal; ?>
              <tr class="text-gray-700 dark:text-gray-400">
                <td class="px-4 py-3 text-sm"><?php echo $i++; ?></td>
                <td class="px-4 py-3">
                  <?php
                    $img = isset($it['product_img1']) ? trim($it['product_img1']) : '';
                    $baseDirFs = dirname(__DIR__) . '/img/products/'; // filesystem path
                    $webBase = '../img/products/'; // web path from admin

                    $resolvedWeb = '';
                    if ($img !== '') {
                        $fsPath = $baseDirFs . $img;
                        if (file_exists($fsPath)) {
                            $resolvedWeb = $webBase . htmlspecialchars($img);
                        }
                    }

                    if ($resolvedWeb === '') {
                        // Try common extensions based on base name (without extension)
                        $candidateBase = $img !== '' ? preg_replace('/\.[^.]+$/', '', $img) : trim((string)($it['product_title'] ?? ''));
                        $candidates = [
                            $candidateBase . '.jpeg',
                            $candidateBase . '.jpg',
                            $candidateBase . '.png',
                            $candidateBase . '.webp'
                        ];
                        foreach ($candidates as $cand) {
                            if ($cand === '' ) continue;
                            if (file_exists($baseDirFs . $cand)) {
                                $resolvedWeb = $webBase . htmlspecialchars($cand);
                                break;
                            }
                        }
                    }

                    if ($resolvedWeb !== '') {
                        echo '<img src="' . $resolvedWeb . '" alt="' . htmlspecialchars($it['product_title'] ?? '') . '" class="h-12 w-12 object-cover rounded">';
                    } else {
                        echo '<span class="text-xs text-gray-500">No image</span>';
                    }
                  ?>
                </td>
                <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($it['product_title'] ?? 'Product #'.$it['product_id']); ?></td>
                <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars(isset($it['size']) ? $it['size'] : ''); ?></td>
                <td class="px-4 py-3 text-sm"><?php echo $qty; ?></td>
                <td class="px-4 py-3 text-sm"><?php echo $price; ?></td>
                <td class="px-4 py-3 text-sm"><?php echo $subtotal; ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
          <tfoot>
            <tr class="bg-gray-50 dark:bg-gray-900 text-gray-700 dark:text-gray-200 text-sm font-semibold">
              <th colspan="6" class="px-4 py-3 text-right">Items Total</th>
              <th class="px-4 py-3"><?php echo $items_total; ?></th>
            </tr>
          </tfoot>
        </table>
      <?php else: ?>
        <p class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">No items found for this order.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Notes -->
  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
    <div class="px-4 py-3 border-b dark:border-gray-700">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">
        Notes
      </h3>
    </div>
    <div class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
      <?php
        $notes = isset($order['order_notes']) ? trim((string)$order['order_notes']) : '';
        if ($notes !== '') {
            echo '<div class="whitespace-pre-wrap">'. nl2br(htmlspecialchars($notes)) .'</div>';
        } else {
            echo '<p>No notes available.</p>';
        }
      ?>
    </div>
  </div>
</div>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
