define([
    'jquery',
    'mage/url',
    'ko',
    'uiComponent',
    'Magento_Checkout/js/model/step-navigator'
], function ($,urlBuilder, ko, Component, stepNavigator) {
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

            let bankEmail = $('#opt-banks-list option:selected').data('email');
            if($('#al_qula').is(":checked") && bankEmail != null){
                var bankData = { bank_email: bankEmail };
                $.ajax({
                    url: urlBuilder.build('customcheckout/index/bankemail'),
                    type: 'POST',
                    data: { bankData: bankData },
                    success: function(response) {
                        console.log("Email is set");
                    }
                });
            }

            $('.payment-method._active').find('.action.primary.checkout:not(:disabled)').trigger('click');
        }
    });
});
