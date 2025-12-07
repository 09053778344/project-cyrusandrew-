<?php 

    $emal = $_SESSION['customer_email'];
    $query = "select * from customer where customer_email = '$emal'";

    $run_query = mysqli_query($con,$query);

    $row_query = mysqli_fetch_array($run_query);

    $cname = $row_query['customer_name'];
    $cimage = $row_query['customer_image'];

    // Optional email verification status notice
    $email_not_verified = false;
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
            if ((int)$isv !== 1) {
                $email_not_verified = true;
            }
        }
        mysqli_stmt_close($ver_stmt);
    }
?>


<div class="card">
        <img class="card-img-top" src="img/customer/<?php echo $cimage ?>" alt="<?php echo $cname ?>" style="width:100%">
        <h4 style="text-align: center;padding:15px 0">
        <?php echo $cname ?>
        </h4>

        <?php if ($email_not_verified): ?>
            <div class="alert alert-warning" style="margin:0 15px 10px 15px; padding:8px 12px; font-size:0.9rem;">
                Email not verified. Some features may be limited.
            </div>
        <?php endif; ?>

        <div class="card-body" style="border-top:0.2px solid #e9e9e9 ;">

            <ul class="list-group">
                <li class="list-group-item" <?php if (isset($_GET['orders'])) {
                                              echo  "style = 'background-color:#fe4231'";
                                            } ?>>

                    <a href="account.php?orders">

                        <i class="fa fa-list"></i> My Orders

                    </a>

                </li>

                <li class="list-group-item" <?php if (isset($_GET['details'])) {
                                                echo  "style = 'background-color:#fe4231'";
                                            } ?>>

                    <a href="account.php?details">

                        <i class="fa fa-bolt"></i> My Details

                    </a>

                </li>
                <!-- <li class="list-group-item">

                    <a href="account.php?details&edit=1">

                        <i class="fa fa-lock"></i> Change Password / Edit Details

                    </a>

                </li>
                 -->
            </ul>

        </div>
    </div>