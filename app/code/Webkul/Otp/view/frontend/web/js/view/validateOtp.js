define(
    [
        'uiComponent',
        'Magento_Checkout/js/model/payment/additional-validators',
        'Webkul_Otp/js/model/validateOtp'
    ],
    function (Component, additionalValidators, otpValidation) {
        'use strict';
        additionalValidators.registerValidator(otpValidation);
        return Component.extend({});
    }
);