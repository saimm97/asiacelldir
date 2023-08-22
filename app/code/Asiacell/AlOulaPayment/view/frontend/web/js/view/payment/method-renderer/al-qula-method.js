/**
 * @category   Asiacell
 * @package    Asiacell_AlOulaPayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
define(
    [
        'jquery',
        'Magento_Checkout/js/view/payment/default',
        'mage/url',
        'Magento_Checkout/js/model/error-processor',
        'Magento_Checkout/js/action/redirect-on-success',
        'Magento_Checkout/js/model/quote',
        'mage/validation'
    ],
    function ($,Component,url, errorProcessor,redirectOnSuccessAction, quote) {
    'use strict';
    return Component.extend({
        defaults: {
            template: 'Asiacell_AlOulaPayment/payment/alqula',
            fullName:'',
            msisdnNumber:'',
            installment:'',
        },
        /** @inheritdoc */
        initObservable: function () {
            this._super().observe(['fullName']);
            this._super().observe(['msisdnNumber']);
            this._super().observe(['installment']);
            return this;
        },
        /**
         * @return {Object}
         */
        getData: function () {
            return {
                method: this.item.method,
                // 'mpesanumber': this.mpesaNumber(),
                'additional_data': {
                    'fullname': $('#fullname').val(),
                    'msisdnnumber': $('#msisdnnumber').val(),
                    'installment': $("input[name='installment']:checked").val()
                }
            };
        },
        /**
         * @return {jQuery}
         */
        validate: function () {
            var form = 'form[data-role=installments_form]';
            return $(form).validation() && $(form).validation('isValid');
        },
        /** Returns send check to info */
        getMailingAddress: function() {
            return window.checkoutConfig.payment.al-qula.mailingAddress;
        }
    });
});
