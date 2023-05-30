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

        getDiscountValue: function () {
            var price = 0;

            if (this.totals() && totals.getSegment('discount')) {
                price = totals.getSegment('discount').value;
            }

            return priceUtils.formatPrice(price, quote.getPriceFormat());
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
