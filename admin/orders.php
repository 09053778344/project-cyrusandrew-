<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';
// Filters
$where = [];
$params = [];
if (!empty($_GET['q'])) {
    $q = mysqli_real_escape_string($con, $_GET['q']);
    $where[] = "(c.customer_name LIKE '%$q%' OR c.customer_email LIKE '%$q%' OR c.customer_contact LIKE '%$q%')";
}
if (!empty($_GET['start_date'])) {
    $start = mysqli_real_escape_string($con, $_GET['start_date']);
    $where[] = "DATE(o.date) >= '$start'";
}
if (!empty($_GET['end_date'])) {
    $end = mysqli_real_escape_string($con, $_GET['end_date']);
    $where[] = "DATE(o.date) <= '$end'";
}
$whereSql = count($where) ? ('WHERE '.implode(' AND ', $where)) : '';

$rowsPerPage = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $rowsPerPage;
$totalRows = 0;

$countSql = "SELECT COUNT(*) AS c
            FROM orders o
            LEFT JOIN customer c ON o.c_id = c.customer_id
            $whereSql";
if ($resCount = mysqli_query($con, $countSql)) {
    if ($rowCount = mysqli_fetch_assoc($resCount)) {
        $totalRows = (int)$rowCount['c'];
    }
}

$sql = "SELECT o.*, c.customer_name, c.customer_email, c.customer_contact, c.customer_address
        FROM orders o
        LEFT JOIN customer c ON o.c_id = c.customer_id
        $whereSql
        ORDER BY o.order_id DESC
        LIMIT ".(int)$rowsPerPage." OFFSET ".(int)$offset;
