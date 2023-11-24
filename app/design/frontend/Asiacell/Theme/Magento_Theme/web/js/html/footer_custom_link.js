require([
    'jquery',
    'accordion'
], function ($) {
    'use strict';

    $(document).ready(function($){
         if (window.matchMedia("(max-width: 767px)").matches) {
                $("#footer-tabs").accordion({
                "openedState": "active",
                "collapsible": true,
                "active": [0], 
                "multipleCollapsible": true,
            });
         }
    });
});