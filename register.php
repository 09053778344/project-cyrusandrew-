<?php

$active = "Register";
include("db.php");
include("functions.php");
include('header.php');
?>

<!-- Breadcrumb removed on register page -->

<!-- Register Section Begin -->
<div class="register-login-section spad">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6 offset-lg-3">
                <div class="register-form">
                    <h2>Register</h2>
                    <?php
                    if (empty($_SESSION['csrf_token'])) {
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    }
                    if (isset($_SESSION['flash_error'])) {
                        echo "<div class='alert alert-danger'>" . $_SESSION['flash_error'] . "</div>";
                        unset($_SESSION['flash_error']);
                    }
                    if (isset($_SESSION['flash_success'])) {
                        echo "<div class='alert alert-success'>" . $_SESSION['flash_success'] . "</div>";
                        unset($_SESSION['flash_success']);
                    }
                    ?>
                    <form action="register.php" method="post" enctype="multipart/form-data" id="logform">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="row">
                            <div class="group-input col-md-6">
                                <label for="username">Username</label>
                                <input type="text" id="username" name="name" required maxlength="50" autocomplete="name">
                                <div style="font-size: 0.9rem; color: #666; margin-top: 6px;">
                                    Username can include only letters, numbers, and underscores (no spaces or symbols).
                                </div>
                                <div id="nameerr" style="margin:20px 0"></div>

                            </div>
                            <div class="group-input col-md-6">
                                <label for="con">Contact *</label>
                                <input type="tel" id="con" name="contact" required pattern="^[0-9]{11}$" maxlength="11" autocomplete="tel">
                                <div id="conerr" style="margin:20px 0"></div>
                            </div>
                        </div>
                        <div class="group-input">
                            <label for="email">Email *</label>
                            <input type="email" id="eemail" name="cemail" required autocomplete="email">
                            <div id="eerr" style="margin:20px 0"></div>
                        </div>
                        <div class="group-input">
                            <label for="pass">Password *</label>
                            <input type="password" id="pass" name="password" required minlength="6" maxlength="64" autocomplete="new-password">
                            <div id="passChecklist" style="font-size: 0.9rem; color: #666; margin-top: 8px; line-height: 1.6;">
                                <div id="rule-length"><i class="fa fa-times" style="color:#d93025"></i> 6–64 characters</div>
                                <div id="rule-upper"><i class="fa fa-times" style="color:#d93025"></i> At least one uppercase letter</div>
                                <div id="rule-lower"><i class="fa fa-times" style="color:#d93025"></i> At least one lowercase letter</div>
                                <div id="rule-digit"><i class="fa fa-times" style="color:#d93025"></i> At least one number</div>
                                <div id="rule-special"><i class="fa fa-times" style="color:#d93025"></i> At least one special character</div>
                            </div>
                            <div id="passerr" style="margin:12px 0"></div>
                        </div>
                        <div class="group-input">
                            <label for="cpass">Confirm Password *</label>
                            <input type="password" id="cpass" name="confirm_password" required maxlength="64" autocomplete="new-password">
                            <div id="cpasserr" style="margin:12px 0"></div>
                        </div>
                        <div class="group-input gi-check">
                            <div class="gi-more">
                                <label for="show-pass-reg">
                                    <input type="checkbox" id="show-pass-reg"> Show Passwords
                                    <span class="checkmark"></span>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="site-btn register-btn" name="register">REGISTER</button>
                    </form>
                    <div class="switch-login">
                        <a href="login.php" class="or-login">Or Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Register Form Section End -->

<?php
include('footer.php');
?>

