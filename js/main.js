'use strict';

(function ($) {

    // Screen Pre Loader
    // $(window).on('load', function () {
    //     $(".load").fadeOut();
    //     $("#preload").delay(100).fadeOut("slow");
    // });

    // Background Image Set

    // $('.set-bg').each(function () {
    //     var bg = $(this).data('setbg');
    //     $(this).css('background-image', 'url(' + bg + ')');
    // });
    $('.set-bg').not('.single-hero-items').each(function () {
    var bg = $(this).data('setbg');
    if (bg) {
        $(this).css('background-image', 'url(' + bg + ')');
    }
});

    //	Mobile Navigation    

    $(".mobile-menu").slicknav({
        prependTo: '#mobile-menu-wrap',
        allowParentLinks: true,
        label: ''
    });


    //Main Here Slider

    $(".hero-items").owlCarousel({
        loop: true,
        margin: 0,
        nav: true,
        items: 1,
        dots: false,
        animateOut: 'fadeOut',
        animateIn: 'fadeIn',
        navText: ['<i class="ti-angle-left"></i>', '<i class="ti-angle-right"></i>'],
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true,
    });


    //Product Images Slider

    $(".product-slider").owlCarousel({
        loop: true,
        margin: 25,
        nav: true,
        items: 4,
        dots: true,
        navText: ['<i class="ti-angle-left"></i>', '<i class="ti-angle-right"></i>'],
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true,
        responsive: {
            0: {
                items: 1,
            },
            576: {
                items: 2,
            },
            992: {
                items: 2,
            },
            1200: {
                items: 3,
            }
        }
    });

    //    Product Details image Slider

    $(".ps-slider").owlCarousel({
        loop: false,
        margin: 10,
        nav: true,
        items: 3,
        dots: false,
        navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
        smartSpeed: 1200,
        autoHeight: false,
        autoplay: true,
    });


    //  Size Selector Radio Btn

    $(".fw-size-choose .sc-item label, .pd-size-choose .sc-item label").on('click', function () {
        $(".fw-size-choose .sc-item label, .pd-size-choose .sc-item label").removeClass('active');
        $(this).addClass('active');
    });


	//  Product Details Images Show  Zoom

        $('.product-thumbs-track .pt').on('click', function () {
        $('.product-thumbs-track .pt').removeClass('active');
        $(this).addClass('active');
        var imgurl = $(this).data('imgbigurl');
        var bigImg = $('.product-big-img').attr('src');
        if (imgurl != bigImg) {
            $('.product-big-img').attr({ src: imgurl });
            $('.zoomImg').attr({ src: imgurl });
        }
    });

    $('.product-pic-zoom').zoom();


    //	Product Quantity change
    
    var proQty = $('.pro-qty');
    proQty.prepend('<span class="dec qtybtn">-</span>');
    proQty.append('<span class="inc qtybtn">+</span>');
    proQty.on('click', '.qtybtn', function () {
        var $button = $(this);
        var oldValue = $button.parent().find('input').val();
        if ($button.hasClass('inc')) {
            var newVal = parseFloat(oldValue) + 1;
        } else {
            // Don't allow decrementing below zero
            if (oldValue > 1) {
                var newVal = parseFloat(oldValue) - 1;
            } else {
                newVal = 1;
            }
        }
        var $input = $button.parent().find('input');
        $input.val(newVal);
        // Recalculate totals for this row and overall cart
        recalcRow($button.closest('tr'));
        recalcCartTotals();
    });

    // Recalculate on manual input as well
    $(document).on('input', '.pro-qty input', function () {
        var $inp = $(this);
        var v = parseInt($inp.val(), 10);
        if (isNaN(v) || v < 1) v = 1;
        $inp.val(v);
        recalcRow($inp.closest('tr'));
        recalcCartTotals();
    });

    function parsePrice(text) {
        // Extract numeric part (supports decimals)
        var num = (text || '').toString().replace(/[^0-9.]/g, '');
        var f = parseFloat(num);
        return isNaN(f) ? 0 : f;
    }

    function formatPrice(val) {
        return '₦ ' + (Math.round((val + Number.EPSILON) * 100) / 100).toFixed(2);
    }

    function recalcRow($row) {
        if (!$row || !$row.length) return 0;
        var unit = parsePrice($row.find('.p-price').text());
        var qty = parseInt($row.find('.pro-qty input').val(), 10) || 1;
        var line = unit * qty;
        $row.find('.total-price').text(formatPrice(line));
        return line;
    }

    function recalcCartTotals() {
        var sum = 0;
        $('.cart-table table tbody tr').each(function () {
            // Ensure each row line total is consistent
            sum += recalcRow($(this));
        });
        // Update subtotal and total in the checkout box if present
        var $subtotal = $('.proceed-checkout .subtotal span');
        var $total = $('.proceed-checkout .cart-total span');
        if ($subtotal.length) $subtotal.text(formatPrice(sum));
        if ($total.length) $total.text(formatPrice(sum));
    }

    // Initial calculation on page load (in case server values are out of sync)
    $(function(){
        recalcCartTotals();
    });

})(jQuery);


