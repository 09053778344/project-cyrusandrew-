<?php
session_start();
require_once('config.php');
include('db.php');

// Initialize customer_email in session if not set
if (!isset($_SESSION['customer_email'])) {
    $_SESSION['customer_email'] = 'unset';
}
?>


<!DOCTYPE html>
<html lang="en">

<meta charset="UTF-8">
<meta name="description" content="Anna's Clothing.">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Anna's || Clothing.</title>

<!-- Google Fonts Used -->
<link href="https://fonts.googleapis.com/css?family=Muli:300,400,500,600,700,800,900&display=swap" rel="stylesheet">
<link href='https://fonts.googleapis.com/css?family=Sofia' rel='stylesheet'>

<!-- Tab Icon -->

<link rel="icon" href="img/icon.svg">

<!-- Css Styles -->
<link rel='stylesheet' href='css/bootstrap.min.css' type='text/css'>
<link rel='stylesheet' href='css/font-awesome.min.css' type='text/css'>
<link rel='stylesheet' href='css/themify-icons.css' type='text/css'>
<link rel='stylesheet' href='css/elegant-icons.css' type='text/css'>
<link rel='stylesheet' href='css/owl.carousel.min.css' type='text/css'>
<link rel='stylesheet' href='css/slicknav.min.css' type='text/css'>
<link rel='stylesheet' href='css/style.css' type='text/css'>


</head>

<body>

    <!-- Page Pre Load Section-->

    <div id="preload">
        <div class="load">
        </div>
    </div>

    <!-- Header Section-->

    <header class="header-section">


        <!-- upper Bar -->


        <?php
        $avatar = null;
        if (isset($_SESSION['customer_email']) && $_SESSION['customer_email'] != 'unset') {
            $em = $_SESSION['customer_email'];
            $res = mysqli_query($con, "select customer_image from customer where customer_email = '$em' limit 1");
            if ($res && $row = mysqli_fetch_assoc($res)) {
                if (!empty($row['customer_image'])) {
                    $avatar = 'img/customer/' . $row['customer_image'];
                }
            }
        }
        ?>

<div class="nav-item">
    <div class="container">
        <!-- 1. Logo -->
        <div class="logo">
            <a href="index.php">
                <span>Anna's</span>
                <span>Clothing.</span>
            </a>
        </div>
        
        <!-- 2. Categories Dropdown (Always visible, even on mobile) -->
        <div class="nav-depart">
            <div class="depart-btn">
                <i class="ti-menu"></i>
                <span>All Categories</span>
                <ul class="depart-hover">
                    <?php getProdCat(); ?>
                </ul>
            </div>
        </div>
        
        <!-- 3. Hamburger Menu Button (for Home, Shop, Contact only) -->
        <div id="mobile-menu-wrap"></div>
        
        <!-- 4. Desktop Menu (Home, Shop, Contact) -->
        <nav class="nav-menu mobile-menu">
            <ul>
                <li class="home"><a href="index.php">Home</a></li>
                <li class="shop"><a href="shop.php">Shop</a></li>
                <li class="contact"><a href="contact.php">Contact</a></li>
            </ul>
        </nav>
    </div>
</div>









        </div>


        </div>
        <!-- Upper Bar Ends -->




        <!-- Log in or register  -->
        <div class="header-top" id="top">
            <div class="container">
                <div class="f-right">
                    <div class="user-icon">
                        <div class="login-panel">
                            <?php if ($avatar) { ?>
                                <img src="<?php echo $avatar; ?>" alt="Profile" class="avatar-img">
                            <?php } else { ?>
                                <i class="fa fa-user" style="font-size:20px"></i>
                            <?php } ?>
                        </div>
                        <div class="login-hover">
                            <div class="insidelog">


                                <?php if ($_SESSION['customer_email'] == 'unset') {
                                    echo "<a href='login.php' class='btn logbtn' style='width: 200px; height:40px'>Login</a>";
                                } else {
                                    echo "<a href='logout.php' class='btn logbtn' style='width: 200px; height:40px'>Log Out</a>";
                                } ?>


                            </div>
                            <?php if ($_SESSION['customer_email'] == 'unset') {
                                echo "<div class='insidelog'>
                                    <span class='small'>or </span><a href='register.php' class='small'>Sign up Now</a>
                                </div>";
                            } ?>
                            <?php if (!($_SESSION['customer_email'] == 'unset')) {
                                echo "
                                <div class='insidelog' style='border-top: solid 0.2px #e5e5e5;'>
                                    <a href='account.php?orders' class='btn btn-dark' style='color:white;margin:4px 0'>My Account</a>
                                </div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- log in or register ends -->





        <div class="container">
            <div class="inner-header">
                <div class="row">


                    <div class="col-md-3"></div>
                    <div class="col-md-6">
                        <form method="post">
                            <div class="input-group">
                                <input type="text" name="search" placeholder="Search our Store">
                                <button type="submit" name="submit"><i class="ti-search"></i></button>
                            </div>
                        </form>
                    </div>

                    <div class="col-md-3 text-right" style="visibility:      <?php if ($_SESSION['customer_email'] == 'unset') {
                                                                                    echo "hidden";
                                                                                } ?>">
                        <ul class="nav-right">
                            <li class="cart-icon">
                                <a href="shopping-cart.php">
                                    <i class="icon_bag_alt"></i>
                                    <span><?php items(); ?></span>
                                </a>
                                <div class="cart-hover">
                                    <div class="select-items">
                                        <table>
                                            <tbody>

                                                <?php cart_icon_prod(); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="select-total">
                                        <span>total:</span>
                                        <h5><?php total_price(); ?></h5>
                                    </div>
                                    <div class="select-button">
                                        <a href="shopping-cart.php" class="primary-btn view-card">VIEW ALL ITEMS</a>
                                        <a href="check-out.php" class="primary-btn checkout-btn">CHECK OUT</a>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>



    </header>
    <!-- Header End -->


    <?php
    if (isset($_GET['delcart'])) {


        $p_id = $_GET['delcart'];


        $query = "Delete from cart where products_id='$p_id'";

        $run_query = mysqli_query($con, $query);

        echo "<script>window.open('index.php','_self')</script>";
    }


    if (isset($_POST['submit'])) {

        $item = $_POST["search"];

        $get_product = "select * from products where product_title LIKE '%$item%' OR product_keywords LIKE '%$item%' LIMIT 0,1";

        $run_product = mysqli_query($con, $get_product);

        $count = mysqli_num_rows($run_product);

        if ($count > 0) {

            $row_product = mysqli_fetch_array($run_product);

            $products_id = $row_product['products_id'];



            echo "<script>window.open('product.php?product_id=$products_id','_self')</script>";
        } else {

            echo "
            <script>
                    bootbox.alert({
                        message: 'No product found',
                        backdrop: true
                    });
            </script>";
        }
    }
    ?>