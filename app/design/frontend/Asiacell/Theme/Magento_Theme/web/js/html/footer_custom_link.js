define([
    'jquery'
], function($) {
    'use strict';

    return function () {
        $(document).ready(function($){
            if (window.matchMedia("(max-width: 767px)").matches) {
                console.log("Adadadadadadadadadadadad");
                $("#footer-tabs").accordion({
                    "openedState": "active",
                    "collapsible": true,
                    "active": [0], 
                    "multipleCollapsible": true,
                });
            }
       });
    }
});