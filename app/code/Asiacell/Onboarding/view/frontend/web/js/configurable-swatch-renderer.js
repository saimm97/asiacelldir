define(['jquery'], function ($) {
    'use strict';

    return {
        switcher: function (config, usedProductId) {
            if (config['cprices']['enable'] === "1"
                && config['fullActionName'] === 'catalog_product_view'
                && usedProductId !== undefined) {
                if ($('#upfront_price').length > 0) {
                    let upfront_price = config.cprices.upfront_price[usedProductId];
                    if (upfront_price == null) {
                        upfront_price = config.cprices.upfront_price['conf'];
                        if (upfront_price == null) {
                            upfront_price = 0;
                        }                        
                    }
                    $('#upfront_price').val(upfront_price);
                }
                if ($('#advance_price').length > 0) {
                    let advance_price = config.cprices.advance_price[usedProductId];
                    if (advance_price == null) {
                        advance_price = config.cprices.advance_price['conf'];
                        if (advance_price == null) {
                            advance_price = 0;
                        }                        
                    }
                    $('#advance_price').val(advance_price);
                }
                if ($('#deposit_price').length > 0) {
                    let deposit_price = config.cprices.deposit_price[usedProductId];
                    if (deposit_price == null) {
                        deposit_price = config.cprices.deposit_price['conf'];
                        if (deposit_price == null) {
                            deposit_price = 0;
                        }                       
                    }
                    $('#deposit_price').val(deposit_price);
                }
            }
        },
    };
});
