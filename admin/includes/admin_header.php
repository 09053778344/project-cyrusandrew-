<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (!isset($pageTitle)) {
  $pageTitle = 'Admin';
}
if (!isset($activePage)) {
  $activePage = '';
}

$adminDisplayName = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin';
$adminEmail = null;
$adminAvatarUrl = '';
$adminId = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0;

// Load admin basic info (username/email) from DB if available
// if (isset($con) && $adminId > 0) {
// 	$adminRes = mysqli_query($con, "SELECT username, email FROM admins WHERE admin_id=$adminId LIMIT 1");
// 	if ($adminRes && $adminRow = mysqli_fetch_assoc($adminRes)) {
// 		if (!empty($adminRow['username'])) {
// 			$adminDisplayName = $adminRow['username'];
// 		}
// 		if (!empty($adminRow['email'])) {
// 			$adminEmail = $adminRow['email'];
// 		}
// 	}
// }

// Optional profile avatar from img/admins/admin-{id}.ext
if ($adminId > 0) {
  $baseFs = dirname(__DIR__) . '/../img/admins/';
  $baseWeb = '../img/admins/';
  $candidates = [
    "admin-{$adminId}.jpeg",
    "admin-{$adminId}.jpg",
    "admin-{$adminId}.png",
    "admin-{$adminId}.webp",
  ];
  foreach ($candidates as $file) {
    if (is_file($baseFs . $file)) {
      $adminAvatarUrl = $baseWeb . $file;
      break;
    }
  }
}
?>
<!DOCTYPE html>
<html :class="{ 'theme-dark': dark }" x-data="data()" lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES); ?></title>
  <link rel="icon" href="../img/icon.svg" />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet" />
  <link rel="stylesheet" href="admin ui/public/assets/css/tailwind.output.css" />
  <script
    src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v2.x.x/dist/alpine.min.js"
    defer></script>
  <script src="admin ui/public/assets/js/focus-trap.js"></script>
  <script src="admin ui/public/assets/js/init-alpine.js"></script>
</head>

