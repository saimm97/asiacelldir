define([
    'jquery',
    'jquery/validate'
], function ($) {
    "use strict";

    return function (validator) {
        validator.addRule('validate-mobile-number', function (v, e) {
            if (v.length != 8) {
                return false;
            }

            return $.mage.isEmptyNoTrim(v) || !isNaN($.mage.parseNumber(v)) && /^\s*-?\d*(\.\d*)?\s*$/.test(v);
        }, $.mage.__("Please enter a valid mobile number"));

        return validator;
    };
});
