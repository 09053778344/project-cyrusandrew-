<?php
session_start();
require_once __DIR__.'/../db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Create admin_password_resets table if not exists
mysqli_query($con, "CREATE TABLE IF NOT EXISTS admin_password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    admin_email VARCHAR(255) NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX (admin_id),
    INDEX (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['flash_error'] = 'Invalid form submission. Please try again.';
        header('Location: forgot-password.php');
        exit();
    }

    $identifier = trim($_POST['identifier'] ?? '');
    $admin_id = null;
    $admin_email = null;

    if ($identifier !== '') {
        $u = mysqli_real_escape_string($con, $identifier);
        $q = "SELECT admin_id, email FROM admins WHERE username='".$u."' OR email='".$u."' LIMIT 1";
        $res = mysqli_query($con, $q);
        if ($res && mysqli_num_rows($res) === 1) {
            $row = mysqli_fetch_assoc($res);
            $admin_id = (int)$row['admin_id'];
            $admin_email = $row['email'];
        }
    }

    // Always respond with success to avoid enumeration
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 60 * 60); // 1 hour
    $now = date('Y-m-d H:i:s');

    if ($admin_id !== null) {
        $ins = mysqli_prepare($con, "INSERT INTO admin_password_resets (admin_id, admin_email, token, expires_at, created_at) VALUES (?, ?, ?, ?, ?)");
        if ($ins) {
            mysqli_stmt_bind_param($ins, "issss", $admin_id, $admin_email, $token, $expires, $now);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }

        $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . "/reset-password.php?token=" . urlencode($token);

        $log_line = '[' . date('c') . "] Admin password reset for admin_id {$admin_id}: {$reset_link}\n";

        $phpmailer_sent = false;

        $vendorAutoload = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($vendorAutoload)) {
            require_once $vendorAutoload;
        }

        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                // Gmail SMTP configuration - replace with your own Gmail and app password
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = '';      // your Gmail address
                $mail->Password   = '';         // Gmail app password, NOT normal login password
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('yourgmailaddress@gmail.com', 'Your Store Admin');
                if (!empty($admin_email)) {
                    $mail->addAddress($admin_email);
                } else {
                    // If admin has no email stored, still send to main Gmail so you can copy the link
                    $mail->addAddress('@gmail.com');
                }

                $mail->Subject = 'Admin Password Reset Request';
                $body  = "Hello Admin,\n\n";
                $body .= "We received a request to reset the password for an admin account.\n\n";
                $body .= "Please click the link below (or copy-paste it into your browser):\n";
                $body .= $reset_link . "\n\n";
                $body .= "This link will expire in 1 hour. If you did not request this, you can safely ignore this email.\n";

                $mail->Body = $body;

                $mail->send();
                $phpmailer_sent = true;
            } catch (Exception $e) {
                // fall back below
            }
        }

        if (!$phpmailer_sent) {
            // $fallbackTo = !empty($admin_email) ? $admin_email : 'yourgmailaddress@gmail.com';
            // $fallbackSubject = 'Admin Password Reset Request';
            // $fallbackBody  = "Hello Admin,\n\n";
            // $fallbackBody .= "We received a request to reset the password for an admin account.\n\n";
            // $fallbackBody .= "Please click the link below (or copy-paste it into your browser):\n";
            // $fallbackBody .= $reset_link . "\n\n";
            // $fallbackBody .= "This link will expire in 1 hour. If you did not request this, you can safely ignore this email.\n";
            // @mail($fallbackTo, $fallbackSubject, $fallbackBody);
            @file_put_contents(__DIR__ . '/../debug.log', $log_line, FILE_APPEND);
        }
    }

    $_SESSION['flash_success'] = 'If an admin account exists for that identifier, a reset link has been sent.';
    header('Location: forgot-password.php');
    exit();
}
?>
<!DOCTYPE html>
<html :class="{ 'theme-dark': dark }" x-data="data()" lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Forgot Password - Admin Dashboard</title>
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
                Forgot Password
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
              
              <form method="post" action="forgot-password.php" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                
                <label class="block text-sm">
                  <span class="text-gray-700 dark:text-gray-400">Username or Email</span>
                  <input
                    class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
                    placeholder="Enter your username or email"
                    type="text"
                    name="identifier"
                    required
                  />
                </label>

                <button
                  type="submit"
                  name="request_reset"
                  class="w-full px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
                >
                  Send Reset Link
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
            </div>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
