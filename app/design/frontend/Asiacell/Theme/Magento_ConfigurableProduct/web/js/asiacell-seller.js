define([
    "jquery"
], function ($) {
    'use strict';
    $.widget('mage.asiacellsellerselector', {
        options: {},
        _create: function () {
            $(document).ready(function () {
                if (!$('.asiacell_main_product').length) {
                    var intervalMain = setInterval(function(){
                        if ($('.asiacell_main_product').length) {
                            clearInterval(intervalMain);
                            $(this).find(".asiacell_main_product").prop("checked", 1);
                        }
                    }, 100);
                } else {
                    $(this).find(".asiacell_main_product").prop("checked", 1);
                }
            });
        }
    });
    return $.mage.asiacellsellerselector;
});