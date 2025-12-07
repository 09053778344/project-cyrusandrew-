<?php
$active = "Details";

if (isset($_GET['details'])) {

    $emal = $_SESSION['customer_email'];
    $email_verified = null;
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

    $ver_stmt = mysqli_prepare($con, "SELECT is_verified FROM email_verifications WHERE customer_email = ? ORDER BY id DESC LIMIT 1");
    if ($ver_stmt) {
        mysqli_stmt_bind_param($ver_stmt, "s", $emal);
        mysqli_stmt_execute($ver_stmt);
        mysqli_stmt_bind_result($ver_stmt, $isv);
        if (mysqli_stmt_fetch($ver_stmt)) {
            $email_verified = ((int)$isv === 1);
        }
        mysqli_stmt_close($ver_stmt);
    }

    // Resend verification email request
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_verification'])) {
        if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            echo "<script>alert('Invalid session token, please try again.');window.location='account.php?details';</script>";
            exit;
        }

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

        $verify_token = bin2hex(random_bytes(32));
        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + 60 * 60 * 24);

        $del_stmt = mysqli_prepare($con, "DELETE FROM email_verifications WHERE customer_email = ?");
        if ($del_stmt) {
            mysqli_stmt_bind_param($del_stmt, "s", $emal);
            mysqli_stmt_execute($del_stmt);
            mysqli_stmt_close($del_stmt);
        }

        $ver_stmt2 = mysqli_prepare($con, "INSERT INTO email_verifications (customer_email, token, is_verified, created_at, expires_at) VALUES (?, ?, 0, ?, ?)");
        if ($ver_stmt2) {
            mysqli_stmt_bind_param($ver_stmt2, "ssss", $emal, $verify_token, $now, $expires);
            mysqli_stmt_execute($ver_stmt2);
            mysqli_stmt_close($ver_stmt2);
        }

        $verify_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify-email.php?token=" . urlencode($verify_token);

        // Try to load PHPMailer and send email, else log to debug.log
        $log_line = '[' . date('c') . "] Email verification resend for {$emal}: {$verify_link}\n";
        $phpmailer_sent = false;

        $vendorAutoload = __DIR__ . '/vendor/autoload.php';
        if (file_exists($vendorAutoload)) {
            require_once $vendorAutoload;
        }

        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'youremailaddress@gmail.com';
                $mail->Password   = '';
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('youremailaddress@gmail.com', 'Anna Store');
                $mail->addAddress($emal);

                $mail->Subject = 'Verify your email address';
                $body  = "Hello,\n\n";
                $body .= "Please verify your email address by clicking the link below (or copy-paste it into your browser):\n";
                $body .= $verify_link . "\n\n";
                $body .= "This link will expire in 24 hours.\n";
                $mail->Body = $body;
                $mail->send();
                $phpmailer_sent = true;
            } catch (Exception $e) {
                // fall back to debug.log
            }
        }

        if (!$phpmailer_sent) {
            @file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'debug.log', $log_line, FILE_APPEND);
        }

        echo "<script>alert('Verification email sent. Please check your inbox.');window.location='account.php?details';</script>";
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_details'])) {
        if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            echo "<script>alert('Invalid session token, please try again.');window.location='account.php?details&edit=1';</script>";
            exit;
        }

        $new_name = mysqli_real_escape_string($con, $_POST['customer_name']);
        $new_email = mysqli_real_escape_string($con, $_POST['customer_email']);
        $new_contact = mysqli_real_escape_string($con, $_POST['customer_contact']);
        $new_address = mysqli_real_escape_string($con, $_POST['customer_address']);

        $email_changed = ($new_email !== $emal);

        // Fetch current user id and password
        $curRes = mysqli_query($con, "SELECT customer_id, customer_pass, customer_image FROM customer WHERE customer_email = '$emal' LIMIT 1");
        $curRow = $curRes ? mysqli_fetch_assoc($curRes) : null;
        if (!$curRow) {
            echo "<script>alert('Account not found.');window.location='account.php?details';</script>";
            exit;
        }
        $current_id = (int)$curRow['customer_id'];
        $current_pass = $curRow['customer_pass'];
        $current_image = $curRow['customer_image'];

        // Unique email check (allow keeping same email)
        if ($email_changed) {
            $emailCheck = mysqli_query($con, "SELECT 1 FROM customer WHERE customer_email = '$new_email' AND customer_id <> $current_id LIMIT 1");
            if ($emailCheck && mysqli_num_rows($emailCheck) > 0) {
                echo "<script>alert('Email already in use by another account.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
        }

        // Username validation and uniqueness (match register.php rules: letters, numbers, underscores; max 50)
        if (mb_strlen($new_name) > 50) {
            echo "<script>alert('Username must be 50 characters or fewer.');window.location='account.php?details&edit=1';</script>";
            exit;
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $new_name)) {
            echo "<script>alert('Username can only contain letters, numbers, and underscores.');window.location='account.php?details&edit=1';</script>";
            exit;
        }
        $unameCheck = mysqli_query($con, "SELECT 1 FROM customer WHERE customer_name = '$new_name' AND customer_id <> $current_id LIMIT 1");
        if ($unameCheck && mysqli_num_rows($unameCheck) > 0) {
            echo "<script>alert('Username already in use by another account.');window.location='account.php?details&edit=1';</script>";
            exit;
        }

        // Contact number validation (match register.php: 11 digits)
        if (!preg_match('/^[0-9]{11}$/', $new_contact)) {
            echo "<script>alert('Contact must be 11 digits.');window.location='account.php?details&edit=1';</script>";
            exit;
        }

        // Optional password change
        $setParts = [
            "customer_name='$new_name'",
            "customer_contact='$new_contact'",
            "customer_address='$new_address'"
        ];

        $cur_pass_in = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new_pass_in = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $conf_pass_in = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        if ($cur_pass_in !== '' || $new_pass_in !== '' || $conf_pass_in !== '') {
            if ($cur_pass_in === '' || $new_pass_in === '' || $conf_pass_in === '') {
                echo "<script>alert('Please fill current, new and confirm password fields.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
            // Accept current password if it matches hash OR legacy plaintext (will be upgraded on save)
            $current_ok = password_verify($cur_pass_in, $current_pass);
            if (!$current_ok && $cur_pass_in !== $current_pass) {
                echo "<script>alert('Current password is incorrect.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
            if ($new_pass_in !== $conf_pass_in) {
                echo "<script>alert('New password and confirmation do not match.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
            // Enforce strong password: 6–10 chars, upper, lower, digit, special
            if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[^A-Za-z0-9]).{6,10}$/', $new_pass_in)) {
                echo "<script>alert('New password must be 6–10 characters and include upper, lower, number, and special character.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
            $new_pass_sql = password_hash($new_pass_in, PASSWORD_DEFAULT);
            $setParts[] = "customer_pass='" . mysqli_real_escape_string($con, $new_pass_sql) . "'";
        }

        // Optional profile image upload
        if (isset($_FILES['customer_image']) && is_uploaded_file($_FILES['customer_image']['tmp_name'])) {
            $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
            $mime = $finfo ? finfo_file($finfo, $_FILES['customer_image']['tmp_name']) : '';
            if ($finfo) { finfo_close($finfo); }
            $allowed = ['image/jpeg','image/png'];
            if (!in_array($mime, $allowed)) {
                echo "<script>alert('Only JPG or PNG images are allowed.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
            if ($_FILES['customer_image']['size'] > 2 * 1024 * 1024) {
                echo "<script>alert('Image must be 2MB or smaller.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
            $dir = 'img/customer/';
            $safeName = time() . '_' . basename($_FILES['customer_image']['name']);
            $dest = $dir . $safeName;
            if (!move_uploaded_file($_FILES['customer_image']['tmp_name'], $dest)) {
                echo "<script>alert('Failed to upload image.');window.location='account.php?details&edit=1';</script>";
                exit;
            }
            $setParts[] = "customer_image='" . mysqli_real_escape_string($con, $safeName) . "'";

            // Remove the previous profile image file (if any)
            if (!empty($current_image)) {
                $oldPath = $dir . $current_image;
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }

        $setSql = implode(',', $setParts);
        mysqli_query($con, "UPDATE customer SET $setSql WHERE customer_id=$current_id");

        // Handle email change via verification link
        if ($email_changed) {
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

            $change_token = bin2hex(random_bytes(32));
            $now = date('Y-m-d H:i:s');
            $expires = date('Y-m-d H:i:s', time() + 60 * 60);

            $delChange = mysqli_prepare($con, "DELETE FROM email_change_requests WHERE customer_id = ?");
            if ($delChange) {
                mysqli_stmt_bind_param($delChange, "i", $current_id);
                mysqli_stmt_execute($delChange);
                mysqli_stmt_close($delChange);
            }

            $insChange = mysqli_prepare($con, "INSERT INTO email_change_requests (customer_id, old_email, new_email, token, created_at, expires_at, used) VALUES (?, ?, ?, ?, ?, ?, 0)");
            if ($insChange) {
                mysqli_stmt_bind_param($insChange, "isssss", $current_id, $emal, $new_email, $change_token, $now, $expires);
                mysqli_stmt_execute($insChange);
                mysqli_stmt_close($insChange);
            }

            $verify_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify-email.php?token=" . urlencode($change_token);

            $log_line = '[' . date('c') . "] Email change for {$emal} to {$new_email}: {$verify_link}\n";
            $phpmailer_sent = false;

            $vendorAutoload = __DIR__ . '/vendor/autoload.php';
            if (file_exists($vendorAutoload)) {
                require_once $vendorAutoload;
            }

            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                try {
                    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'youremailaddress@gmail.com';
                    $mail->Password   = '';
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    $mail->setFrom('youremailaddress@gmail.com', 'Anna Store');
                    $mail->addAddress($new_email);

                    $mail->Subject = 'Confirm your new email address';
                    $body  = "Hello " . $new_name . ",\n\n";
                    $body .= "You requested to change the email address for your Anna Store account. Please confirm this new email by clicking the link below (or copy-paste it into your browser):\n";
                    $body .= $verify_link . "\n\n";
                    $body .= "This link will expire in 1 hour. If you did not request this change, you can ignore this email and your account email will remain as {$emal}.\n";

                    $mail->Body = $body;
                    $mail->send();
                    $phpmailer_sent = true;
                } catch (Exception $e) {
                    // fall back to debug.log
                }
            }

            if (!$phpmailer_sent) {
                @file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'debug.log', $log_line, FILE_APPEND);
            }

            unset($_SESSION['csrf_token']);
            echo "<script>alert('Details updated. Please check your new email to confirm the change. Your current email will stay the same until you verify.');window.location='account.php?details';</script>";
            exit;
        }

        $_SESSION['customer_email'] = $new_email;
        unset($_SESSION['csrf_token']);
        echo "<script>alert('Account details updated');window.location='account.php?details';</script>";
        exit;
    }
    $query = "select * from customer where customer_email = '$emal'";

    $run_query = mysqli_query($con,$query);

    $row_query = mysqli_fetch_array($run_query);

    $cname = $row_query['customer_name'];
    $cemail = $row_query['customer_email'];
    $ccontact = $row_query['customer_contact'];
    $cpass = $row_query['customer_pass'];
    $caddress = $row_query['customer_address'];

    if (isset($_GET['edit'])) {
        // Generate CSRF token for this form render
        if (function_exists('random_bytes')) {
            $csrf_token = bin2hex(random_bytes(32));
        } else {
            $csrf_token = bin2hex(openssl_random_pseudo_bytes(32));
        }
        $_SESSION['csrf_token'] = $csrf_token;
        if ($email_verified === true) { echo "<div class='alert alert-success' style='margin:0 0 5px 210px; padding:8px 12px; font-size:0.9rem; display:inline-block;'>Email Verified</div>"; } else { echo "<div class='alert alert-warning' style='margin:0 0 10px 210px; padding:8px 12px; font-size:0.9rem; display:inline-block;'>Email not verified</div><form method='post' style='margin:8px 0 0 0'><input type='hidden' name='csrf_token' value='".$_SESSION['csrf_token']."'><button type='submit' name='resend_verification' class='btn btn-warning btn-sm'>Resend verification email</button></form>"; }
        echo  "
        <div class='col-md-6 col-12' style='margin:0px auto'>
        <div class='bg-light text-dark' style='border:solid #e5e5e5 0.2px; padding: 20px 40px'> 
            <form method='post' enctype='multipart/form-data'>
                <input type='hidden' name='csrf_token' value='".$_SESSION['csrf_token']."'>
                <div class='form-group'>
                    <label>Name</label>
<input type='text' name='customer_name' class='form-control' value='".htmlspecialchars($cname, ENT_QUOTES)."' readonly>
                </div>
                <div class='form-group'>
                    <label>Email</label>
                    <input type='email' name='customer_email' class='form-control' value='".htmlspecialchars($cemail, ENT_QUOTES)."' required>
                    ".($email_verified === true ? "" : "<small class='text-warning' style='display:block; margin-top:6px;'>Email not verified</small>")."
                </div>
                <div class='form-group'>
                    <label>Phone</label>
                    <input type='text' name='customer_contact' class='form-control' value='".htmlspecialchars($ccontact, ENT_QUOTES)."' required>
                </div>
                <div class='form-group'>
                    <label>Address</label>
                    <textarea name='customer_address' class='form-control' rows='3'>".htmlspecialchars($caddress, ENT_QUOTES)."</textarea>
                    <small class='form-text text-muted'>Please add your address</small>
                </div>
                <div class='form-group'>
                    <label>Profile Image (JPG/PNG, max 2MB)</label>
                    <input type='file' name='customer_image' class='form-control' accept='.jpg,.jpeg,.png'>
                </div>
                
                <button type='submit' name='update_details' class='btn btn-primary'>Save Changes</button>
                <a href='account.php?details' class='btn btn-default'>Cancel</a>
            </form>
         </div>
        </div> 
            ";
    } else {
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
        if ($email_verified === true) { echo "<div class='alert alert-success' style='margin:0 0 10px 210px; padding:8px 12px; font-size:0.9rem; display:inline-block; '>Email verified</div>"; } else { echo "<div class='alert alert-warning' style='margin:0 0 10px 210px; padding:8px 12px; font-size:0.9rem; display:inline-block;'>Email not verified</div><form method='post' style='margin:8px 0 10px 0'><input type='hidden' name='csrf_token' value='".$_SESSION['csrf_token']."'><button type='submit' name='resend_verification' class='btn btn-warning btn-sm'>Resend verification email</button></form>"; }
        echo  "
        <div class='col-md-6 col-12' style='margin:0px auto'>
        <div class='bg-light text-dark' style='border:solid #e5e5e5 0.2px; padding: 10px 40px'> 
                <div class='ci-text'>
                    <span style='font-size:large;font-weight:600'>Name</span>
                    <p style='text-align:center'>".htmlspecialchars($cname)."</p>
                </div>
                <div class='ci-text'>
                    <span style='font-size:large;font-weight:600'>Email</span>
                    <p style='text-align:center'>".htmlspecialchars($cemail)."</p>
                </div>
                <div class='ci-text'>
                    <span style='font-size:large;font-weight:600'>Contact</span>
                    <p style='text-align:center'>".htmlspecialchars($ccontact)."</p>
                </div>
                <div class='ci-text'>
                    <span style='font-size:large;font-weight:600'>Address</span>
                    <p style='text-align:center'>".htmlspecialchars($caddress)."</p>
                </div>
                <div style='text-align:center; margin-top:15px'>
                    <a href='account.php?details&edit=1' class='btn btn-info'>Edit</a>
                </div>
             </div>
        </div> 
            ";
    }
}
