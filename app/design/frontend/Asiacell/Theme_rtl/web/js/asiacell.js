require([
    "jquery",
    "owl-carousel",
    "accordion"
], function ($) {
    LOCALE='en-US';
    /*Equalize Heights of Divs Start Here*/
    $.fn.equalizeHeights = function() {
        return this.height(Math.max.apply(this, $(this).map(function(i,e){ return $(e).height() }).get()))
    }
    /*Equalize Heights of Divs End Here*/
    $('.products-grid strong.product.name.product-item-name').equalizeHeights();

});