$rows = mysqli_query($con, $sql);
?>
<?php
$pageTitle = 'Orders';
$activePage = 'orders';
include __DIR__.'/includes/admin_header.php';
?>
<div class="container px-6 mx-auto grid">
  <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
    Orders
  </h2>

  <div class="mb-6">
    <form class="grid gap-4 md:grid-cols-4" method="get">
      <div>
        <label class="block text-sm mb-1" for="q">
          <span class="text-gray-700 dark:text-gray-400">Customer</span>
        </label>
        <input
          class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          type="text"
          name="q"
          id="q"
          placeholder="Name, email or phone"
          value="<?php echo isset($_GET['q'])? htmlspecialchars($_GET['q']) : '';?>"
        />
      </div>
      <div>
        <label class="block text-sm mb-1" for="start_date">
          <span class="text-gray-700 dark:text-gray-400">From</span>
        </label>
        <input
          class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          type="date"
          name="start_date"
          id="start_date"
          value="<?php echo isset($_GET['start_date'])? htmlspecialchars($_GET['start_date']) : '';?>"
        />
      </div>
      <div>
        <label class="block text-sm mb-1" for="end_date">
          <span class="text-gray-700 dark:text-gray-400">To</span>
        </label>
        <input
          class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
          type="date"
          name="end_date"
          id="end_date"
          value="<?php echo isset($_GET['end_date'])? htmlspecialchars($_GET['end_date']) : '';?>"
        />
      </div>
      <div class="flex items-end mt-4 md:mt-0 space-x-4">
        <button
          type="submit"
          class="px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
        >
          Filter
        </button>
        <a
          href="orders.php"
          class="px-4 py-2 text-sm font-medium leading-5 text-gray-700 transition-colors duration-150 bg-gray-100 border border-transparent rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600"
        >
          Reset
        </a>
      </div>
    </form>
  </div>

  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800">
    <div class="px-4 py-3 border-b dark:border-gray-700">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">All Orders</h3>
    </div>
    <div class="w-full overflow-x-auto">
      <table class="w-full whitespace-no-wrap">
        <thead>
          <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b dark:border-gray-700 bg-gray-50 dark:text-gray-400 dark:bg-gray-800">
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Customer Name</th>
            <th class="px-4 py-3">Email</th>
            <th class="px-4 py-3">Contact</th>
            <th class="px-4 py-3">Address</th>
            <th class="px-4 py-3">Quantity</th>
            <th class="px-4 py-3">Price</th>
            <th class="px-4 py-3">Date</th>
            <th class="px-4 py-3">Action</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y dark:divide-gray-700 dark:bg-gray-800">
          <?php while($r = mysqli_fetch_assoc($rows)): ?>
          <tr class="text-gray-700 dark:text-gray-400">
            <td class="px-4 py-3 text-sm"><?php echo $r['order_id']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_name'] ?? ''); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_email'] ?? ''); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_contact'] ?? ''); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($r['customer_address'] ?? ''); ?></td>
            <td class="px-4 py-3 text-sm"><?php echo $r['order_qty']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo $r['order_price']; ?></td>
            <td class="px-4 py-3 text-sm"><?php echo $r['date']; ?></td>
            <td class="px-4 py-3 text-sm">
              <a
                class="px-2 py-1 text-xs font-semibold leading-tight text-purple-700 bg-purple-100 rounded-full dark:bg-purple-600 dark:text-white hover:bg-purple-200 dark:hover:bg-purple-500"
                href="order_details.php?order_id=<?php echo $r['order_id']; ?>"
              >
                View
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php
        $currentCount = $totalRows > 0 ? min($rowsPerPage, max(0, $totalRows - $offset)) : 0;
        $start = $currentCount ? ($offset + 1) : 0;
        $end = $offset + $currentCount;
        $totalPages = $rowsPerPage > 0 ? (int)ceil($totalRows / $rowsPerPage) : 1;
        if ($totalPages < 1) { $totalPages = 1; }
        $baseUrl = 'orders.php';
        $queryBase = [];
        if (!empty($_GET['q'])) {
            $queryBase['q'] = $_GET['q'];
        }
        if (!empty($_GET['start_date'])) {
            $queryBase['start_date'] = $_GET['start_date'];
        }
        if (!empty($_GET['end_date'])) {
            $queryBase['end_date'] = $_GET['end_date'];
        }
        $buildPageUrl = function($p) use ($baseUrl, $queryBase) {
            $params = $queryBase;
            $params['page'] = $p;
            $qs = http_build_query($params);
            return $baseUrl.($qs ? ('?'.$qs) : '');
        };
    ?>
    <div class="px-4 py-3 border-t dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300">
      <div class="grid gap-4 md:grid-cols-9">
        <span class="flex items-center col-span-3">
          <?php if ($totalRows > 0): ?>
          Showing <?php echo $start; ?>-<?php echo $end; ?> of <?php echo $totalRows; ?>
          <?php else: ?>
          No records
          <?php endif; ?>
        </span>
        <span class="col-span-2"></span>
        <span class="flex col-span-4 mt-2 sm:mt-auto sm:justify-end">
          <?php if ($totalPages > 1): ?>
          <nav aria-label="Table navigation">
            <ul class="inline-flex items-center">
              <li>
                <?php if ($page > 1): ?>
                <a
                  href="<?php echo htmlspecialchars($buildPageUrl($page - 1), ENT_QUOTES); ?>"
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
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <li>
                <a
                  class="px-3 py-1 rounded-md focus:outline-none focus:shadow-outline-purple <?php echo $p === $page ? 'bg-purple-600 text-white' : 'text-gray-700 dark:text-gray-300'; ?>"
                  href="<?php echo htmlspecialchars($buildPageUrl($p), ENT_QUOTES); ?>"
                >
                  <?php echo $p; ?>
                </a>
              </li>
              <?php endfor; ?>
              <li>
                <?php if ($page < $totalPages): ?>
                <a
                  href="<?php echo htmlspecialchars($buildPageUrl($page + 1), ENT_QUOTES); ?>"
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
  </div>
</div>
<?php include __DIR__.'/includes/admin_footer.php'; ?>
