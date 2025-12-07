<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
// Dashboard metrics
$customerCount = 0;
$pendingOrdersCount = 0;
$totalOrdersCount = 0;
$recentOrders = [];

// Total customers
if ($res = mysqli_query($con, "SELECT COUNT(*) AS c FROM customer")) {
    if ($row = mysqli_fetch_assoc($res)) {
        $customerCount = (int)$row['c'];
    }
}

// Ensure order_status exists (same as order_details safeguard)
mysqli_query($con, "ALTER TABLE orders ADD COLUMN IF NOT EXISTS order_status VARCHAR(32) NOT NULL DEFAULT 'pending'");

// Pending orders
if ($res = mysqli_query($con, "SELECT COUNT(*) AS c FROM orders WHERE order_status='pending'")) {
    if ($row = mysqli_fetch_assoc($res)) {
        $pendingOrdersCount = (int)$row['c'];
    }
}

// Total orders
if ($res = mysqli_query($con, "SELECT COUNT(*) AS c FROM orders")) {
    if ($row = mysqli_fetch_assoc($res)) {
        $totalOrdersCount = (int)$row['c'];
    }
}

// Total products
$totalProducts = 0;
if ($res = mysqli_query($con, "SELECT COUNT(*) AS c FROM products")) {
    if ($row = mysqli_fetch_assoc($res)) {
        $totalProducts = (int)$row['c'];
    }
}

// Recent orders filters & pagination
$recentStatusFilter = isset($_GET['recent_status']) ? strtolower(trim($_GET['recent_status'])) : '';
$recentAllowedStatuses = ['pending', 'shipped', 'delivered'];
if (!in_array($recentStatusFilter, $recentAllowedStatuses, true)) {
    $recentStatusFilter = '';
}

$recentPage = isset($_GET['recent_page']) ? (int)$_GET['recent_page'] : 1;
if ($recentPage < 1) {
    $recentPage = 1;
}
$recentPerPage = 8;
$recentOffset = ($recentPage - 1) * $recentPerPage;
$recentTotal = 0;

$recentWhereSql = '';
if ($recentStatusFilter !== '' && isset($con)) {
    $statusEsc = mysqli_real_escape_string($con, $recentStatusFilter);
    $recentWhereSql = "WHERE o.order_status='".$statusEsc."'";
}

if (isset($con)) {
    $recentCountSql = "SELECT COUNT(*) AS c FROM orders o ".$recentWhereSql;
    if ($res = mysqli_query($con, $recentCountSql)) {
        if ($row = mysqli_fetch_assoc($res)) {
            $recentTotal = (int)$row['c'];
        }
    }
}

// Recent orders list
$recentSql = "SELECT o.order_id, o.order_price, o.order_status, o.date, c.customer_name
              FROM orders o
              LEFT JOIN customer c ON o.c_id = c.customer_id
              ".$recentWhereSql.
              " ORDER BY o.order_id DESC
              LIMIT ".(int)$recentPerPage." OFFSET ".(int)$recentOffset;
if ($res = mysqli_query($con, $recentSql)) {
    while ($row = mysqli_fetch_assoc($res)) {
        $recentOrders[] = $row;
    }
}

$pageTitle = 'Admin || Dashboard';
$activePage = 'dashboard';
include __DIR__.'/includes/admin_header.php';
?>
<div class="container px-6 mx-auto grid">
  <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
    Dashboard
  </h2>

  <div class="grid gap-6 mb-8 md:grid-cols-2 xl:grid-cols-4">
    
    <!-- Total clients -->
    <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
      <div class="p-3 mr-4 text-orange-500 bg-orange-100 rounded-full dark:text-orange-100 dark:bg-orange-500">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
          <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" />
        </svg>
      </div>
      <div>
        <p class="mb-1 text-sm font-medium text-gray-600 dark:text-gray-400">
          Total clients
        </p>
        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
          <?php echo (int)$customerCount; ?>
        </p>
      </div>
    </div>

    <!-- Pending  orders -->
    <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
      <div class="p-3 mr-4 text-orange-500 bg-orange-100 rounded-full dark:text-orange-100 dark:bg-orange-500">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M2 5a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 01-2 2H9l-4 4v-4H4a2 2 0 01-2-2V5z" clip-rule="evenodd" />
        </svg>
      </div>
      <div>
        <p class="mb-1 text-sm font-medium text-gray-600 dark:text-gray-400">
          Pending Orders
        </p>
        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
          <?php echo (int)$pendingOrdersCount; ?>
        </p>
      </div>
    </div>

    <!-- Total orders -->
    <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
      <div class="p-3 mr-4 text-green-500 bg-green-100 rounded-full dark:text-green-100 dark:bg-green-500">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
          <path d="M3 3a1 1 0 000 2h1l1 9a2 2 0 002 2h6a2 2 0 002-2l1-9h1a1 1 0 100-2H3z" />
        </svg>
      </div>
      <div>
        <p class="mb-1 text-sm font-medium text-gray-600 dark:text-gray-400">
          Total orders
        </p>
        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
          <?php echo (int)$totalOrdersCount; ?>
        </p>
      </div>
    </div>

    <!-- Total Products -->
    <div class="flex items-center p-4 bg-white rounded-lg shadow-xs dark:bg-gray-800">
      <div class="p-3 mr-4 text-blue-500 bg-blue-100 rounded-full dark:text-blue-100 dark:bg-blue-500">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
          <path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" />
        </svg>
      </div>
      <div>
        <p class="mb-1 text-sm font-medium text-gray-600 dark:text-gray-400">
          Total Products
        </p>
        <p class="text-lg font-semibold text-gray-700 dark:text-gray-200">
          <?php echo (int)$totalProducts; ?>
        </p>
      </div>
    </div>
  </div>
