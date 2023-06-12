define(['jquery','jquery/ui','countryCode', 'intlTelInput', 'intlTelInputUtils'],function($){
    "use strict";
    //

    var fields_check = true ;

    $('#OTPcontainer').hide();
    $("#privacyError").hide();
    // $( document ).ready(function() {
    //     $("#userProfile").hide();
    // });

    // $('#mobile_number').on('input',function () {
    //   if($('#mobile_number').val().length == 8) {
    //       $('#mobile_number').after(`<p class='mobile_numbererror' style='color: red;'>Length of Mobile Number can't be greater then 8</p>`);
    //   } else {
    //       $(".mobile_numbererror").empty();
    //   }
    // })

    // $("input[name='mobile_number']").onkeyup(function(e) {
    //
    //     alert(this.val);
    //     if (this.val.length > 8) {
    //         alert("Sdsdsdf");
    //     }
    // });


    console.log($('input[name="country_code"]'));
    let mobileNumber = $('#mobile_number'),
        regi_email = $('#email'),
        countryCodeInput = $('input[name="country_code"]');

    // if($('.sparsh-mobile-number-login-option').length) {
    //     countryCode.changeLoginUser($('input[name="user_option"]'), 'login[username]');
    // }
    console.log(countryCodeInput + "seeee");
    setCountryDropdown(mobileNumber, countryCodeInput);
    validateMobileNumber(mobileNumber, countryCodeInput);

    mobileNumber.blur(function() {
        if ($.trim(mobileNumber.val())) {
            countryCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').dialCode);
            $('.iti__selected-dial-code').html('+764')

            // mobileCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').iso2)
            validateMobileNumber(mobileNumber, countryCodeInput);

        }
    });
    var interval = null;
    // $('#sendOTP').click(function () {
    //     sendMobileOtpAjax();
    //
    // })

    $('#registerBtnTest').click(function (e) {
        if ($('#type_reg').val() == 'email')
        {
            if (emptyCheck('email', e))
            {
                IsEmail('email', e);
            }
        } else if  ($('#type_reg').val() == 'mobile') {
            emptyCheck('mobile_number', e)
            mobileNumberCheck($('#mobile_number').val(),e);
        }

        if ((emptyCheck('password', e))) {
            if (emptyCheck('confirmPassword', e)) {
                passwordCheck($('#password').val(), $('#confirmPassword').val(), e);
            }
        }

        emptyCheck('confirmPassword',e);
        mobileNumberCheck($('#mobile_number').val(),e);
        if (!($("input[id='privacyStatement']").prop('checked'))) {
            fields_check = false ;
            $("#privacyError").show();
        } else if($("input[id='privacyStatement']").prop('checked')) {
            fields_check = true ;
            $('#privacyError').hide();
        }

        var code = $('.iti__selected-dial-code').html() ;
        var iraq = '764' ;
        $('#privacyStatement').after(`<input type='hidden' name='country_code1' id='country_code1' value=${iraq}>`);

        // if($('#mobile_number').val().length == 8) {
        //     $('#mobile_number').after(`<p class='mobile_numbererror' style='color: red;'>Length of Mobile Number can't be greater then 8</p>`);
        // } else {
        //     $(".mobile_numbererror").empty();
        //     sendMobileOtpAjax()
        // }
        // var ajaxValidate = jQuery.ajax({
        //     url: '/amsociallogin/account/checkLogin',
        //     data: {
        //         'regi_email': email_address,
        //         'mobile': mobile,
        //         'country_code': country_code
        //     },
        //     async: true,
        //     type: 'POST',
        //     showLoader: true,
        //     success: function(result) {
        //         if (result.error) {
        //             /*if (grecaptcha.getResponse() == "") {
        //                 var message = $t('<div class="error field-error">recaptcha required</div>');
        //                 $('.g-recaptcha').after(message);
        //                 return false;
        //             } */
        //             if (mobile) {
        //                 if ($.trim(mobileNumber.val())) {
        //                     if (mobileNumber.intlTelInput('isValidNumber')) {
        //                         countryCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').dialCode);
        //                         sendMobileOtpAjax();
        //                         $('.createotp').prop('disabled', true);
        //                         return true;
        //                     }
        //                     var message = $t('Please enter a valid mobile number');
        //                     $('#mobile_number').after('<div class="error field-error">'+message+'.</div>');
        //                     return false;
        //
        //                 }
        //             } else {
        //                 var form = $("#form-validate");
        //                 registerwithmobile(form);
        //             }
        //         } else {
        //             console.log(result.type);
        //             if (result.type=='phone_number') {
        //                 if ($.trim(mobileNumber.val())) {
        //                     if (mobileNumber.intlTelInput('isValidNumber')) {
        //                         countryCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').dialCode);
        //                         var message = $t('There is already an account with this phone number.');
        //                         jQuery('#responce2').text(message);
        //                         setTimeout(function(){
        //                             window.location.href = "/customer/account/login/";
        //                         }, 10000);
        //                         return true;
        //                     }
        //                     var message = $t('Please enter a valid mobile number.');
        //                     $('#mobile_number').after('<div class="error field-error">' + message + '</div>');
        //                     return false;
        //
        //                 }
        //             } else {
        //                 var message = $t('There is already an account with this Email.');
        //                 jQuery('#responce2').text(message);
        //                 setTimeout(function(){
        //                     window.location.href = "/customer/account/login/";
        //                 }, 10000);
        //                 //window.location.href = "/customer/account/login/";
        //             }
        //         }
        //     }
        // });
    });

    function mobileNumberCheck(phoneNo,e) {

        if (phoneNo!="")
        {
            if(phoneNo.length > 7) {
                $('#mobile_number').after(`<p class='mobile_numbererror' style='color: red;'>Length of Mobile Number can't be greater then 7</p>`);
                e.preventDefault();
                fields_check = false ;
            } else {
                fields_check = true ;
                $(".mobile_numbererror").empty();
                // alert(fields_check);
                // if (fields_check)
                // {
                //     sendMobileOtpAjax();
                // }
            }
        }
    }

    function IsEmail(email,e) {
        $(`#emailError`).hide()
        var regex = /^([a-zA-Z0-9_\.\-\+])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
        if(!regex.test($('#email').val())) {
            $(`#email`).after("<p style='color: red;' id='emailError'>Enter a Valid Email</p>");
            e.preventDefault();
            fields_check = false ;
            return false;

        } else{
            $(`#emailError`).empty();
            fields_check = true ;
            return true;
        }
    }

    function passwordCheck(password,confirmPassword,e) {

        $(`#passwordError`).hide();
        $(`#confirmPasswordError`).hide();

        if (password != confirmPassword) {
            $(`#confirmPassword`).after("<p id='confirmPasswordError' style='color: red;'> Passwords don't match! </p>")
            e.preventDefault();
            fields_check = false ;
            return false;
        }
        else if (password == confirmPassword)
        {
            var format=  /^(?=.*\d)(?=.*[a-z])(?=.*[^a-zA-Z0-9])(?!.*\s).{8,15}$/;

            if (format.test(password) == false) {
                $(`#password`).after("<p id='passwordError' style='color: red;'> Password should contain: <br>  - Atleast 8 characters <br> - An Alphabet <br> - A Number <br> - A Special Character</p>");
                e.preventDefault();
                fields_check = false ;
                return false;
            } else {
                $(`#passwordError`).hide();
                return true;
            }
        }
        else {
            $(`#confirmPasswordError`).hide();
        }
    }

    function emptyCheck(thisptr,e) {
        $(`.${thisptr}error`).hide();
        if(!$(`#${thisptr}`).val()) {
            $(`#${thisptr}`).after(`<p class='${thisptr}error' style='color: red;'>This field can't be Empty</p>`);
            e.preventDefault();
            fields_check = false ;
            return false;
        }
        else {
            $(`.${thisptr}error`).hide();
            fields_check = true ;
            return true;
        }
    }

    function changeLoginUser(userInput, userName){
        $('.sparsh-user-name.sparsh-mobile-number').hide();
        userInput.click(function(){
            let inputValue = $(this).attr('value');
            let targetValue = $("." + inputValue);
            let user =  $('.sparsh-user-name');
            user.not(targetValue).hide();
            user.find('input').removeAttr('name');
            $(targetValue).show();
            $(targetValue).find('input').attr('name', userName);
        });
    }

    function setCountryDropdown(telInput, countryCode) {
        let countryCodeValue = countryCode.val();
        telInput.intlTelInput({
            separateDialCode: true,
            autoPlaceholder: false,
            formatOnDisplay: false,
            preventInvalidNumbers: true,
            preferredCountries: [],
            excludeCountries: ["il"],
            initialCountry: $.trim(countryCodeValue) ? countryCodeValue : 'auto',
            geoIpLookup: function(success, failure) {
                $.get("https://ipinfo.io", function() {}, "jsonp").always(function(resp) {
                    var countryCode = (resp && resp.country) ? resp.country : '';
                    success(countryCode);
                });
            },
            utilsScript: intlTelInputUtils
        });
    }

    function validateMobileNumber(telInput, countryCode) {
        $.validator.addMethod(
            'validate-mobile-number',
            function (value, element) {
                if ($.trim(telInput.val())) {
                    if (telInput.intlTelInput('isValidNumber')) {
                        countryCode.val(telInput.intlTelInput('getSelectedCountryData').dialCode);
                        return true;
                    }
                    return false;
                }
            },
            $.mage.__('Please enter a valid mobile number.')
        );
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
                var message = $t('PIN expired.');
                jQuery('#responce').text(message);
                $('.check_otp').prop('disabled', true);
            }
        }, 1000);
    }

    function sendMobileOtpAjax(resendFlag = 0) {
        jQuery('#responce').text('');
        clearInterval(interval);
        if (ajaxRequest && ajaxRequest.readyState != 4) {
            ajaxRequest.abort();
        }
        document.getElementById("otp_timer").innerHTML = "";
        var itemId = jQuery(".iti__selected-flag").text();
        var country_code = itemId.substring(1, itemId.length);
        // var formKey = $('input[name="form_key"]').val();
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
        alert($('#otp_url').val());
        //$('.check_otp').prop('disabled', true);
        var ajaxRequest = jQuery.ajax({
            url: $('#otp_url').val(),
            data: {
                'resend': resendFlag,
                // 'form_key': formKey,
                'mobile': mobile,
                'country_code': country_code
            },
            async: true,
            showLoader: true,
            type: 'POST',
            success: function(result) {

                console.log(result)
                $('.check_otp').removeProp('disabled');
                alert("check console for result");
                window.location.href = $('#otp_verify').val();
                alert("sdfeeeeeeeeeeeeeeeeeeeeeeeeeeesdf");
                $('#form-validate').hide();
                $('#OTPcontainer').show();
                // if (!result.error) {
                SetOTPTimer();
                //     jQuery("#notmobileotp").css("display", "none");
                //     jQuery("#otp_wrap").css("display", "block");
                //     var mobilenew = mobile.replace(/(\d{3})(.*)(\d{3})/, '$1******$3');
                //     jQuery(".user_number").text(mobilenew);
                // }
            },
            error: function(result) {
                $('.check_otp').removeProp('disabled');
            }
        });
    }

    function validatesOtp(otps = '') {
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
                if (!result.error) {
                    jQuery('#responce').text('');
                    jQuery('#responce1').text(result.message);
                    if (result.type == 'register') {
                        window.location.href = "customer/account/create/";
                    } else {
                        showAnimation();
                        var form = $("#form-validate");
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
                                /*window.setTimeout(function() {
                                    window.location.href = '/customer/account/login/';
                                }, 5000);*/
                                if (isSuccess) {
                                    sendLogOut();
                                    jQuery("#notmobileotp").css("display", "none");
                                    jQuery("#otp_wrap").css("display", "none");
                                    jQuery("#sussesspage").css("display", "block");
                                    //customer.setIsLoggedIn(true);
                                    //window.location.href = "customer/account/create/";
                                } else {
                                    sendLogOut();
                                    jQuery("#notmobileotp").css("display", "none");
                                    jQuery("#otp_wrap").css("display", "none");
                                    jQuery("#sussesspage").css("display", "block");
                                    // captchaLoad(response, form);
                                }
                                form.find('button.action').removeProp('disabled');
                            }
                        });

                    }
                } else {
                    jQuery('#responce').text(result.message);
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
        } else if (form.hasClass('form-create-account')) {
            //$.mage.__('Thank you for registering with us.');
            sendLogOut();
            jQuery('#responce1').text('');
            var message = $t('✔ Thank you for registering with us.');
            jQuery('#responce4').text(message);
            return false;
        } else {
            showDefaultMessage(form);
            sendLogOut();
            return false;
        }

        return true;
    }

    // function resendOTP() {
    //     if (!$('.resend_otp').hasClass('disabled')) {
    //         sendMobileOtpAjax(1);
    //     }
    // }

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

    function checkOTP() {
        var otps = $("input[name='otps[]']").map(function() {
            return $(this).val();
        }).get();
        otps = otps.join('');
        if ($('#otp_timer').text() == 'EXPIRED') {
            $('.resend_otp').removeClass('disabled');
            var message = $t('PIN expired.');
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

});
