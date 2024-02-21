define([
    'jquery'
], function($) {
    'use strict';

    return function (config) {
        $ (document).ready(function() {
            if ($(window).width() < 960) {
                $('ul[class="navigation"] li').click(function(){
                    var clicked = $(this).data('clicked', true);
                    if (clicked) {
                        $('ul[class="dropdown"]').toggle();
                    }
                });
            } else {
                $('ul[class="navigation"] li').hover(function() {
                    var isHovered = $(this).is(":hover");
                    if (isHovered) {
                        $(this).children("ul").stop().slideDown(300);
                    } else {
                        $(this).children("ul").stop().slideUp(300);
                    }
                });
            }
        });

        $(document).ready(function() {
            $('.block-search .block-title').click(function(){
                $(this).next('.block-search .block-content').show();
                $(this).next('.block-search .block-content').addClass('active');
            });
            $(document).click(function(event) {
                if ( $(event.target).closest('.block-search').length == 0) {
                     $(".block-search .block-content").hide();
                     $(".block-search .block-content").removeClass('active');
                }
            });
        });

        var loaderImage = config.loaderImage;
        //$('body').append('<div id="page_loading" class="loading-mask" data-role="loader" ><div class="loader"><img width="75" alt="Loading..." src="'+loaderImage+'"><p>Please wait...</p></div></div>');
        $(document).ready(function() {
            if (window.matchMedia("(max-width: 767px)").matches) {
                if($(".panel.header").find("#aren").length){
                    var lang_name = $(".panel.header").find("#aren").text();
                    var lang_href = $(".panel.header").find("#aren").attr("href");
                    if(!$(".nav-mobile li.switch_store_mobile").length){
                        /*$(".nav-mobile").append('<li class="level0 category-item level-top ext switch_store_mobile"><a class="level-top" href="'+lang_href+'"><span>'+lang_name+'</span></a></li>');*/
                    }
                }
                if($(".header.links .link.wishlist").length){
                    var lang_name = $(".header.links .link.wishlist a").text();
                    var lang_href = $(".header.links .link.wishlist a").attr("href");
                    if(!$(".nav-mobile li.wishlist_link").length){
                        $(".nav-mobile").append('<li class="level0 category-item level-top ext wishlist_link"><a class="level-top" href="'+lang_href+'"><span>'+lang_name+'</span></a></li>');
                    }
                }
                if($(".customer-welcome").length){
                    var lang_name = $(".authorization-link a").text();
                    var lang_href = $(".authorization-link a").attr("href");
                    if(!$(".nav-mobile li.sign_out").length){
                        $(".nav-mobile").append('<li class="level0 category-item level-top ext sign_out"><a class="level-top" href="'+lang_href+'"><span>'+lang_name+'</span></a></li>');
                    }
                }
            }
            //setTimeout(function() {$('#page_loading').remove() }, 3000);
        });
        
        $.QueryString = (function(a) {
            if (a == "") return {};
            var b = {};
            for (var i = 0; i < a.length; ++i)
            {
                var p=a[i].split('=');
                if (p.length != 2) continue;
                b[p[0]] = decodeURIComponent(p[1].replace(/\+/g, " "));
            }
            return b;
        })(window.location.search.substr(1).split('&'));

        $(document).ready(function() {
            var isPageforApp = $.QueryString['mobileApp'];
           if (isPageforApp == 'true') {
                $('.page-wrapper .page-header, .sections.nav-sections, .ordersuccesspage .actions-toolbar, .page-footer').hide();
            }
            
            $('.mobile-menu-target .collapse').click(function(){
                $(this).parent('li').toggleClass('hidden');
            });
            
        });
        var isPageforApp = $.QueryString['mobileApp'];
        if (isPageforApp == 'true') {
            $('body').addClass('mobile-app');
            $('.page-wrapper .page-header, .sections.nav-sections, .ordersuccesspage .actions-toolbar, .page-footer').hide();
        }
    }
});