<body>
  <div
    class="flex h-screen bg-gray-50 dark:bg-gray-900"
    :class="{ 'overflow-hidden': isSideMenuOpen }">
    <aside
      class="z-20 hidden w-64 overflow-y-auto bg-white dark:bg-gray-800 md:block flex-shrink-0">
      <div class="py-4 text-gray-500 dark:text-gray-400">
        <a
          class="ml-6 text-lg font-bold text-gray-800 dark:text-gray-200"
          href="index.php">
          Anna's Admin
        </a>
        <ul class="mt-6">
          <li class="relative px-6 py-3">
            <?php if ($activePage === 'dashboard'): ?>
              <span
                class="absolute inset-y-0 left-0 w-1 bg-purple-600 rounded-tr-lg rounded-br-lg"
                aria-hidden="true"></span>
            <?php endif; ?>
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'dashboard' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="index.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path
                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
              </svg>
              <span class="ml-4">Dashboard</span>
            </a>
          </li>
        </ul>
        <ul>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'products' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="products.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M3 7h18M3 12h18M3 17h18"></path>
              </svg>
              <span class="ml-4">Products</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'insert-product' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="insert-product.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M12 4v16m8-8H4"></path>
              </svg>
              <span class="ml-4">Insert Product</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'categories' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="categories.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M4 6h16M4 10h16M4 14h10M4 18h6"></path>
              </svg>
              <span class="ml-4">Categories</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'product-categories' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="product-categories.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M4 6h16M4 12h8M4 18h4"></path>
              </svg>
              <span class="ml-4">Product Categories</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'orders' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="orders.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M3 3h2l.4 2M7 13h10l3-8H6.4M7 13L5.4 5M7 13l-2 6h2l2-4m8-2l2 6h-2l-2-4M10 21a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"></path>
              </svg>
              <span class="ml-4">Orders</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'customers' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="customers.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M17 20h5V4H2v16h5m10 0V11a4 4 0 10-8 0v9m8 0H9"></path>
              </svg>
              <span class="ml-4">Customers</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'slider' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="slider.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M4 6h16v12H4z"></path>
              </svg>
              <span class="ml-4">Slider</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <form action="logout.php" method="POST" id="logout-form" class="inline">
              <button type="button"
                onclick="if(confirm('Are you sure you want to logout?')) this.form.submit();"
                class="inline-flex items-center w-full text-sm font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 focus:outline-none">
                <svg
                  class="w-5 h-5"
                  aria-hidden="true"
                  fill="none"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  viewBox="0 0 24 24"
                  stroke="currentColor">
                  <path d="M10 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H5a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                </svg>
                <span class="ml-4">Logout</span>
              </button>
            </form>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200"
              href="signup.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M12 4v16m8-8H4"></path>
              </svg>
              <span class="ml-4">Create account</span>
            </a>
          </li>
        </ul>
      </div>
    </aside>
    <div
      x-show="isSideMenuOpen"
      x-transition:enter="transition ease-in-out duration-150"
      x-transition:enter-start="opacity-0"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition ease-in-out duration-150"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0"
      class="fixed inset-0 z-10 flex items-end bg-black bg-opacity-50 sm:items-center sm:justify-center"></div>
    <aside
      class="fixed inset-y-0 z-20 flex-shrink-0 w-64 mt-16 overflow-y-auto bg-white dark:bg-gray-800 md:hidden"
      x-show="isSideMenuOpen"
      x-transition:enter="transition ease-in-out duration-150"
      x-transition:enter-start="opacity-0 transform -translate-x-20"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition ease-in-out duration-150"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0 transform -translate-x-20"
      @click.away="closeSideMenu"
      @keydown.escape="closeSideMenu">
      <div class="py-4 text-gray-500 dark:text-gray-400">
        <a
          class="ml-6 text-lg font-bold text-gray-800 dark:text-gray-200"
          href="index.php">
          Admin
        </a>
        <ul class="mt-6">
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'dashboard' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="index.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path
                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
              </svg>
              <span class="ml-4">Dashboard</span>
            </a>
          </li>
        </ul>
        <ul>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'products' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="products.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M3 7h18M3 12h18M3 17h18"></path>
              </svg>
              <span class="ml-4">Products</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'insert-product' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="insert-product.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M12 4v16m8-8H4"></path>
              </svg>
              <span class="ml-4">Insert Product</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'categories' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="categories.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M4 6h16M4 10h16M4 14h10M4 18h6"></path>
              </svg>
              <span class="ml-4">Categories</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'product-categories' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="product-categories.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M4 6h16M4 12h8M4 18h4"></path>
              </svg>
              <span class="ml-4">Product Categories</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'orders' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="orders.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M3 3h2l.4 2M7 13h10l3-8H6.4M7 13L5.4 5M7 13l-2 6h2l2-4m8-2l2 6h-2l-2-4M10 21a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"></path>
              </svg>
              <span class="ml-4">Orders</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'customers' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="customers.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M17 20h5V4H2v16h5m10 0V11a4 4 0 10-8 0v9m8 0H9"></path>
              </svg>
              <span class="ml-4">Customers</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold <?php echo $activePage === 'slider' ? 'text-gray-800 dark:text-gray-100' : 'text-gray-500 dark:text-gray-400'; ?> hover:text-gray-800 dark:hover:text-gray-200"
              href="slider.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M4 6h16v12H4z"></path>
              </svg>
              <span class="ml-4">Slider</span>
            </a>
          </li>
          <li class="relative px-6 py-3">
            <a
              class="inline-flex items-center w-full text-sm font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200"
              href="logout.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M10 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H7a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
              </svg>
              <span class="ml-4">Logout</span>
            </a>
          </li>
          <li class="relative px-6 py-3 md:hidden">
            <a
              class="inline-flex items-center w-full text-sm font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200"
              href="signup.php">
              <svg
                class="w-5 h-5"
                aria-hidden="true"
                fill="none"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                viewBox="0 0 24 24"
                stroke="currentColor">
                <path d="M12 4v16m8-8H4"></path>
              </svg>
              <span class="ml-4">Create account</span>
            </a>
          </li>
        </ul>
      </div>
    </aside>
    <div class="flex flex-col flex-1 w-full">
      <header class="z-10 py-4 bg-white shadow-md dark:bg-gray-800">
        <div
          class="container flex items-center justify-between h-full px-6 mx-auto text-purple-600 dark:text-purple-300">
          <button
            class="p-1 mr-5 -ml-1 rounded-md md:hidden focus:outline-none focus:shadow-outline-purple"
            @click="toggleSideMenu"
            aria-label="Menu">
            <svg
              class="w-6 h-6"
              aria-hidden="true"
              fill="currentColor"
              viewBox="0 0 20 20">
              <path
                fill-rule="evenodd"
                d="M3 5a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM3 10a1 1 0 011-1h6a1 1 0 110 2H4a1 1 0 01-1-1zM3 15a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                clip-rule="evenodd"></path>
            </svg>
          </button>
          <div class="flex justify-center flex-1 lg:mr-32">
            <div
              class="relative w-full max-w-xl mr-6 focus-within:text-purple-500">
              <div class="absolute inset-y-0 flex items-center pl-2">
                <svg
                  class="w-4 h-4"
                  aria-hidden="true"
                  fill="currentColor"
                  viewBox="0 0 20 20">
                  <path
                    fill-rule="evenodd"
                    d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                    clip-rule="evenodd"></path>
                </svg>
              </div>
              <input
                class="w-full pl-8 pr-2 text-sm text-gray-700 placeholder-gray-600 bg-gray-100 border-0 rounded-md dark:placeholder-gray-500 dark:focus:shadow-outline-gray dark:focus:placeholder-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:placeholder-gray-500 focus:bg-white focus:border-purple-300 focus:outline-none focus:shadow-outline-purple form-input"
                type="text"
                placeholder="Search in admin"
                aria-label="Search" />
            </div>
          </div>
          <ul class="flex items-center flex-shrink-0 space-x-6">
            <li class="hidden text-sm md:block">
              <span class="text-gray-600 dark:text-gray-300">
                Welcome,
                <span class="font-semibold text-gray-800 dark:text-gray-100">
                  <?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES); ?>
                </span>
              </span>
            </li>
            <li class="flex">
              <button
                class="rounded-md focus:outline-none focus:shadow-outline-purple"
                @click="toggleTheme"
                aria-label="Toggle color mode">
                <template x-if="!dark">
                  <svg
                    class="w-5 h-5"
                    aria-hidden="true"
                    fill="currentColor"
                    viewBox="0 0 20 20">
                    <path
                      d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                  </svg>
                </template>
                <template x-if="dark">
                  <svg
                    class="w-5 h-5"
                    aria-hidden="true"
                    fill="currentColor"
                    viewBox="0 0 20 20">
                    <path
                      fill-rule="evenodd"
                      d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"
                      clip-rule="evenodd"></path>
                  </svg>
                </template>
              </button>
            </li>
            <li class="relative">
              <button
                class="align-middle rounded-full focus:shadow-outline-purple focus:outline-none"
                @click="toggleProfileMenu"
                @keydown.escape="closeProfileMenu"
                aria-label="Account"
                aria-haspopup="true">
                <?php if ($adminAvatarUrl): ?>
                  <img
                    class="object-cover w-8 h-8 rounded-full"
                    src="<?php echo htmlspecialchars($adminAvatarUrl, ENT_QUOTES); ?>"
                    alt="<?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES); ?>"
                    aria-hidden="true" />
                <?php else: ?>
                  <div class="flex items-center justify-center w-8 h-8 text-sm font-semibold text-white bg-purple-600 rounded-full">
                    <span><?php echo strtoupper(substr($adminDisplayName, 0, 1)); ?></span>
                  </div>
                <?php endif; ?>
              </button>
              <template x-if="isProfileMenuOpen">
                <ul
                  x-transition:leave="transition ease-in duration-150"
                  x-transition:leave-start="opacity-100"
                  x-transition:leave-end="opacity-0"
                  @click.away="closeProfileMenu"
                  @keydown.escape="closeProfileMenu"
                  class="absolute right-0 w-64 p-2 mt-2 space-y-2 text-gray-600 bg-white border border-gray-100 rounded-md shadow-md dark:border-gray-700 dark:text-gray-300 dark:bg-gray-700"
                  aria-label="submenu">
                  <li class="flex">
                    <a
                      class="inline-flex items-center w-full px-2 py-1 text-sm font-semibold transition-colors duration-150 rounded-md hover:bg-gray-100 hover:text-gray-800 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                      href="admindetails.php">
                      <svg
                        class="w-4 h-4 mr-3"
                        aria-hidden="true"
                        fill="none"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path
                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                      </svg>
                      <span>Profile</span>
                    </a>
                  </li>
                  <li class="flex">
                    <a
                      class="inline-flex items-center w-full px-2 py-1 text-sm font-semibold transition-colors duration-150 rounded-md hover:bg-gray-100 hover:text-gray-800 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                      href="logout.php">
                      <svg
                        class="w-4 h-4 mr-3"
                        aria-hidden="true"
                        fill="none"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path
                          d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H7a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                      </svg>
                      <span>Log out</span>
                    </a>
                  </li>
                </ul>
              </template>
            </li>
          </ul>
        </div>
      </header>
      <main class="h-full overflow-y-auto">