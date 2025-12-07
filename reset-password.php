<?php
$active = "ResetPassword";
include("db.php");
include("functions.php");
include("header.php");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$token = isset($_GET['token']) ? $_GET['token'] : '';
$valid_token = false;
$email_for_token = '';

if ($token !== '') {
    // Validate token
    $stmt = mysqli_prepare($con, "SELECT customer_email, expires_at FROM password_resets WHERE token = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $email_for_token, $expires_at);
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
        echo "<script>window.location='reset-password.php?token=" . urlencode($token) . "';</script>";
        exit();
    }
    $token = isset($_POST['token']) ? $_POST['token'] : '';
    $new_pass = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_pass = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // Re-lookup token
    $email_for_token = '';
    $expires_at = '';
    $stmt = mysqli_prepare($con, "SELECT customer_email, expires_at FROM password_resets WHERE token = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $email_for_token, $expires_at);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }

    if ($email_for_token === '' || strtotime($expires_at) <= time()) {
        $_SESSION['flash_error'] = 'This reset link is invalid or has expired.';
        echo "<script>window.location='forgot-password.php';</script>";
        exit();
    }

    // Validate password (6–20 chars with complexity)
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{6,20}$/', $new_pass)) {
        $_SESSION['flash_error'] = 'Password must be 6–20 characters and include upper, lower, number, and special character';
        echo "<script>window.location='reset-password.php?token=" . urlencode($token) . "';</script>";
        exit();
    }
    if ($new_pass !== $confirm_pass) {
        $_SESSION['flash_error'] = 'Passwords do not match';
        echo "<script>window.location='reset-password.php?token=" . urlencode($token) . "';</script>";
        exit();
    }

    // Update password
    $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
    $upd = mysqli_prepare($con, "UPDATE customer SET customer_pass = ? WHERE customer_email = ?");
    if ($upd) {
        mysqli_stmt_bind_param($upd, "ss", $new_hash, $email_for_token);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
    }

    // Delete used token(s)
    $del = mysqli_prepare($con, "DELETE FROM password_resets WHERE customer_email = ?");
    if ($del) {
        mysqli_stmt_bind_param($del, "s", $email_for_token);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
    }

    $_SESSION['flash_success'] = 'Your password has been reset. You may now log in.';
    echo "<script>window.location='login.php';</script>";
    exit();
}
?>

<div class="register-login-section spad">
  <div class="container">
    <div class="row">
      <div class="col-lg-6 offset-lg-3">
        <div class="register-form">
          <h2>Reset Password</h2>
          <?php
          if (isset($_SESSION['flash_error'])) { echo "<div class='alert alert-danger'>".$_SESSION['flash_error']."</div>"; unset($_SESSION['flash_error']); }
          if (isset($_SESSION['flash_success'])) { echo "<div class='alert alert-success'>".$_SESSION['flash_success']."</div>"; unset($_SESSION['flash_success']); }
          ?>
          <?php if ($valid_token || isset($_GET['token'])): ?>
          <form action="reset-password.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES); ?>">
            <div class="group-input">
              <label for="pass">New Password</label>
              <input type="password" id="pass" name="password" required minlength="6" maxlength="20" autocomplete="new-password">
              <div style="font-size: 0.9rem; color: #666; margin-top: 6px;">Password must be 6–20 characters and include uppercase, lowercase, number, and special character.</div>
            </div>
            <div class="group-input">
              <label for="cpass">Confirm Password</label>
              <input type="password" id="cpass" name="confirm_password" required maxlength="20" autocomplete="new-password">
            </div>
            <div class="group-input gi-check">
              <div class="gi-more">
                <label for="show-pass-reset">
                  <input type="checkbox" id="show-pass-reset"> Show Password
                  <span class="checkmark"></span>
                </label>
              </div>
            </div>
            <button type="submit" class="site-btn" name="do_reset">Reset Password</button>
          </form>
          <?php else: ?>
            <div class='alert alert-danger'>This reset link is invalid or has expired.</div>
            <a class="site-btn" href="forgot-password.php">Request a new reset link</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include('footer.php'); ?>
<script>
(function(){
  var chk = document.getElementById('show-pass-reset');
  var inputPass = document.getElementById('pass');
  var inputCPass = document.getElementById('cpass');
  if (chk && inputPass && inputCPass) {
    chk.addEventListener('change', function(){
      var type = this.checked ? 'text' : 'password';
      inputPass.type = type;
      inputCPass.type = type;
    });
  }
})();
</script>
</body>
</html>
