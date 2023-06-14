define([
    'jquery',
    'uiComponent',
    'escaper',
    'Magento_Checkout/js/model/quote',
    'Magento_Catalog/js/price-utils',
    'Magento_Checkout/js/model/totals'
], function ($, Component, escaper, quote, priceUtils, totals) {
    'use strict';

    return Component.extend({
        defaults: {
            displayArea: 'summary',
            template: 'Asiacell_Customcheckout/summary/sidebar-grand-total'
        },
        totals: quote.getTotals(),


        isDiscountVisible: function () {
            return this.getDiscountValue() != 0; //eslint-disable-line eqeqeq
        },

        getFormatedDiscountValue: function () {
            return priceUtils.formatPrice(this.getDiscountValue(), quote.getPriceFormat());
        },

        getDiscountValue: function () {
            var price = 0;

            if (this.totals() && this.totals()['discount_amount']) {
                price = parseFloat(this.totals()['discount_amount']);
            }

            return price;
        },

        getValue: function () {
            var price = 0;

            if (this.totals()) {
                price = totals.getSegment('grand_total').value;
            }

            return priceUtils.formatPrice(price, quote.getPriceFormat());
        }
    });
});
