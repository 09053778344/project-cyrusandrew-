<?php
$active = "ForgotPassword";
include("db.php");
include("functions.php");
include("header.php");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Create password_resets table if not exists
mysqli_query($con, "CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX (customer_email),
    INDEX (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['flash_error'] = 'Invalid form submission. Please try again.';
        echo "<script>window.location='forgot-password.php';</script>";
        exit();
    }

    $identifier = trim($_POST['identifier']);

    // Determine if email or username
    $is_email = filter_var($identifier, FILTER_VALIDATE_EMAIL);
    $email = '';

    if ($is_email) {
        $stmt = mysqli_prepare($con, "SELECT customer_email, customer_name FROM customer WHERE customer_email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $identifier);
    } else {
        $stmt = mysqli_prepare($con, "SELECT customer_email, customer_name FROM customer WHERE customer_name = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $identifier);
    }

    $username = '';
    if ($stmt) {
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $email, $username);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }

    // Always respond with success to avoid enumeration
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 60 * 60); // 1 hour
    $now = date('Y-m-d H:i:s');

    if (!empty($email)) {
        // Save token
        $ins = mysqli_prepare($con, "INSERT INTO password_resets (customer_email, token, expires_at, created_at) VALUES (?, ?, ?, ?)");
        if ($ins) {
            mysqli_stmt_bind_param($ins, "ssss", $email, $token, $expires, $now);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }

        // Build reset link
        $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset-password.php?token=" . urlencode($token);

        // Attempt to send email via PHPMailer over SMTP; fall back to debug.log on failure
        $log_line = '[' . date('c') . "] Password reset for {$email}: {$reset_link}\n";

        $phpmailer_sent = false;

        // Adjust this path if you are using Composer or placed PHPMailer elsewhere
        $vendorAutoload = __DIR__ . '/vendor/autoload.php';
        if (file_exists($vendorAutoload)) {
            require_once $vendorAutoload;
        }

        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                // Gmail SMTP configuration
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'youremailaddress@gmail.com';      // your Gmail address
                $mail->Password   = '';         // Gmail app password, NOT normal login password
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('youremailaddress@gmail.com', 'clothing store');
                $mail->addAddress($email);

                $mail->Subject = 'Password Reset Request';
                $body  = "Hello " . htmlspecialchars($username) . ",\n\n";
                $body .= "We received a request to reset the password for your account.\n\n";
                $body .= "Please click the link below (or copy-paste it into your browser):\n";
                $body .= $reset_link . "\n\n";
                $body .= "This link will expire in 1 hour. If you did not request this, you can safely ignore this email.\n";

                $mail->Body = $body;

                $mail->send();
                $phpmailer_sent = true;
            } catch (Exception $e) {
                // On error, fall through to debug.log below
            }
        }

        if (!$phpmailer_sent) {
            @file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'debug.log', $log_line, FILE_APPEND);
        }
    }

    $_SESSION['flash_success'] = 'If an account exists for this email, a reset link has been sent.';
    echo "<script>window.location='forgot-password.php';</script>";
    exit();
}
?>

<div class="register-login-section spad">
  <div class="container">
    <div class="row">
      <div class="col-lg-6 offset-lg-3">
        <div class="register-form">
          <h2>Forgot Password</h2>
          <?php
          if (isset($_SESSION['flash_error'])) { echo "<div class='alert alert-danger'>".$_SESSION['flash_error']."</div>"; unset($_SESSION['flash_error']); }
          if (isset($_SESSION['flash_success'])) { echo "<div class='alert alert-success'>".$_SESSION['flash_success']."</div>"; unset($_SESSION['flash_success']); }
          ?>
          <form action="forgot-password.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="group-input">
              <label for="identifier">Email or Username</label>
              <input type="text" id="identifier" name="identifier" required autocomplete="username">
            </div>
            <button type="submit" class="site-btn" name="request_reset">Send Reset Link</button>
          </form>
          <div class="switch-login" style="margin-top:12px">
            <a href="login.php" class="or-login">Back to Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include('footer.php'); ?>
</body>
</html>