</div>

  <div class="grid gap-6 mb-8 lg:grid-cols-3">
    <!-- Recent orders table -->
    <div class="col-span-3 lg:col-span-2">
      <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
        <div class="px-4 py-3 border-b dark:border-gray-700 flex flex-col space-y-3 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
          <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">Recent orders</h3>
          <form method="get" class="flex items-center space-x-4">
            <label class="block text-sm">
              <span class="text-gray-700 dark:text-gray-400 mr-2">Status</span>
              <select
                name="recent_status"
                class="block w-full text-xs dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
              >
                <option value="">All</option>
                <option value="pending"   <?php echo $recentStatusFilter === 'pending'   ? 'selected' : ''; ?>>Pending</option>
                <option value="shipped"   <?php echo $recentStatusFilter === 'shipped'   ? 'selected' : ''; ?>>Shipped</option>
                <option value="delivered" <?php echo $recentStatusFilter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
              </select>
            </label>
            <input type="hidden" name="recent_page" value="1" />
            <button
              type="submit"
              class="px-3 py-2 text-xs font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
            >
              Apply
            </button>
            <?php if ($recentStatusFilter !== ''): ?>
            <a
              href="index.php"
              class="px-3 py-2 text-xs font-medium leading-5 text-gray-700 transition-colors duration-150 bg-gray-100 border border-transparent rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600"
            >
              Clear
            </a>
            <?php endif; ?>
          </form>
        </div>
        <div class="w-full overflow-x-auto">
          <?php if (!empty($recentOrders)): ?>
            <table class="w-full whitespace-no-wrap">
              <thead>
                <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
                  <th class="px-4 py-3">Client</th>
                  <th class="px-4 py-3">Amount</th>
                  <th class="px-4 py-3">Status</th>
                  <th class="px-4 py-3">Date</th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
                <?php foreach ($recentOrders as $r): ?>
                  <?php
                    $clientName = isset($r['customer_name']) && $r['customer_name'] !== '' ? $r['customer_name'] : 'Guest';
                    $amount = isset($r['order_price']) ? (float)$r['order_price'] : 0;
                    $statusRaw = isset($r['order_status']) && $r['order_status'] !== '' ? strtolower($r['order_status']) : 'pending';
                    if (!in_array($statusRaw, ['pending', 'shipped', 'delivered'], true)) {
                        $statusRaw = 'pending';
                    }
                    $statusLabel = ucfirst($statusRaw);
                    $statusClass = 'px-2 py-1 font-semibold leading-tight text-gray-700 bg-gray-100 rounded-full dark:bg-gray-700 dark:text-gray-100';
                    if ($statusRaw === 'pending') {
                        $statusClass = 'px-2 py-1 font-semibold leading-tight text-orange-700 bg-orange-100 rounded-full dark:bg-orange-600 dark:text-white';
                    } elseif ($statusRaw === 'shipped') {
                        $statusClass = 'px-2 py-1 font-semibold leading-tight text-blue-700 bg-blue-100 rounded-full dark:bg-blue-600 dark:text-white';
                    } elseif ($statusRaw === 'delivered') {
                        $statusClass = 'px-2 py-1 font-semibold leading-tight text-green-700 bg-green-100 rounded-full dark:bg-green-700 dark:text-green-100';
                    }
                  ?>
                  <tr class="text-gray-700 dark:text-gray-400">
                    <td class="px-4 py-3">
                      <div class="flex items-center text-sm">
                        <div class="hidden w-8 h-8 mr-3 rounded-full md:flex items-center justify-center bg-purple-100 text-purple-700 dark:bg-purple-600 dark:text-white">
                          <span class="text-xs font-semibold"><?php echo strtoupper(substr($clientName, 0, 1)); ?></span>
                        </div>
                        <div>
                          <p class="font-semibold"><?php echo htmlspecialchars($clientName, ENT_QUOTES); ?></p>
                          <p class="text-xs text-gray-600 dark:text-gray-400">Order #<?php echo (int)$r['order_id']; ?></p>
                        </div>
                      </div>
                    </td>
                    <td class="px-4 py-3 text-sm">
                      <?php echo number_format($amount, 2); ?>
                    </td>
                    <td class="px-4 py-3 text-xs">
                      <span class="<?php echo $statusClass; ?>">
                        <?php echo htmlspecialchars($statusLabel, ENT_QUOTES); ?>
                      </span>
                    </td>
                    <td class="px-4 py-3 text-sm">
                      <?php echo htmlspecialchars($r['date'], ENT_QUOTES); ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php
              $recentShowing = count($recentOrders);
              $recentStart = $recentShowing ? ($recentOffset + 1) : 0;
              $recentEnd = $recentOffset + $recentShowing;
              $recentTotalPages = $recentPerPage > 0 ? (int)ceil($recentTotal / $recentPerPage) : 1;
              if ($recentTotalPages < 1) { $recentTotalPages = 1; }
            ?>
            <div class="px-4 py-3 border-t dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300">
              <div class="grid gap-4 md:grid-cols-9">
                <span class="flex items-center col-span-3">
                  <?php if ($recentTotal > 0): ?>
                    Showing <?php echo $recentStart; ?>-<?php echo $recentEnd; ?> of <?php echo $recentTotal; ?>
                  <?php else: ?>
                    No records
                  <?php endif; ?>
                </span>
                <span class="col-span-2"></span>
                <span class="flex col-span-4 mt-2 sm:mt-auto sm:justify-end">
                  <?php if ($recentTotalPages > 1): ?>
                  <nav aria-label="Table navigation">
                    <ul class="inline-flex items-center">
                      <?php
                        $baseRecentUrl = 'index.php';
                        $recentQuery = [];
                        if ($recentStatusFilter !== '') {
                          $recentQuery['recent_status'] = $recentStatusFilter;
                        }
                        $buildRecentUrl = function($page) use ($baseRecentUrl, $recentQuery) {
                          $params = $recentQuery;
                          $params['recent_page'] = $page;
                          $qs = http_build_query($params);
                          return $baseRecentUrl.($qs ? ('?'.$qs) : '');
                        };
                      ?>
                      <li>
                        <?php if ($recentPage > 1): ?>
                        <a
                          href="<?php echo htmlspecialchars($buildRecentUrl($recentPage - 1), ENT_QUOTES); ?>"
                          class="px-3 py-1 rounded-md rounded-l-lg focus:outline-none focus:shadow-outline-purple text-gray-700 dark:text-gray-300"
                          aria-label="Previous"
                        >
                          <svg
                            aria-hidden="true"
                            class="w-4 h-4 fill-current"
                            viewBox="0 0 20 20"
                          >
                            <path
                              d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z"
                              clip-rule="evenodd"
                              fill-rule="evenodd"
                            ></path>
                          </svg>
                        </a>
                        <?php else: ?>
                        <span class="px-3 py-1 rounded-md rounded-l-lg text-gray-400 cursor-not-allowed">
                          <svg
                            aria-hidden="true"
                            class="w-4 h-4 fill-current"
                            viewBox="0 0 20 20"
                          >
                            <path
                              d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z"
                              clip-rule="evenodd"
                              fill-rule="evenodd"
                            ></path>
                          </svg>
                        </span>
                        <?php endif; ?>
                      </li>
                      <?php for ($p = 1; $p <= $recentTotalPages; $p++): ?>
                      <li>
                        <a
                          class="px-3 py-1 rounded-md focus:outline-none focus:shadow-outline-purple <?php echo $p === $recentPage ? 'bg-purple-600 text-white' : 'text-gray-700 dark:text-gray-300'; ?>"
                          href="<?php echo htmlspecialchars($buildRecentUrl($p), ENT_QUOTES); ?>"
                        >
                          <?php echo $p; ?>
                        </a>
                      </li>
                      <?php endfor; ?>
                      <li>
                        <?php if ($recentPage < $recentTotalPages): ?>
                        <a
                          href="<?php echo htmlspecialchars($buildRecentUrl($recentPage + 1), ENT_QUOTES); ?>"
                          class="px-3 py-1 rounded-md rounded-r-lg focus:outline-none focus:shadow-outline-purple text-gray-700 dark:text-gray-300"
                          aria-label="Next"
                        >
                          <svg
                            class="w-4 h-4 fill-current"
                            aria-hidden="true"
                            viewBox="0 0 20 20"
                          >
                            <path
                              d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                              clip-rule="evenodd"
                              fill-rule="evenodd"
                            ></path>
                          </svg>
                        </a>
                        <?php else: ?>
                        <span class="px-3 py-1 rounded-md rounded-r-lg text-gray-400 cursor-not-allowed">
                          <svg
                            class="w-4 h-4 fill-current"
                            aria-hidden="true"
                            viewBox="0 0 20 20"
                          >
                            <path
                              d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                              clip-rule="evenodd"
                              fill-rule="evenodd"
                            ></path>
                          </svg>
                        </span>
                        <?php endif; ?>
                      </li>
                    </ul>
                  </nav>
                  <?php endif; ?>
                </span>
              </div>
            </div>
          <?php else: ?>
            <p class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">No recent orders found.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php include __DIR__.'/includes/admin_footer.php'; ?>
