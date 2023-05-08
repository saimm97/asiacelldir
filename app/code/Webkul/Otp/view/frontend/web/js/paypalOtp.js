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
    'jquery'
    ],
    function ($) {
        'use strict';
        return function (options) {
            var modalPopup = $("#otp_modal").modal({
                buttons: [{
                    text: options.resendText,
                    class: 'otp_resend',
                    click: function () {
                        $('.otp_response').removeClass('error');
                        $('.otp_response').removeClass('success');
                        $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                        if ($('#form-validate').length && $('#form-validate').valid()) {
                            sendOtpAjax(1);
                        }
                    }
                }],
                modalClass: 'otp_modal_popup',
                clickableOverlay: false,
                type: 'popup',
                title:'OTP Verification',
            });

            /**
             * Function to prevent typing alphabets and special character in otp input box
             */
            $(document).ready(function () {
                $("#user_otp").keydown(function (e) {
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

            $('.action.submit.primary').on('click', function (e) {
                if ($('#form-validate').length && $('#form-validate').valid()) {
                    $('.otp_response').removeClass('success');
                    $('.otp_response').removeClass('error');
                    $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                    e.preventDefault();
                    sendOtpAjax();
                }
            });

            $('body').on('click', '#paypalotp', function(e){
                  $('.otp_response').removeClass('success');
                  $('.otp_response').removeClass('error');
                  $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                  e.preventDefault();
                  modalPopup.modal('openModal');
                  if ($("#otp_number").length && $("#otp_mail").length) {
                      $("#submitData").click(function(){
                          if($("#otp_number").val() && $("#otp_mail").val()) {
                              sendOtpAjax(0, $("#otp_number").val(), $("#otp_mail").val());
                          }
                      });
                  } else {
                      sendOtpAjax();
                  }
            });

            $('button .otp_resend').on('click', function (e) {
                $('.otp_response').removeClass('error');
                $('.otp_response').removeClass('success');
                $('.wk-otp-loading-mask').removeClass('wk-otp-display-none');
                e.preventDefault();
                sendOtpAjax(1);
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
             * function to Send the Otp to the user
             */
            function sendOtpAjax(resendFlag = 0, mobileGuest='', mailGuest='')
            {
                if (ajaxRequest && ajaxRequest.readyState != 4) {
                    ajaxRequest.abort();
                }
                var email = $('#email_address').val();
                var name = $('#firstname').val();
                var formKey = $('input[name="form_key"]').val();
                if ($('#config').val() == '1') {
                var country = $('#country_codes').val();
                var mobile = country+$('#mobile').val();
                }
                if(!email && !mobile) {
                    email = mailGuest;
                    mobile = mobileGuest;
                }
                var ajaxRequest = jQuery.ajax({
                    url: options.otpAction,
                    data : {
                        'email' : email,
                        'name' : name,
                        'resend' : resendFlag,
                        'form_key' : formKey,
                        'mobile' : mobile
                    },
                    async: true,
                    type: 'POST',
                    success:function (result) {
                        $('.wk-otp-loading-mask').addClass('wk-otp-display-none');
                        if (result.error) {
                            $('html, body').animate({ scrollTop: 0 }, "slow"); // scroll to page top
                        } else {
                            $('.validate_error').remove();
                            $('.otp_response').addClass('success').html(result.message);
                            $('#user_otp').val('');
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
                var email = $('#email_address').val();
                var userOtp = $('#user_otp').val();
                var formKey = $('input[name="form_key"]').val();
                var ajaxValidate = jQuery.ajax({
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
                            $('div.paypal-logo').css({'opacity':'1'},{'pointer-events':'all'});
                            $('#form-validate').submit();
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
