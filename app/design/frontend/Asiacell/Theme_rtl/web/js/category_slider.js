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
                items:7,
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
                items:10,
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
    
    $(document).ready(function($){
        setTimeout(function(){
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
                        items:7,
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
                        items:10,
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
        }, 3000);
    });
});
