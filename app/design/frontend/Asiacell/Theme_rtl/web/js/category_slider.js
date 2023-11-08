require([
    "jquery",
    "owl-carousel"
], function ($) {
    jQuery('.scroll-content.categorycustombox').owlCarousel({
        loop:false,
        margin:10,
        nav:false,
        dots:false,
        autoplay:false,
        rtl: true,
        touchDrag: false,
        mouseDrag: false,
        autoplayHoverPause:true,
        responsive:{
            0:{
                items:3
            },
            786:{
                items:4
            },
            1000:{
                items:7
            }
        }
    });

    jQuery('.scroll-content.brandcustombox').owlCarousel({
        loop:false,
        margin:10,
        nav:false,
        dots:false,
        autoplay:false,
        rtl: true,
        touchDrag: false,
        mouseDrag: false,
        autoplayHoverPause:true,
        responsive:{
            0:{
                items:3
            },
            786:{
                items:4
            },
            1000:{
                items:10
            }
        }
    });

    jQuery('.scroll-content.brandcustombox.supermarketcustombox').owlCarousel({
        loop:false,
        margin:10,
        nav:false,
        dots:false,
        autoplay:false,
        rtl: true,
        touchDrag: false,
        mouseDrag: false,
        autoplayHoverPause:true,
        responsive:{
            0:{
                items:3
            },
            786:{
                items:4
            },
            1000:{
                items:10
            }
        }
    });
});
