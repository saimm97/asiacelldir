define([
    'jquery',
    'mage/loader',
    'mage/translate',
    'countryCode',
    'jquery/jquery.cookie'
], function($, loader, $t, countryCode) {
    'use strict';
    $.QueryString = (function(a) {
        if (a == "") return {};
        var b = {};
        for (var i = 0; i < a.length; ++i)
        {
            var p=a[i].split('=');
            if (p.length != 2) continue;
            b[p[0]] = decodeURIComponent(p[1].replace(/\+/g, " "));
        }
        return b;
    })(window.location.search.substr(1).split('&'));

    var queryParam = '';
    var isPageforApp = $.QueryString['mobileApp'];
    if (isPageforApp == 'true') {
        queryParam = '?mobileApp=true';
    }

    let mobileNumber = $('#mobile_number'),
        regi_email = $('#regi_email'),
        countryCodeInput = $('input[name="country_code"]');
    let mobileCodeInput = $('input[name="mobile_code"]');
    let country_code = '';

    if ($('.sparsh-mobile-number-login-option').length) {
        countryCode.changeLoginUser($('input[name="user_option"]'), 'login[username]');
    }
    countryCode.setCountryDropdown(mobileNumber, countryCodeInput);
    countryCode.validateMobileNumber(mobileNumber, countryCodeInput);

    mobileNumber.blur(function() {
        if ($.trim(mobileNumber.val())) {
            countryCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').dialCode);
            mobileCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').iso2)
        }
    });

    countryCode.setCountryDropdown(regi_email, countryCodeInput);
    countryCode.validateMobileNumber(regi_email, countryCodeInput);
    $('.dropdown_wrap .iti__flag-container').css('display', 'none');
    $('#regi_email').attr('style', 'padding: 0px 15px !important');
    regi_email.blur(function() {
        if ($.trim(regi_email.val()) && $.isNumeric(regi_email.val())) {
            countryCodeInput.val(regi_email.intlTelInput('getSelectedCountryData').dialCode)
        }
    });
    var interval = null;
    $('#eye').click(function() {
        if ($(this).hasClass('pa-eye-slash')) {
            $(this).removeClass('pa-eye-slash');
            $(this).addClass('pa-eye');
            $('#pass').attr('type', 'text');
        } else {
            $(this).removeClass('pa-eye');
            $(this).addClass('pa-eye-slash');
            $('#pass').attr('type', 'password');
        }
    });
    /*show mobile Page*/
    /*send otp from mobile*/
    $("#send4").click(function(e) {
        e.preventDefault();
        var itemId = $(this).closest('form').find(".iti__selected-flag").text();
        country_code = itemId.substring(1, itemId.length);
        var formKey = $('input[name="form_key"]').val();
        var mobile = $('#regi_email').val();
        $(".error").remove();
        if (mobile == "") {
            var message = $t('Enter your mobile number or email');
            $('#regi_email').after('<div class="error field-error">'+message+'</div>');
            return false;
        }
        var logintypes = $('#logintypes').val();
        if (logintypes == 'email') {
            var pass = $('#pass').val();
            $(".error").remove();
            var Email = /^[A-Z0-9._%+-]+@([A-Z0-9-]+\.)+[A-Z]{2,4}$/i;
            if (!Email.test(mobile))
            {
             var message = $t('Enter a Valid Email address');
             $('#regi_email').after('<div class="error field-error">'+message+'</div>');
             $('#regi_email').addClass('input-validation-error');
             return false;
            }
            if (pass == "") {
                var message = $t('password  is required');
                $('#pass').after('<div class="error field-error">'+message+'</div>');
                return false;
            }
        }
        /*   if (grecaptcha.getResponse() == "") {
                           var message = $t('<div class="error field-error">recaptcha required</div>');
                           $('.g-recaptcha').after(message);
                           return false; 
                       }    */
        if (!$.isNumeric(mobile)) {
            mobile = $('#regi_email').val();
        }
        if (ajaxValidate && ajaxValidate.readyState != 4) {
            ajaxValidate.abort();
        }
        var ajaxValidate = jQuery.ajax({
            url: '/amsociallogin/account/checkLogin',
            data: {
                'regi_email': mobile,
                'country_code': country_code
            },
            async: true,
            type: 'POST',
            showLoader: true,
            success: function(result) {
                jQuery('#responce2').html('');
                if (!result.error) {
                    if (result.type == 'email') {
                        var pass = $('#pass').val();
                        $(".error").remove();
                        if (pass == "") {
                            var message = $t('password  is required');
                            $('#pass').after('<div class="error field-error">'+message+'</div>');
                            return false;
                        }
                        $('#send4').prop('disabled', true);
                        var form = $("#check-username-form");
                        var ajaxValidate = jQuery.ajax({
                            url: $('#emaillogin').val(),
                            data: form.serialize(),
                            async: true,
                            type: 'POST',
                            showLoader: true,
                            success: function(response) {
                                if ($('input[name="logged_in_customer"]').length > 0) {
                                    var cookieMessages = _.unique($.cookieStorage.get('mage-messages'), 'text');
                                    if (cookieMessages.length) {
                                        window.location.href = window.location.origin+"/checkout/cart"+queryParam;
                                    } else {
                                        window.location.href = window.location.origin+"/checkout/"+queryParam;
                                    }
                                    return true;
                                }
                                var isSuccess = renderMessages(response, form);
                                if (isSuccess) {
                                    //customer.setIsLoggedIn(true);
                                    window.location.href = "customer/account"+queryParam;
                                } else {
                                    $('#send4').removeProp('disabled');
                                    captchaLoad(response, form);
                                }
                            },
                            error: function(result) {
                                $('#send4').removeProp('disabled');
                            }
                        });
                    } else {
                        $(".error").remove();
                        if (country_code != result.countrycode) {
                            var message = $t('country code Not Match for your register account');
                            $('#regi_email').after('<div class="error field-error">'+message+'</div>');
                            return false;
                        }
                        if ($.trim(regi_email.val())) {
                            if (regi_email.intlTelInput('isValidNumber')) {
                                countryCodeInput.val(regi_email.intlTelInput('getSelectedCountryData').dialCode);
                                $('body').trigger('processStart');
                                sendMobileOtpAjax();
                                $('.send4').prop('disabled', true);
                                return true;
                            }
                            var message = $t('Please enter a valid mobile number');
                            $('#regi_email').after('<div class="error field-error">'+message+'</div>');
                            return false;

                        }
                    }

                } else {
                    if (logintypes == 'phone') {
                        if ($.trim(regi_email.val())) {
                            if (regi_email.intlTelInput('isValidNumber')) {
                                countryCodeInput.val(regi_email.intlTelInput('getSelectedCountryData').dialCode);
                                $('#send4').prop('disabled', true);
                                var date = new Date();
                                date.setTime(date.getTime() + (60 * 1000));
                                $.cookie('mobile', mobile, {expires: date}); // Set Cookie Value
                                $.cookie('logintypes', logintypes, {expires: date}); // Set Cookie Value
                                $.cookie('country_code', country_code, {expires: date}); // Set Cookie Value 
                                window.location.href = "/customer/account/create/"+queryParam;
                                return true;
                            }
                            var message = $t('Please enter a valid mobile number.');
                            $('#regi_email').after('<div class="error field-error">'+message+'</div>');
                            return false;

                        }
                    } else {
                        $('#send4').prop('disabled', true);
                        var date = new Date();
                        date.setTime(date.getTime() + (60 * 1000));
                        $.cookie('mobile', mobile, {expires: date}); // Set Cookie Value
                        $.cookie('logintypes', logintypes, {expires: date}); // Set Cookie Value
                        $.cookie('country_code', country_code, {expires: date}); // Set Cookie Value 
                        window.location.href = "/customer/account/create/"+queryParam;
                    }
                }
            }
        });
    });

    function captchaLoad(response, form) {
        var reloadButton = form.find('.captcha-reload');

        if (reloadButton.length) {
            $(reloadButton).click();
        } else {
            var captcha = $(response).find('.captcha.required');

            if (captcha.length) {
                form.find('.actions-toolbar').before(captcha);
                form.trigger('contentUpdated');
            }
        }
    }

    function showDefaultMessage(form, messages) {
        var redirect_duration = 0;
        if (messages) {
            $(messages).each(function(index, message) {
                jQuery('#responce2').html(message.text);
            });
        } else {
            //jQuery('#responce2').html($.mage.__('Sorry, an unspecified error occurred. Please try again.'));
            // when we don't know error - it is better to make reload - error can be connected to form_key
            setTimeout(function() {
                //window.location.reload(true);
                window.location.href = window.location.origin+queryParam;
            }, redirect_duration);
        }
    }
    $(".change_number").click(function(e) {
        e.preventDefault();
        jQuery("#mobileotp").css("display", "block");
        jQuery("#notmobileotp").css("display", "none");
        jQuery("#otp_wrap").css("display", "none");
        $('.send4').removeProp('disabled');
        jQuery('#responce1').text('');
        jQuery('#responce').text('');

    });
    $(".resend_otp").click(function(e) {
        e.preventDefault();
        resendOTP();
        return false;

    });
    $('.otp_input').keyup(function() {
        if (this.value.length >= this.maxLength && $(this).next('.otp_input').length > 0) {
            $(this).next('.otp_input').focus();
        }
    });

    $('.otp_input').keypress(function(e) {
        var key = e.which;
        if (key == 13) // the enter key code
        {
            jQuery('.check_otp').trigger('click');
        }
    });
    $(".check_otp").click(function(e) {
        e.preventDefault();
        checkOTP();
        return false;

    });

    function sendMobileOtpAjax(resendFlag = 0) {
        jQuery('#responce1').text('');
        jQuery('#responce').text('');
        clearInterval(interval);
        if (ajaxRequest && ajaxRequest.readyState != 4) {
            ajaxRequest.abort();
        }
        document.getElementById("otp_timer").innerHTML = "";
        var itemId = jQuery(".iti__selected-flag").text();
        /* var country_code = itemId.substring(1, itemId.length); */
        var formKey = $('input[name="form_key"]').val();
        var mobile = $('#regi_email').val();
        if (!$.isNumeric(mobile)) {
            mobile = $('#regi_email').val();
        }
        $('.otp_input').val('');
        $('#otp_timer').text('');
        $('.resend_otp').addClass('disabled');
        var mobile = $('#regi_email').val();
        if (!$.isNumeric(mobile)) {
            mobile = $('#regi_email').val();
        }
        $('#check_otp').prop('disabled', true);
        var ajaxRequest = jQuery.ajax({
            url: $('#otp_url').val(),
            data: {
                'resend': resendFlag,
                'form_key': formKey,
                'mobile': mobile,
                'country_code': country_code
            },
            async: true,
            type: 'POST',
            showLoader: true,
            success: function(result) {
                $('body').trigger('processStop');
                $('#check_otp').removeProp('disabled');
                if (!result.error) {
                    SetOTPTimer();
                    jQuery("#mobileotp").css("display", "none");
                    jQuery("#notmobileotp").css("display", "none");
                    jQuery("#otp_wrap").css("display", "block");
                    var mobilenew=mobile.replace(/(\d{3})(.*)(\d{3})/, '$1******$3');
                    jQuery(".user_number").text(mobilenew);
                }
            },
            error: function(result) {
                $('#check_otp').removeProp('disabled');
            }
        });
    }

    function checkOTP() {
        var otps = $("input[name='otps[]']").map(function() {
            return $(this).val();
        }).get();
        otps = otps.join('');
        if ($('#otp_timer').text() == 'EXPIRED') {
            $('.resend_otp').removeClass('disabled');
            var message = $t('OTP expired.');
        } else {
            if (otps != "" && $.isNumeric(otps) && otps > 0) {
                validatesOtp(otps);
            } else {
                var message = $t('Please enter a valid number.');
                jQuery('#responce').text(message);
            }
        }
    }

    function validatesOtp(otps = '') {
        jQuery('#responce').text('');
        if (ajaxValidate && ajaxValidate.readyState != 4) {
            ajaxValidate.abort();
        }
        $('#check_otp').prop('disabled', true);
        $('body').trigger('processStart');
        var type = $('#login_type').val();
        var login_with = $('#login_with').val()
        var formKey = $('input[name="form_key"]').val();
        var itemId = jQuery(".iti__selected-flag").text();
        /* var country_code = itemId.substring(1, itemId.length); */
        var mobile = $('#regi_email').val();
        if (!$.isNumeric(mobile)) {
            mobile = $('#regi_email').val();
        }

        var ajaxValidate = jQuery.ajax({
            url: $('#otp_varify_url').val(),
            data: {
                'email': mobile,
                'user_otp': otps,
                'form_key': formKey,
                'type': type,
                'country_code': country_code,
                'login_with': login_with
            },
            async: true,
            type: 'POST',
            showLoader: true,
            success: function(result) {
                if (!result.error) {
                    jQuery('#responce').text('');
                    jQuery('#responce1').text(result.message);
                    if (type == 'register') {
                        window.location.href = "customer/account/create/"+queryParam;
                    } else {
                        $.ajax({
                            type: "POST",
                            url: '/checkusertype',
                            showLoader: true,
                            success: function(response) {
                                // window.location.href = "/customer/account/";
                                if (response.trim() == 'ANA User') {
                                    window.location.href = "/userdashboard/index/userprofile";
                                } else {
                                    if ($('.logged-in-customer').length > 0) {
                                        window.location.reload(true);
                                    } else {
                                        window.location.href = "/customer/account/"+queryParam;
                                    }
                                }

                            }
                        });
                    }
                } else {
                    jQuery('#responce1').text('');
                    jQuery('#responce').text(result.message);
                }
                $('#check_otp').removeProp('disabled');
                $('body').trigger('processStop');
            },
            error: function(result) {
                jQuery('#responce1').text('');
                jQuery('#responce').text(result.message);
                $('#check_otp').removeProp('disabled');
                $('body').trigger('processStop');
            }
        });

    }

    function SetOTPTimer() {
        // Set the date we're counting down to
        var currentDate = new Date();
        var countDownDate = new Date(currentDate.getTime() + 60000).getTime();

        // Update the count down every 1 second
        interval = setInterval(function() {

            // Get today's date and time
            var now = new Date().getTime();

            // Find the distance between now and the count down date
            var distance = countDownDate - now;

            // Time calculations for days, hours, minutes and seconds
            var days = Math.floor(distance / (1000 * 60 * 60 * 24));
            var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);

            // Display the result in the element with id="otp_timer"
            // document.getElementById("otp_timer").innerHTML = minutes + "." + seconds;
            document.getElementById("otp_timer").innerHTML = seconds + ' seconds';

            // If the count down is finished, write some text
            if (distance < 0) {
                clearInterval(interval);
                document.getElementById("otp_timer").innerHTML = "EXPIRED";
                $('.resend_otp').removeClass('disabled');
                var message = $t('OTP expired.');
                jQuery('#responce').text(message);
                $('#check_otp').prop('disabled', true);
            }
        }, 1000);
    }

    function resendOTP() {
        if (!$('.resend_otp').hasClass('disabled')) {
            sendMobileOtpAjax(1);
        }
    }

    function renderMessages(response, form) {
        var cookieMessages = _.unique($.cookieStorage.get('mage-messages'), 'text'),
            self = this;

        $.cookieStorage.set('mage-messages', '');

        if (cookieMessages.length) {
            var correct = true;

            $(cookieMessages).each(function(index, message) {
                if (message.type === 'error') {
                    correct = false;
                }
            });

            if (!correct) {
                showDefaultMessage(form, cookieMessages);

                return false;
            }
        }

        if (cookieMessages.length) {
            //showResultPopup(cookieMessages[0].text);
            jQuery('#responce2').html(cookieMessages[0].text);
            return false;
        } else if (form.hasClass('form-create-account')) {
            //$.mage.__('Thank you for registering with us.');
            jQuery('#responce2').text($.mage.__('Thank you for registering with us.'));
            return false;
        } else {
            showDefaultMessage(form);
            return false;
        }

        return true;
    }

});