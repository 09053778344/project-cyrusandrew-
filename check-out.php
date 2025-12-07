<?php
$active = "Checkout";
include('db.php');
include("functions.php");
include("header.php");
?>


<!-- Breadcrumb Section Begin -->
<div class="breacrumb-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="breadcrumb-text product-more">
                    <a href="index.php"><i class="fa fa-home"></i> Home</a>
                    <a href="shop.php">Shop</a>
                    <span>Check Out</span>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Breadcrumb Section End -->

<!-- Shopping Cart Section Begin -->
<section class="checkout-section spad">
    <div class="container">
        <form class="checkout-form">
            <div class="row">

                <div class="col-lg-6" <?php if (!($_SESSION['customer_email'] == 'unset')) {
                                            echo "style = 'margin: 0 auto'";
                                        } ?>>
                    <div class="checkout-content">
                        <a href="shop.php" class="content-btn">Continue Shopping</a>
                    </div>
                    <div class="place-order">
                        <h4>Your Order</h4>
                        <div class="order-total">
                            <ul class="order-table">
                                <li>Products <span>Total</span></li>
                                <?php checkoutProds(); ?>

                                <li class="fw-normal">Subtotal <span><?php total_price(); ?></span></li>
                                <li class="total-price">Total <span><?php total_price(); ?></span></li>
                            </ul>
                        </div>
                        <div class="form-group" style="margin-top:15px;">
                            <label for="order_notes">Order Notes</label>
                            <textarea id="order_notes" name="order_notes" class="form-control" rows="3" placeholder="Notes about your order, e.g. special instructions."></textarea>
                        </div>
                        <div class="order-btn">
                                <a href="paystack-init.php" id="placeOrderBtn" class="site-btn place-btn">Place Order</a>
                        </div>

                        
                    </div>
                </div>
        </form>
    </div>
</section>
<!-- Shopping Cart Section End -->


<?php
include('footer.php');
?>

<script>
(function(){
  var btn = document.getElementById('placeOrderBtn');
  if (!btn) return;
  btn.addEventListener('click', function(e){
    e.preventDefault();
    var notesEl = document.getElementById('order_notes');
    var notes = notesEl ? notesEl.value : '';
    var url = this.getAttribute('href');
    var sep = url.indexOf('?') === -1 ? '?' : '&';
    window.location.href = url + sep + 'notes=' + encodeURIComponent(notes);
  });
})();
</script>

</body>

</html>


<?php ?>
?>