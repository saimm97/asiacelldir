define([
    'jquery',
    'mage/loader',
    'mage/translate',
    'Amasty_SocialLogin/js/am-reload-content',
    'Magento_Customer/js/customer-data',
    'underscore',
    'Magento_Customer/js/model/customer',
    'countryCode',
    'jquery/jquery.cookie'
], function($, loader, $t, amReloadContent, customerData, _, customer, countryCode) {
    'use strict';
    $(document).ready(function() {
        $('.createotp').removeProp('disabled');
    });
      $('#mobile_number').keypress(function(event){
       if(event.which != 8 && isNaN(String.fromCharCode(event.which))){
           event.preventDefault(); //stop character from entering input
       }});
    let mobileNumber = $('#mobile_number'),
        countryCodeInput = $('input[name="country_code"]');
    let mobileCodeInput = $('input[name="mobile_code"]');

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
    var interval = null;
    

    $("#createpass").click(function(e) {
        e.preventDefault();
        $(".error").remove();
        var currPassword = $('#current-password').val();
        var password = $('#password').val();
        var passwordconfirmation = $('#password-confirmation').val();
        var errors = [];
        if (currPassword.length == 0) {
            //errors.push("This is required field");
            //var messageerror = errors.join("\n");
            messageerror='This is required field';
            var message = $t(messageerror);
            $('#current-password').after('<div class="error field-error">' + message + '</div>');
            $('#current-password').addClass('input-validation-error');
        }
        if (password.length < 8) {
            var message = $t('8-12 characters');
            errors.push("&#10004;"+ message +" &nbsp;");
        }
        if (password.search(/[A-Z]/) < 0) {
            var message = $t('1-Capital letter');
            errors.push("&#10004;"+ message +" &nbsp;");
        }
        if (password.search(/[a-z]/) < 0) {
            var message = $t('1-Small letter');
            errors.push("&#10004;"+ message +" &nbsp;");
            errors.push("<br>");
        }
        if (password.search(/[;:_\-!@\"\]\[]/) < 0) {
        var message = $t('1-special character');
        errors.push("&#10004;"+ message +" &nbsp;");
        }
        if (password.search(/[0-9]/) < 0) {
        var message = $t('1-Number character');
        errors.push("&#10004;"+ message +" &nbsp;");
        }
        
        if (errors.length > 0) {
            var messageerror = errors.join("\n");
            var message = $t(messageerror);
            $('#password').after('<div class="error field-error">' + message + '</div>');
            $('#password').addClass('input-validation-error');
            return false;
        } else {
            $("#password").removeClass("input-validation-error");
           var message1 = $t('8-12 characters');
           var message2 = $t('1-Capital letter');
           var message3 = $t('1-Small letter');
           var message4 = $t('1-special character');
           var message5 = $t('1-Number character');
            errors.push("&#10004;"+ message1 +"&nbsp;");
            errors.push("&#10004;"+ message2 +"&nbsp;");
            errors.push("&#10004;"+ message3 +"&nbsp;");
            errors.push("<br>");
            errors.push("&#10004;"+ message4 +"&nbsp;");
            errors.push("&#10004;"+ message5 +"&nbsp;");
            var messageerror = errors.join("\n");
            var message = $t(messageerror);
            $('#password').after('<div class="success1" style="color:#427e1d">' + message + '</div>');
        }
        if (password != passwordconfirmation) {
            $("#password-confirmation").removeClass("input-validation-error");
            $(".errorremoved").remove();
            var message = $t('password not match');
            $('#password-confirmation').after('<div class="error field-error">&#10004;'+message+'</div>');
            $('#password-confirmation').addClass('input-validation-error');
            return false;
        } else {
            $("#password-confirmation").removeClass("input-validation-error");
            var message = $t('password match');
            var message = $t('<div class="success1" style="color:#427e1d">&#10004;' + message + '</div>');
            $('#password-confirmation').after(message);
        }
        if (!password || !passwordconfirmation) {
            return false;
        } else {
            $('#change-password-form').submit();
        }
    });
    $(".createotp").click(function(e) {
        e.preventDefault();
        var firstname = $('#firstname').val();
        var lastname = $('#lastname').val();
        var nationality = $('#nationality').val();
        var email_address = $('#email_address').val();
        var password = $('#password').val();        
        var civil_id = $('#civil_id').val();
        var civil_id_expires = $('#civil_id_expires').val();
        var itemId = jQuery(".iti__selected-flag").text();
        var country_code = itemId.substring(1, itemId.length);
        var formKey = $('input[name="form_key"]').val();
        var mobile = $('#mobile_number').val();
        var countrycode = $('.iti__selected-dial-code').html().replace('+', '');;
        var exmobile = $('#existing_mn').val();
        var excountrycode = $('#existing_cc').val();
                
        $(".error").remove();
        $(".success1").remove();
        if (!firstname) {
            var message = $t('first name is required');
            $('#firstname').after('<div class="error field-error">'+message+'</div>');
            $('#firstname').addClass('input-validation-error');
        }else
        {
            $("#firstname").removeClass("input-validation-error");
        }
        if (!lastname) {
            var message = $t('last name is required');
            $('#lastname').after('<div class="error field-error">'+message+'</div>');
            $('#lastname').addClass('input-validation-error');
        }else
        {
            $("#lastname").removeClass("input-validation-error");
        }

        var errors = [];

        if (civil_id.length != 12) {
            var message = $t('field must be exactly 12 digits');
            errors.push("&#10004; "+message);
        }
        
        if(civil_id.match(/^[0-9]+$/) == null) {
            var message = $t('enter only numeric values');
            errors.push("&#10004; "+message);   
        }

        if (errors.length > 0) {
            var messageerror = errors.join("\n");
            var message = $t(messageerror);
            $('#civil-sec').after('<div class="error field-error">' + message + '</div>');
            $('#civil-sec').addClass('input-validation-error');
            return false;
        }
        
        var errors_mobile = [];

        if (mobile!= '' && mobile.length != 8) {
            var message = $t('field must be exactly 8 digits');
            errors_mobile.push("&#10004; "+message);
        }
        
        if(mobile!= '' && mobile.match(/^[0-9]+$/) == null) {
            var message = $t('enter only numeric values');
            errors_mobile.push("&#10004; "+message);   
        }

        if (errors_mobile.length > 0) {
            var messageerror = errors_mobile.join("\n");
            var message = $t(messageerror);
            $('.mobile_number_wrap #mobile_number').after('<div class="error field-error">' + message + '</div>');
            $('.mobile_number_wrap #mobile_number').addClass('input-validation-error');
            return false;
        }

        if(mobile != '' && (countrycode != excountrycode || mobile != exmobile)){
            sendMobileOtpAjax();
            $("#otp_wrap").show();   
        } else{
            $('#form-validate').submit();
        }
    });

    $(".resend_otp").click(function(e) {
        e.preventDefault();
        resendOTP();
        return false;

    });
    $(".change_number").click(function(e) {
        e.preventDefault();
        jQuery("#notmobileotp").css("display", "block");
        jQuery("#otp_wrap").css("display", "none");
        $('.createotp').removeProp('disabled');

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
        jQuery('#responce').text('');
        clearInterval(interval);
        if (ajaxRequest && ajaxRequest.readyState != 4) {
            ajaxRequest.abort();
        }
        document.getElementById("otp_timer").innerHTML = "";
        var itemId = jQuery(".iti__selected-flag").text();
        var country_code = itemId.substring(1, itemId.length);
        var formKey = $('input[name="form_key"]').val();
        var mobile = $('#mobile_number').val();
        if (!$.isNumeric(mobile)) {
            mobile = $('#mobile_number').val();
        }
        $('.otp_input').val('');
        $('#otp_timer').text('');
        $('.resend_otp').addClass('disabled');
        var mobile = $('#mobile_number').val();
        if (!$.isNumeric(mobile)) {
            mobile = $('#mobile_number').val();
        }
        $('.check_otp').prop('disabled', true);
        var ajaxRequest = jQuery.ajax({
            url: $('#otp_url').val(),
            data: {
                'resend': resendFlag,
                'form_key': formKey,
                'mobile': mobile,
                'country_code': country_code
            },
            async: true,
            showLoader: true,
            type: 'POST',
            success: function(result) {
                $('.check_otp').removeProp('disabled');
                if (!result.error) {
                    SetOTPTimer();
                    jQuery("#notmobileotp").css("display", "none");
                    jQuery("#otp_wrap").css("display", "block");
                    var mobilenew = mobile.replace(/(\d{3})(.*)(\d{3})/, '$1******$3');
                    jQuery(".user_number").text(mobilenew);
                }
            },
            error: function(result) {
                $('.check_otp').removeProp('disabled');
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
            jQuery('#responce').text(message);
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
        $('.check_otp').prop('disabled', true);
        $('body').trigger('processStart');
        var type = $('#login_type').val();
        var login_with = $('#login_with').val()
        var formKey = $('input[name="form_key"]').val();
        var itemId = jQuery(".iti__selected-flag").text();
        var country_code = itemId.substring(1, itemId.length);
        var mobile = $('#mobile_number').val();
        if (!$.isNumeric(mobile)) {
            mobile = $('#mobile_number').val();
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
            showLoader: true,
            type: 'POST',
            success: function(result) {
                var response = JSON.parse(result);
                var isSuccess = response.success;
                if (isSuccess) {
                    jQuery("#notmobileotp").css("display", "none");
                    jQuery("#otp_wrap").css("display", "none");
                    $('#form-validate').submit();
                } else {
                    jQuery('#responce').text(response.message);    
                }
                $('.check_otp').removeProp('disabled');
                $('body').trigger('processStop');
            },
            error: function(result) {
                jQuery('#responce').text(result.message);
                $('.check_otp').removeProp('disabled');
                $('body').trigger('processStop');
            }
        });

    }

    function registerwithmobile(form) {
        showAnimation();
        $.ajax({
            url: form.attr('action').replace('customer/account', 'amsociallogin/account'),
            data: form.serialize(),
            type: 'post',
            dataType: 'html',
            complete: function() {
                hideAnimation();
            },
            success: function(response) {
                var isSuccess = renderMessages(response, form);
                console.log(isSuccess);
                if (isSuccess) {
                    //customer.setIsLoggedIn(true);
                    //window.location.href = "/customer/account/";
                    //window.location.href = "customer/account/create/";
                } else {
                    jQuery("#notmobileotp").css("display", "none");
                    jQuery("#otp_wrap").css("display", "none");
                    jQuery("#sussesspage").css("display", "block");
                    //captchaLoad(response, form);
                }
                form.find('button.action').removeProp('disabled');
            }
        });
    }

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
            sendLogOut();
            jQuery('#responce4').html(cookieMessages[0].text);
            return false;
        }

        return true;
    }


    function showDefaultMessage(form, messages) {
        var redirect_duration = 0;
        if (messages) {
            $(messages).each(function(index, message) {
                jQuery('#responce2').html(message.text);
            });
        } else {
            jQuery('#responce2').html($.mage.__('Sorry, an unspecified error occurred. Please try again.'));
            // when we don't know error - it is better to make reload - error can be connected to form_key
            setTimeout(function() {
                window.location.reload(true);
            }, redirect_duration);
        }

        parent.slideDown(800);
        form.find('button.action').removeProp('disabled');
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
                $('.check_otp').prop('disabled', true);
            }
        }, 1000);
    }

    function showAnimation() {
        $('body').trigger('processStart');
    }

    function hideAnimation() {
        $('body').trigger('processStop');
    }

    function resendOTP() {
        if (!$('.resend_otp').hasClass('disabled')) {
            sendMobileOtpAjax(1);
        }
    }

    function sendLogOut() {
        $.ajax({
            url: '/customer/account/logout',
            type: 'post',
            dataType: 'json',
            complete: function() {
                //self.hideAnimation();
            },
            success: function(response) {

                if (response && response.message) {
                    if (!_isCustomerAccountPage()) {

                        window.location.href = '/';

                    } else {

                        window.location.href = '/';

                    }
                } else {
                    // window.location.href = 'customer/account/logout/';
                }
            },
            error: function() {
                //window.location.href = 'customer/account/logout/';
            }
        });
    }
});