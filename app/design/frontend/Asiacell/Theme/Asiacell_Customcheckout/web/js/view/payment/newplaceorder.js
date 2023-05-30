define([
    'jquery',
    'ko',
    'uiComponent',
    'Magento_Checkout/js/model/step-navigator'
], function ($, ko, Component, stepNavigator) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Asiacell_Customcheckout/payment/newplaceorder'
        },

        isVisible: function () {

            return stepNavigator.isProcessed('shipping');
        },

        onClick: function () {
            /* if (typeof clevertap !== 'undefined') {
                clevertap.event.push("Selected Payment", {
                    "Payment title": $('.payment-method._active').find('.payment-method-title label span:last-child').text()
                });
            } */
            $('.payment-method._active').find('.action.primary.checkout:not(:disabled)').trigger('click');
        }
    });
});
