require([
    "jquery",
    "owl-carousel",
    "accordion"
], function ($) {

    /*Equalize Heights of Divs Start Here*/
    $.fn.equalizeHeights = function() {
        return this.height(Math.max.apply(this, $(this).map(function(i,e){ return $(e).height() }).get()))
    }
    /*Equalize Heights of Divs End Here*/
    $('.products-grid strong.product.name.product-item-name').equalizeHeights();
    
     $(window).scroll(function(){
        var st = $(window).scrollTop();
        var ot = $('.subcats_tab_contents').height();

        if (st >= ot) {
            $('.tabouter').addClass('fixed-header');
        }
        else {
            $('.tabouter').removeClass('fixed-header');
        }
    });

});
