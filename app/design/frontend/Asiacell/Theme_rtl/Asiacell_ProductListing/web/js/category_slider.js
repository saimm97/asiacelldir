require(["jquery", "owl-carousel"], function ($) {
    jQuery(document).ready(function() {
        var categoryCount = jQuery('.scroll-content.categorycustombox').children().length;
        var brandCount = jQuery('.scroll-content.brandcustombox').children().length;

        jQuery('.scroll-content.categorycustombox').owlCarousel({
            loop:false,
            margin:10,
            nav:false,
            dots:false,
            autoplay:false,
            rtl: true,
            touchDrag: false,
            mouseDrag: false,
            autoplayHoverPause:false,
            responsive:{
                0:{
                    items:2,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                768:{
                    items:3,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                1000:{
                    items:categoryCount,
                    touchDrag: false,
                    mouseDrag: false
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
            autoplayHoverPause:false,
            responsive:{
                0:{
                    items:2,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                786:{
                    items:3,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                1000:{
                    items:brandCount,
                    touchDrag: false,
                    mouseDrag: false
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
            autoplayHoverPause:false,
            responsive:{
                0:{
                    items:2,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                786:{
                    items:3,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                1000:{
                    items:10,
                    touchDrag: false,
                    mouseDrag: false
                }
            }
        });

        jQuery('.homeappliancescustombox').owlCarousel({
            loop:false,
            margin:10,
            nav:false,
            dots:false,
            autoplay:false,
            touchDrag: false,
            mouseDrag: false,
            autoplayHoverPause:false,
            responsive:{
                0:{
                    items:2,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                786:{
                    items:3,
                    touchDrag: true,
                    mouseDrag: true,
                    nav: true
                },
                1000:{
                    items:10,
                    touchDrag: false,
                    mouseDrag: false
                }
            }
        });

        jQuery(document).ready(function() {
            setTimeout(function() {
                jQuery('.catalog-category-view .owl-carousel').trigger('refresh.owl.carousel');
            }, 200);
        });
    });
});
