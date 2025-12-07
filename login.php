<?php
$active = "Login";
include("db.php");
include("functions.php");
include("header.php");
?>

<!-- Register Section Begin -->
<div class="register-login-section spad">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6 offset-lg-3">
                <div class="login-form">
                    <h2>Login</h2>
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
                    <form action="login.php" method="post" id="loginform">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="group-input">
                            <label for="username">Email or Username</label>
                            <input type="text" id="username" name="cemail" required>
                            <div id="email_error"></div>
                        </div>
                        <div class="group-input">
                            <label for="pass">Password</label>
                            <input type="password" id="pass" name="password" required>
                            <div id="password_error"></div>
                        </div>
                        <div class="group-input gi-check">
                            <div class="gi-more">
                                <label for="show-pass">
                                    <input type="checkbox" id="show-pass"> Show Password
                                    <span class="checkmark"></span>
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="site-btn login-btn" name="login">Sign In</button>
                    </form>
                    <script>
                    (function(){
                        var chk = document.getElementById('show-pass');
                        var input = document.getElementById('pass');
                        if (chk && input) {
                            chk.addEventListener('change', function(){
                                input.type = this.checked ? 'text' : 'password';
                            });
                        }
                    })();
                    </script>
                    <div class="switch-login">
                        <a href="register.php" class="or-login">Or Create Account</a>
                    </div>
                    <div class="switch-login">
                        <a href="forgot-password.php" class="or-login">Forgot your password?</a>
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

</body>

</html>

<?php

if (isset($_POST['login'])) {

    // CSRF check
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['flash_error'] = 'Invalid form submission. Please try again.';
        echo "<script>window.location='login.php';</script>";
        exit();
    }


    $identifier = $_POST['cemail'];
    $log_pass = $_POST['password'];


    

    // Fetch user by email or username using prepared statement
    $is_email = filter_var($identifier, FILTER_VALIDATE_EMAIL);
    if ($is_email) {
        $stmt = mysqli_prepare($con, "SELECT customer_email, customer_pass FROM customer WHERE customer_email = ? LIMIT 1");
    } else {
        $stmt = mysqli_prepare($con, "SELECT customer_email, customer_pass FROM customer WHERE customer_name = ? LIMIT 1");
    }
    mysqli_stmt_bind_param($stmt, "s", $identifier);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $has_user = mysqli_stmt_num_rows($stmt) === 1;
    $db_email = '';
    $hashed_password = '';
    if ($has_user) {
        mysqli_stmt_bind_result($stmt, $db_email, $hashed_password);
        mysqli_stmt_fetch($stmt);
    }
    mysqli_stmt_close($stmt);

    // If no user found => differentiate by identifier type
    if (!$has_user) {
        $_SESSION['flash_error'] = $is_email ? 'Invalid email' : 'Invalid username';
        echo "<script>window.location='login.php';</script>";
        exit();
    }

    // Verify password (with legacy plaintext support + upgrade)
    $valid_password = password_verify($log_pass, $hashed_password);
    if (!$valid_password) {
        // If legacy plaintext was stored, match directly then upgrade to hash
        if ($log_pass === $hashed_password) {
            $new_hash = password_hash($log_pass, PASSWORD_DEFAULT);
            $upd = mysqli_prepare($con, "UPDATE customer SET customer_pass = ? WHERE customer_email = ?");
            if ($upd) {
                mysqli_stmt_bind_param($upd, "ss", $new_hash, $db_email);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            }
            $valid_password = true;
        }
    }

    if (!$valid_password) {
        $_SESSION['flash_error'] = 'Invalid Email and Password';
        echo "<script>window.location='login.php';</script>";
        exit();
    }

    $get_ip = getRealIpUser();

    // Check if user has items in cart
    $c_id = $db_email; // always use canonical email for cart linkage
    $select_cart = "select * from cart where c_id = '$c_id'";
    $run_sel_cart = mysqli_query($con, $select_cart);
    $check_cart = mysqli_num_rows($run_sel_cart);

    if ($check_cart == 0) {

        $_SESSION['customer_email'] = $db_email;
        $_SESSION['login_success'] = true;
        echo  "<script>window.open('index.php','_self')</script>";
    } else {
        $_SESSION['customer_email'] = $db_email;

    
        echo  "<script>window.open('check-out.php?','_self')</script>";
    }
}

?>