<script>
    $("#logform").submit(function(event) {
        var name = $('#username').val();
        var email = $('#eemail').val();
        var con = $('#con').val();
        var pass = $('#pass').val();
        var cpass = $('#cpass').val();
        

        var letters = /^[A-Za-z0-9_]+$/;
        var em = /\S+@\S+\.\S+/;
        var numbers = /^[0-9]{11}$/;

        var hasError = false;

        if (name.length > 50) {
            $("#nameerr").html("<span class='alert alert-danger'>Username must be 50 characters or fewer</span>");
            hasError = true;
        } else if (!name.match(letters)) {
            $("#nameerr").html("<span class='alert alert-danger'>Enter Valid Username (letters, numbers, and underscores only)</span>");
            hasError = true;
        } else { $("#nameerr").html(""); }

        if (!con.match(numbers)) {
            $("#conerr").html("<span class='alert alert-danger'>Enter Valid Contact (11 Digit)</span>");
            hasError = true;
        } else { $("#conerr").html(""); }

        if (!email.match(em)) {
            $("#eerr").html("<span class='alert alert-danger'>Enter Valid Email</span>");
            hasError = true;
        } else { $("#eerr").html(""); }

        var strongPass = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{6,64}$/;
        if (!strongPass.test(pass)) {
            $("#passerr").html("<span style='color:#d93025'>Password must be 6–64 characters and include upper, lower, number, and special character</span>");
            hasError = true;
        } else { $("#passerr").html(""); }

        if (pass !== cpass) {
            $("#cpasserr").html("<span class='alert alert-danger'>Passwords do not match</span>");
            hasError = true;
        } else { $("#cpasserr").html(""); }

        

        if (hasError) {
            event.preventDefault();
        }
    });

    (function(){
        function setRule(el, ok){
            var icon = $(el).find('i');
            if(ok){ icon.removeClass('fa-times').addClass('fa-check').css('color','green'); }
            else { icon.removeClass('fa-check').addClass('fa-times').css('color','#d93025'); }
        }
        $('#pass').on('input', function(){
            var v = $(this).val();
            setRule('#rule-length', v.length >= 6 && v.length <= 64);
            setRule('#rule-upper', /[A-Z]/.test(v));
            setRule('#rule-lower', /[a-z]/.test(v));
            setRule('#rule-digit', /\d/.test(v));
            setRule('#rule-special', /[^A-Za-z0-9]/.test(v));
        });
        var chk = document.getElementById('show-pass-reg');
        var p1 = document.getElementById('pass');
        var p2 = document.getElementById('cpass');
        if (chk && p1 && p2) {
            chk.addEventListener('change', function(){
                var t = this.checked ? 'text' : 'password';
                p1.type = t; p2.type = t;
            });
        }
    })();
</script>

</body>

</html>

<?php

