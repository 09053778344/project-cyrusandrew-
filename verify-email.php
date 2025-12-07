<?php
$active = "VerifyEmail";
include('db.php');
include('functions.php');
include('header.php');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Ensure email_verifications table exists
mysqli_query($con, "CREATE TABLE IF NOT EXISTS email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    verified_at DATETIME NULL,
    INDEX (customer_email),
    INDEX (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$verified = false;
$message = '';

if ($token === '') {
    $message = 'Invalid verification link.';
} else {
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS email_change_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        old_email VARCHAR(255) NOT NULL,
        new_email VARCHAR(255) NOT NULL,
        token VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL,
        expires_at DATETIME NOT NULL,
        used TINYINT(1) NOT NULL DEFAULT 0,
        used_at DATETIME NULL,
        INDEX (customer_id),
        INDEX (token),
        INDEX (new_email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $change_id = 0;
    $change_customer_id = 0;
    $old_email = '';
    $new_email = '';
    $change_expires_at = '';
    $change_used = 0;

    $change_stmt = mysqli_prepare($con, "SELECT id, customer_id, old_email, new_email, expires_at, used FROM email_change_requests WHERE token = ? LIMIT 1");
    if ($change_stmt) {
        mysqli_stmt_bind_param($change_stmt, "s", $token);
        mysqli_stmt_execute($change_stmt);
        mysqli_stmt_bind_result($change_stmt, $change_id, $change_customer_id, $old_email, $new_email, $change_expires_at, $change_used);
        if (mysqli_stmt_fetch($change_stmt)) {
            if ((int)$change_used === 1) {
                $message = 'This email change link has already been used.';
            } elseif (strtotime($change_expires_at) <= time()) {
                $message = 'This email change link has expired. Please request a new email change.';
            } else {
                mysqli_stmt_close($change_stmt);
                $updChange = mysqli_prepare($con, "UPDATE email_change_requests SET used = 1, used_at = NOW() WHERE id = ?");
                if ($updChange) {
                    mysqli_stmt_bind_param($updChange, "i", $change_id);
                    mysqli_stmt_execute($updChange);
                    mysqli_stmt_close($updChange);
                }

                $cusStmt = mysqli_prepare($con, "UPDATE customer SET customer_email = ? WHERE customer_id = ?");
                if ($cusStmt) {
                    mysqli_stmt_bind_param($cusStmt, "si", $new_email, $change_customer_id);
                    mysqli_stmt_execute($cusStmt);
                    mysqli_stmt_close($cusStmt);
                }

                if (isset($_SESSION['customer_email']) && $_SESSION['customer_email'] === $old_email) {
                    $_SESSION['customer_email'] = $new_email;
                }

                $now = date('Y-m-d H:i:s');
                $delv = mysqli_prepare($con, "DELETE FROM email_verifications WHERE customer_email = ?");
                if ($delv) {
                    mysqli_stmt_bind_param($delv, "s", $new_email);
                    mysqli_stmt_execute($delv);
                    mysqli_stmt_close($delv);
                }
                $insv = mysqli_prepare($con, "INSERT INTO email_verifications (customer_email, token, is_verified, created_at, expires_at, verified_at) VALUES (?, ?, 1, ?, ?, NOW())");
                if ($insv) {
                    mysqli_stmt_bind_param($insv, "ssss", $new_email, $token, $now, $now);
                    mysqli_stmt_execute($insv);
                    mysqli_stmt_close($insv);
                }

                $verified = true;
                $message = 'Your email address has been changed successfully.';
            }
        }
        if ($change_stmt) {
            mysqli_stmt_close($change_stmt);
        }
    }

    if ($message === '') {
        $email = '';
        $expires_at = '';
        $is_verified = 0;

        $stmt = mysqli_prepare($con, "SELECT customer_email, expires_at, is_verified FROM email_verifications WHERE token = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $token);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $email, $expires_at, $is_verified);
            if (mysqli_stmt_fetch($stmt)) {
                if ((int)$is_verified === 1) {
                    $message = 'This email has already been verified. You can log in.';
                } elseif (strtotime($expires_at) <= time()) {
                    $message = 'This verification link has expired. Please register again or request a new verification email.';
                } else {
                    mysqli_stmt_close($stmt);
                    $upd = mysqli_prepare($con, "UPDATE email_verifications SET is_verified = 1, verified_at = NOW() WHERE token = ?");
                    if ($upd) {
                        mysqli_stmt_bind_param($upd, "s", $token);
                        mysqli_stmt_execute($upd);
                        mysqli_stmt_close($upd);
                    }

                    $verified = true;
                    $message = 'Your email has been verified. You can now log in.';
                }
            } else {
                $message = 'Invalid or unknown verification token.';
            }
            if ($stmt) {
                mysqli_stmt_close($stmt);
            }
        } else {
            $message = 'Verification failed due to a server error.';
        }
    }
}
?>

<div class="register-login-section spad">
  <div class="container">
    <div class="row">
      <div class="col-lg-6 offset-lg-3">
        <div class="register-form">
          <h2>Email Verification</h2>
          <div class="alert <?php echo $verified ? 'alert-success' : 'alert-danger'; ?>"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></div>
          <div class="switch-login" style="margin-top:12px">
            <a href="login.php" class="or-login">Go to Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include('footer.php'); ?>
</body>
</html>
