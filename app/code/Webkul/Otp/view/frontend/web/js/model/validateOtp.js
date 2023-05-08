/**
 * Webkul Software
 *
 * @category  Webkul
 * @package   Webkul_Otp
 * @author    Webkul
 * @copyright Copyright (c) Webkul Software Private Limited (https://webkul.com)
 * @license   https://store.webkul.com/license.html
 */

define(
    [
        'ko',
        'jquery',
        'mage/url',
        'mage/validation',
        'Webkul_Otp/js/verifyOtp',
        'mage/translate',
        'Magento_Checkout/js/model/quote'
    ],
    function (ko, $, url, validation, verifyOtp, $t, quote) {
        'use strict';
        var otpValidated = ko.observable(false);
        var selectedPaymentMethod = ko.observable('');
        var otpValidateAction = url.build('otp/index/validate');
        $(document).on('click', 'button.submit_otp', function () {
            $('.validate_error').remove();
            var userOtp = $('#user_otp_checkout').val();
            if (userOtp!="" && $.isNumeric(userOtp)) {
                $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                validateOtp();
            } else {
                var message = window.checkoutConfig.validateNumberError;
                var codeMessage = "<span class='validate_error'>"+message+"</span>";
                $('.otp_popup').append(codeMessage);
            }
        });
        
        function getCustomerEmail()
        {
            return quote.guestEmail ? quote.guestEmail : window.checkoutConfig.quoteData.customer_email;
        }

        /**
         * Function to prevent typing alphabets and special character in otp input box
         */
        $(document).ready(function () {
            $("#user_otp_checkout").keydown(function (e) {
                // Allow: backspace, delete, tab, escape, enter and .
                if ($.inArray(e.keyCode, [46, 8, 9, 27, 13, 110]) !== -1 ||
                        // Allow: Ctrl+A, Command+A
                    (e.keyCode === 65 && (e.ctrlKey === true || e.metaKey === true)) ||
                        // Allow: home, end, left, right, down, up
                    (e.keyCode >= 35 && e.keyCode <= 40)) {
                            // let it happen, don't do anything
                            return;
                }
                // Ensure that it is a number and stop the keypress
                if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
                    e.preventDefault();
                }
            });
        });

        /**
         * Validate otp entered by customer
         * ajax to
         */
        function validateOtp()
        {
            if (ajaxValidate && ajaxValidate.readyState != 4) {
                ajaxValidate.abort();
            }
            var email = getCustomerEmail();
            var userOtp = $('#user_otp_checkout').val();
            var formKey = $('input[name="form_key"]').val();
            var ajaxValidate = jQuery.ajax({
                url: otpValidateAction,
                data : {
                    'email' : email,
                    'user_otp' : userOtp,
                    'form_key' : formKey
                },
                async: true,
                type: 'POST',
                success:function (result) {
                    if (result.error) {
                        $('.validate_error').remove();
                        $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                        var errorMessage = "<span class='validate_error'>"+result.message+"</span>";
                        $('.otp_popup').append(errorMessage);
                    } else {
                        $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                        var successMessage = "<span class='validate_success'>"+result.message+"</span>";
                        $('.otp_popup').append(successMessage);
                        window.otpValidationCompleted = true;
                        otpValidated(true);
                        setTimeout(function () {
                            $('.payment-method._active .primary.action.checkout').trigger('click');
                        }, 1000);
                    }
                },
                error:function (result) {
                    $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                    $('.otp_response').addClass('error').html(result.message);
                }
            });
        }
        
        $(document).on('click','#co-payment-form .action.primary.checkout', function (e) {
            selectedPaymentMethod($('.payment-method._active .radio').attr('id'));
        });

        return {
            /**
             * Validate checkout agreements
             * @returns {Boolean}
             */
            validate: function () {
                if (window.checkoutConfig.is_module_enabled == 1 && window.checkoutConfig.opt_validation_enabled == 1) {
                    if (!otpValidated()) {
                        if ($.inArray($('.payment-method._active .radio').attr('id'), window.checkoutConfig.allowed_payment_methods.split(',')) == -1) {
                            return true;
                        } else {
                            return false;
                        }
                    } else {
                        return true;
                    }
                } else {
                    return true;
                }
            }
        };
    }
);