if (isset($_POST['register'])) {
    // CSRF check
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['flash_error'] = 'Invalid form submission. Please try again.';
        echo "<script>window.location='register.php';</script>";
        exit();
    }
    // Basic sanitization
    $c_name = mysqli_real_escape_string($con, $_POST['name']);
    $c_email = mysqli_real_escape_string($con, $_POST['cemail']);
    $c_address = '';
    $c_pass = mysqli_real_escape_string($con, $_POST['password']);
    $c_pass_confirm = isset($_POST['confirm_password']) ? mysqli_real_escape_string($con, $_POST['confirm_password']) : '';
    $c_contact = mysqli_real_escape_string($con, $_POST['contact']);

    // Server-side validation
    if (!filter_var($c_email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_error'] = 'Invalid email format';
        echo "<script>window.location='register.php';</script>";
        exit();
    }

    if (strtolower($c_email) === 'youremailaddress@gmail.com') {
        $_SESSION['flash_error'] = 'Invalid email. Please use your own email address, not the shop email.';
        echo "<script>window.location='register.php';</script>";
        exit();
    }

    if (!preg_match('/^[0-9]{11}$/', $c_contact)) {
        $_SESSION['flash_error'] = 'Contact must be 11 digits';
        echo "<script>window.location='register.php';</script>";
        exit();
    }

    // Stronger password policy: 6–10 chars, upper, lower, digit, special
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{6,64}$/', $c_pass)) {
        $_SESSION['flash_error'] = 'Password must be 6–64 characters and include upper, lower, number, and special character';
        echo "<script>window.location='register.php';</script>";
        exit();
    }

    if ($c_pass !== $c_pass_confirm) {
        $_SESSION['flash_error'] = 'Passwords do not match';
        echo "<script>window.location='register.php';</script>";
        exit();
    }

    // Validate username: letters, numbers, underscores only
    if (!preg_match('/^[A-Za-z0-9_]+$/', $c_name)) {
        $_SESSION['flash_error'] = 'Username can only contain letters, numbers, and underscores';
        echo "<script>window.location='register.php';</script>";
        exit();
    }

    // Username max length 50
    if (mb_strlen($c_name) > 50) {
        $_SESSION['flash_error'] = 'Username must be 50 characters or fewer';
        echo "<script>window.location='register.php';</script>";
        exit();
    }

    // Check if email already exists (prepared)
    $check_stmt = mysqli_prepare($con, "SELECT 1 FROM customer WHERE customer_email = ? LIMIT 1");
    mysqli_stmt_bind_param($check_stmt, "s", $c_email);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        echo "<script>alert('Email already registered. Please login or use another email.');</script>";
        echo "<script>window.open('login.php','_self');</script>";
        exit();
    }
    mysqli_stmt_close($check_stmt);

    // Check if username already exists (prepared)
    $uname_stmt = mysqli_prepare($con, "SELECT 1 FROM customer WHERE customer_name = ? LIMIT 1");
    if ($uname_stmt) {
        mysqli_stmt_bind_param($uname_stmt, "s", $c_name);
        mysqli_stmt_execute($uname_stmt);
        mysqli_stmt_store_result($uname_stmt);
        if (mysqli_stmt_num_rows($uname_stmt) > 0) {
            $_SESSION['flash_error'] = 'Username already taken. Please choose another username.';
            mysqli_stmt_close($uname_stmt);
            echo "<script>window.location='register.php';</script>";
            exit();
        }
        mysqli_stmt_close($uname_stmt);
    }

    $c_ip_str = getRealIpUser();
    $c_ip_long = ip2long($c_ip_str);
    if ($c_ip_long === false) { $c_ip_long = 0; }

    // No profile image at registration; set empty image
    $fileName = '';
    // Hash password before storing
    $hashed_pass = password_hash($c_pass, PASSWORD_DEFAULT);
    // Insert customer with prepared statement
    $inserted = false;
    $ins_stmt = mysqli_prepare($con, "INSERT INTO customer (customer_name, customer_email, customer_pass, customer_address, customer_contact, customer_image, customer_ip) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($ins_stmt) {
        mysqli_stmt_bind_param($ins_stmt, "ssssssi", $c_name, $c_email, $hashed_pass, $c_address, $c_contact, $fileName, $c_ip_long);
        $inserted = mysqli_stmt_execute($ins_stmt);
        mysqli_stmt_close($ins_stmt);
    }

    if (!$inserted) {
        $_SESSION['flash_error'] = 'Failed to register account. Please try again.';
        echo "<script>window.location='register.php';</script>";
        exit();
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

    // Generate verification token
    $verify_token = bin2hex(random_bytes(32));
    $now = date('Y-m-d H:i:s');
    $expires = date('Y-m-d H:i:s', time() + 20 * 60); // 20 minutes

    // Remove any existing tokens for this email
    $del_stmt = mysqli_prepare($con, "DELETE FROM email_verifications WHERE customer_email = ?");
    if ($del_stmt) {
        mysqli_stmt_bind_param($del_stmt, "s", $c_email);
        mysqli_stmt_execute($del_stmt);
        mysqli_stmt_close($del_stmt);
    }

    // Insert new verification token
    $ver_stmt = mysqli_prepare($con, "INSERT INTO email_verifications (customer_email, token, is_verified, created_at, expires_at) VALUES (?, ?, 0, ?, ?)");
    if ($ver_stmt) {
        mysqli_stmt_bind_param($ver_stmt, "ssss", $c_email, $verify_token, $now, $expires);
        mysqli_stmt_execute($ver_stmt);
        mysqli_stmt_close($ver_stmt);
    }

    // Build verification link
    $verify_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify-email.php?token=" . urlencode($verify_token);

    // Prepare log line
    $log_line = '[' . date('c') . "] Email verification for {$c_email}: {$verify_link}\n";
    $phpmailer_sent = false;

    // Load PHPMailer if available
    $vendorAutoload = __DIR__ . '/vendor/autoload.php';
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

            $mail->setFrom('@gmail.com', 'Store');
            $mail->addAddress($c_email);

            $mail->Subject = 'Verify your email address';
            $body  = "Hello " . $c_name . ",\n\n";
            $body .= "Thank you for creating an account. Please verify your email address by clicking the link below (or copy-paste it into your browser):\n";
            $body .= $verify_link . "\n\n";
            $body .= "This link will expire in 30 Minutes. If you did not create this account, you can ignore this email.\n";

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

    $_SESSION['flash_success'] = 'Registration successful! Please check your email to verify your account before logging in.';
    echo "<script>window.location='login.php';</script>";
    exit();
}
?>