define([
    'Magento_Checkout/js/view/summary/abstract-total',
    'ko',
    'jquery',
    'mage/url',
    'Magento_Checkout/js/model/quote'
], function (Component, ko, $, url, quote) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Asiacell_Customcheckout/summary/custom-total'
        },
        selectedPaymentMethod: ko.observable(false),

        initialize: function () {
            this._super();

            var self = this;
            quote.paymentMethod.subscribe(function(paymentMethod) {
                console.log(paymentMethod);
            if (paymentMethod.method) {
                if (paymentMethod.method == 'cashondelivery') {
                    $('.billing-address-same-as-shipping-block').css('display', 'none');
                    $('.checkout-billing-address .action-edit-address').css('display', 'none');
                }else{
                    $('.billing-address-same-as-shipping-block').css('display', 'block');
                    $('.action-edit-address').css('display', 'block');
                }
            }
                self.selectedPaymentMethod(paymentMethod.method);
                $('#update-custom-total').trigger('click');
            }, null, 'change');

            return this;
        },

        getCustomTotal: function () {
            var self = this;
            var postData = [];
            postData.push({
                name: 'form_key',
                value: window.checkoutConfig.formKey
            });
            postData.push({
                name: 'payment_method',
                value: self.selectedPaymentMethod
            });
            $.ajax({
                url: url.build('customcheckout/index/customtotal'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    console.log(data);
                    if (data.success && typeof data.message == 'object') {
                        var result = data.message;
                        console.log('paynow_amount');
                        $('.pay-now .amount .price').text(self.getFormattedPrice(result.paynow_amount));
                        console.log('paylater_amount');
                        $('.pay-later .amount .price').text(self.getFormattedPrice(result.paylater_amount));
                        $('.custom-totals').removeClass('d-none');
                    }
                },
                error: function (data) {
                    console.log(data);
                }
            });
        }
    });
});
