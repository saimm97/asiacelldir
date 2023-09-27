/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'jquery',
    'Magento_Checkout/js/view/summary/abstract-total',
    'Magento_Checkout/js/model/quote'
], function ($, Component, quote) {
    'use strict';
    
    return Component.extend({
        defaults: {
            template: 'Magento_Checkout/summary/grand-total'
        },

        /**
         * @return {*}
         */
        isDisplayed: function () {
            return this.isFullMode();
        },

        /**
         * Get pure value.
         */
        getPureValue: function () {
            var totals = quote.getTotals()();
            /*var quoteItemData = window.checkoutConfig.quoteItemData;
            var isSimProduct = false;
            $.each(quoteItemData, function(index, v) {
                $.each(v.options, function(m, n) {
                    if (m == 'selected_number') {
                        if (n.label === 'Number' && n.value != '') {
                            isSimProduct = true;
                        }
                    }
                });
            });*/

            if (totals) {
                return totals['grand_total'];
                /*if (isSimProduct) {
                    return totals['subtotal_with_discount'];
                } else {
                    return totals['grand_total'];
                }*/
            }

            /*if (isSimProduct) {
                return quote['subtotal_with_discount'];
            } else {
                return quote['grand_total'];
            }*/
            return quote['grand_total'];
        },

        /**
         * @return {*|String}
         */
        getValue: function () {
            return this.getFormattedPrice(this.getPureValue());
        }
    });
});
