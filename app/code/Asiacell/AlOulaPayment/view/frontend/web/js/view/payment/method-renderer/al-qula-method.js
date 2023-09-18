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
        'Magento_Customer/js/model/customer',
        'mage/validation'
    ],
    function ($,Component,url, errorProcessor,redirectOnSuccessAction, quote, customer) {
    'use strict';
    return Component.extend({
        defaults: {
            template: 'Asiacell_AlOulaPayment/payment/alqula',
            fName:'',
            lName:'',
            email:'',
            msisdnNumber:'',
            installment:'',
        },
        isCustomerLoggedIn: customer.isLoggedIn,
        customerFirstName: isCustomerLoggedIn ? customer.customerData.firstname : '',
        customerLastName: isCustomerLoggedIn ? customer.customerData.lastname : '',
        customerEmail: isCustomerLoggedIn ? customer.customerData.email : '',
        mobile: isCustomerLoggedIn ? customer.customerData.custom_attributes.mobile_number.value : '',
        /** @inheritdoc */
        initObservable: function () {
            this._super().observe(['fName']);
            this._super().observe(['lName']);
            this._super().observe(['email']);
            this._super().observe(['msisdnNumber']);
            this._super().observe(['installment']);
            return this;
        },
        initialize: function () {
            this._super();
            // component initialization logic
            this.getbanklist123();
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
                    'fname': $('#fname').val(),
                    'lname': $('#lname').val(),
                    'email': $('#cemail').val(),
                    'msisdnnumber': $('#msisdnnumber').val(),
                    'installment': $("input[name='installment']:checked").val()
                }
            };
        },
        /**
         * @return {jQuery}
         */
        validate: function () {
            console.log(customer.customerData);
            var form = 'form[data-role=installments_form]';
            return $(form).validation() && $(form).validation('isValid');
        },
        /** Returns send check to info */
        getMailingAddress: function() {
            return window.checkoutConfig.payment.al-qula.mailingAddress;
        },
        getbanklist123: function() {
            setTimeout(function() {
                var radioValue = $(".payment-method input[type='radio']:checked").val();
                alert(radioValue);
                if(radioValue=='al_qula'){
                    $.ajax({
                        url: url.build('banklist/payment/banklist'),
                        type: 'GET',
                        cache: false,
                        contentType: false,  //this is must required
                        processData: false, //this is must required
                        beforeSend: function() {
                            ////$('body').trigger('processStart');
                        },
                        success: function (data) {
                            $("#opt-banks-list").empty();
                            $("#opt-banks-list").append("<option value=''>--Select Bank--</option>");
                            $.each(data, function(i, item){

                            console.log('ddd',data[i].Bank_Code);
                                $("#opt-banks-list").append('<option data-email = "'+ data[i].Email +'" value="'+ data[i].Bank_Code +'">'+ data[i].Bank_Name +'</option>');
                            });

                            $('#12months').prop('checked','true');
                            //$('body').trigger('processStop');
                        },
                        error: function (data) {
                            console.log(data);
                        }
                    });
                }
            }, 7000);
        },
    });
});
