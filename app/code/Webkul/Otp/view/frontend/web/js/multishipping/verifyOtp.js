/**
 * Webkul Software
 *
 * @category  Webkul
 * @package   Webkul_Otp
 * @author    Webkul
 * @copyright Copyright (c) Webkul Software Private Limited (https://webkul.com)
 * @license   https://store.webkul.com/license.html
 */

/*jshint jquery:true*/
define(
    [
    'ko',
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/alert',
    ],
    function (ko, $, $t, alert) {
        'use strict';
        return function (options) {
            var ajaxRequest;
            var checkoutConfig = JSON.parse(localStorage.getItem('wkCheckoutConfig'));
            var ajaxValidate;
            var isValidationFinished = ko.observable(false);
            var modalPopup = $("#otp_modal").modal({
                buttons: [{
                    text:  options.resendText,
                    class: 'otp_resend',
                    click: function () {
                        $('.otp_response').removeClass('error');
                        $('.otp_response').removeClass('success');
                        $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                        if ($('#review-order-form').valid()) {
                            sendOtpAjax(1);
                        }
                    }
                }],
                modalClass: 'otp_modal_popup',
                clickableOverlay: false,
                type: 'popup',
                title:'OTP Verification',
            });

            $('#review-button').on('click', function (e) {
                if ($('#review-order-form').valid()) {
                    $('.otp_response').removeClass('success');
                    $('.otp_response').removeClass('error');
                    $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                    e.preventDefault();
                    sendOtpAjax();
                }
            });

            $('button .otp_resend').on('click', function (e) {
                if ($('#review-order-form').valid()) {
                    $('.otp_response').removeClass('error');
                    $('.otp_response').removeClass('success');
                    $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                    e.preventDefault();
                    sendOtpAjax(1);
                }
            });

            $('button.submit_otp').on('click', function () {
                $('.validate_error').remove();
                var userOtp = $('#user_otp').val();
                if (userOtp!="" && $.isNumeric(userOtp) && userOtp > 0) {
                    $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                    validateOtp();
                } else {
                    var message = options.validateNumberError;
                    var codeMessage = "<span class='validate_error'>"+message+"</span>";
                    $('.otp_popup').append(codeMessage);
                }
            });

            /**
             * function to get customer email on checkout page.
             * return string
             */
            function getCustomerEmail()
            {
                return checkoutConfig.quoteData.customer_email;
            }

            /**
             * function to get customer mobile on checkout page.
             * return string
             */
            function getCustomerMobile()
            {
                return checkoutConfig.customerData.addresses[1].telephone ;
            }

            /**
             * function to get customer region on checkout page.
             * return string
             */
            function getCustomerRegion()
            {
                return checkoutConfig.customerData.addresses[1].country_id;
            }

            /**
             *  function to send Otp via ajax
             */
            function sendOtpAjax(resendFlag = 0)
            {
                if (ajaxRequest && ajaxRequest.readyState != 4) {
                    ajaxRequest.abort();
                }
                var email = getCustomerEmail();
                var name = checkoutConfig.customerData.addresses[1].firstname;
                var mobile = getCustomerMobile();
                var region = getCustomerRegion();

                var formKey = $('input[name="form_key"]').val();
                var ajaxRequest = $.ajax({
                    url: options.otpAction,
                    data : {
                        'email' : email,
                        'checkout':true,
                        'resend' : resendFlag,
                        'form_key' : formKey,
                        'mobile' : mobile,
                        'region' : region,
                        'name'   : name
                    },
                    async: true,
                    type: 'POST',
                    success:function (result) {
                        if (result.error) {
                            $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                            $('.otp_response').addClass('error').html(result.message);
                        } else {
                            $('.validate_error').remove();
                            $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                            $('.otp_response').addClass('success').html(result.message);
                            $('#user_otp_checkout').val('');
                            $('#otp_modal').removeClass('hide');
                            modalPopup.modal('openModal');
                        }
                    },
                    error:function (result) {
                        $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                        $('.otp_response').addClass('error').html(result.message);
                    }
                });
            }

            /**
             * function to validate the Otp entered by the user
             */
            function validateOtp()
            {
                if (ajaxValidate && ajaxValidate.readyState != 4) {
                    ajaxValidate.abort();
                }
                var email = getCustomerEmail();
                var userOtp = $('#user_otp').val();
                var formKey = $('input[name="form_key"]').val();
                var ajaxValidate = $.ajax({
                    url: options.otpValidateAction,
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
                            modalPopup.modal('closeModal');
                            $('#review-order-form').submit();
                        }
                    },
                    error:function (result) {
                        $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                        $('.otp_response').addClass('error').html(result.message);
                    }
                });
            }
        }
    }
);
