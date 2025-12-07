<?php
session_start();
require_once __DIR__.'/../db.php';

if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$token = isset($_GET['token']) ? $_GET['token'] : '';
$valid_token = false;
$admin_id_for_token = null;

if ($token !== '') {
	$stmt = mysqli_prepare($con, "SELECT admin_id, expires_at FROM admin_password_resets WHERE token = ? LIMIT 1");
	if ($stmt) {
		mysqli_stmt_bind_param($stmt, "s", $token);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_bind_result($stmt, $admin_id_for_token, $expires_at);
		if (mysqli_stmt_fetch($stmt)) {
			if (strtotime($expires_at) > time()) {
				$valid_token = true;
			}
		}
		mysqli_stmt_close($stmt);
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_reset'])) {
	if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
		$_SESSION['flash_error'] = 'Invalid form submission. Please try again.';
		header('Location: reset-password.php?token=' . urlencode($_POST['token'] ?? ''));
		exit();
	}

	$token = $_POST['token'] ?? '';
	$new_pass = $_POST['password'] ?? '';
	$confirm_pass = $_POST['confirm_password'] ?? '';

	$admin_id_for_token = null;
	$expires_at = '';
	$stmt = mysqli_prepare($con, "SELECT admin_id, expires_at FROM admin_password_resets WHERE token = ? LIMIT 1");
	if ($stmt) {
		mysqli_stmt_bind_param($stmt, "s", $token);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_bind_result($stmt, $admin_id_for_token, $expires_at);
		mysqli_stmt_fetch($stmt);
		mysqli_stmt_close($stmt);
	}

	if ($admin_id_for_token === null || strtotime($expires_at) <= time()) {
		$_SESSION['flash_error'] = 'This reset link is invalid or has expired.';
		header('Location: login.php');
		exit();
	}

	if (strlen($new_pass) < 6 || strlen($new_pass) > 50) {
		$_SESSION['flash_error'] = 'Password must be between 6 and 50 characters.';
		header('Location: reset-password.php?token=' . urlencode($token));
		exit();
	}
	if ($new_pass !== $confirm_pass) {
		$_SESSION['flash_error'] = 'Passwords do not match';
		header('Location: reset-password.php?token=' . urlencode($token));
		exit();
	}

	$new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
	$upd = mysqli_prepare($con, "UPDATE admins SET password_hash = ? WHERE admin_id = ?");
	if ($upd) {
		mysqli_stmt_bind_param($upd, "si", $new_hash, $admin_id_for_token);
		mysqli_stmt_execute($upd);
		mysqli_stmt_close($upd);
	}

	$del = mysqli_prepare($con, "DELETE FROM admin_password_resets WHERE admin_id = ?");
	if ($del) {
		mysqli_stmt_bind_param($del, "i", $admin_id_for_token);
		mysqli_stmt_execute($del);
		mysqli_stmt_close($del);
	}

	$_SESSION['flash_success'] = 'Admin password has been reset. You may now log in.';
	header('Location: login.php');
	exit();
}
?>
<!DOCTYPE html>
<html :class="{ 'theme-dark': dark }" x-data="data()" lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reset Password - Admin Dashboard</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="admin ui/public/assets/css/tailwind.output.css" />
    <script
      src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v2.x.x/dist/alpine.min.js"
      defer
    ></script>
    <script src="admin ui/public/assets/js/init-alpine.js"></script>
    <style>
      [x-cloak] { display: none !important; }
    </style>
  </head>
  <body>
    <div class="flex items-center min-h-screen p-6 bg-gray-50 dark:bg-gray-900">
      <div class="flex-1 h-full max-w-4xl mx-auto overflow-hidden bg-white rounded-lg shadow-xl dark:bg-gray-800">
        <div class="flex flex-col overflow-y-auto md:flex-row">
          <div class="h-32 md:h-auto md:w-1/2">
            <img
              aria-hidden="true"
              class="object-cover w-full h-full dark:hidden"
              src="admin ui/public/assets/img/forgot-password-office.jpeg"
              alt="Office"
            />
            <img
              aria-hidden="true"
              class="hidden object-cover w-full h-full dark:block"
              src="admin ui/public/assets/img/forgot-password-office-dark.jpeg"
              alt="Office"
            />
          </div>
          <div class="flex items-center justify-center p-6 sm:p-12 md:w-1/2">
            <div class="w-full">
              <h1 class="mb-4 text-xl font-semibold text-gray-700 dark:text-gray-200">
                Reset Password
              </h1>

              <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="px-4 py-3 mb-4 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100">
                  <?php echo htmlspecialchars($_SESSION['flash_error']); ?>
                  <?php unset($_SESSION['flash_error']); ?>
                </div>
              <?php endif; ?>

              <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="px-4 py-3 mb-4 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100">
                  <?php echo htmlspecialchars($_SESSION['flash_success']); ?>
                  <?php unset($_SESSION['flash_success']); ?>
                </div>
              <?php endif; ?>

              <?php if ($valid_token || isset($_GET['token'])): ?>
                <form method="post" action="reset-password.php" class="space-y-6">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                  <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES); ?>">

                  <label class="block text-sm">
                    <span class="text-gray-700 dark:text-gray-400">New Password</span>
                    <input
                      class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                      type="password"
                      name="password"
                      required
                    />
                  </label>

                  <label class="block text-sm">
                    <span class="text-gray-700 dark:text-gray-400">Confirm Password</span>
                    <input
                      class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                      type="password"
                      name="confirm_password"
                      required
                    />
                  </label>

                  <button
                    type="submit"
                    name="do_reset"
                    class="w-full px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
                  >
                    Reset Password
                  </button>

                  <div class="mt-4 text-center">
                    <a
                      class="text-sm font-medium text-purple-600 dark:text-purple-400 hover:underline"
                      href="login.php"
                    >
                      Back to login
                    </a>
                  </div>
                </form>
              <?php else: ?>
                <div class="px-4 py-3 mb-4 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100">
                  This reset link is invalid or has expired.
                </div>
                <div class="mt-4 text-center">
                  <a
                    class="text-sm font-medium text-purple-600 dark:text-purple-400 hover:underline"
                    href="login.php"
                  >
                    Back to login
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
