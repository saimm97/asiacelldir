require([
    "jquery",
    "owl-carousel",
    "accordion"
], function ($) {
    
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
