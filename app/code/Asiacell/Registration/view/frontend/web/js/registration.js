define(['jquery','jquery/ui','countryCode', 'intlTelInput', 'intlTelInputUtils'],function($){
    "use strict";

    $(document).ready(function(){
        $('.iti__selected-dial-code').text('+964');
    })

    $('#OTPcontainer').hide();
    $("#privacyError").hide();
    $('#nameError').hide();
    $('.mobileFormatError').hide();
    $('.mobileLengthError').hide();
    $('#emailError').hide();


    $('#showConfirmPassword').click(function () {
        showPassword($('#confirmPassword'));
    })

    $('#showPassword').click(function () {
        showPassword($('#password'));
    })

    console.log($('input[name="country_code"]'));
    let mobileNumber = $('#mobile_number'),
        regi_email = $('#email'),
        countryCodeInput = $('input[name="country_code"]');

    setCountryDropdown(mobileNumber, countryCodeInput);
    validateMobileNumber(mobileNumber, countryCodeInput);

    mobileNumber.blur(function() {
        if ($.trim(mobileNumber.val())) {
            countryCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').dialCode);
            validateMobileNumber(mobileNumber, countryCodeInput);
        }
    });
    var interval = null;
    var countryCodeSelected = $('.iti__selected-flag').text();

    $('#registerBtnTest').click(function (e) {
        if ($('#type_reg').val() == 'email')
        {  emptyCheck('firstname',e);
            validName(e);
            if (emptyCheck('email', e)) {
                IsEmail('email', e);
            }
            mobileNumberCheck($('#mobile_number').val(),e)
        } else if  ($('#type_reg').val() == 'mobile') {
            if (emptyCheck('mobile_number', e) && mobileNumberCheck($('#mobile_number').val(),e) && privacyCheck(e))
            {
                $('#country_code_selected').val(countryCodeSelected);

                $('#form-validate').submit();
            }
        } else if  ($('#type_reg').val() == 'default') {

            emptyCheck('firstname',e);
            validName(e);
            if (emptyCheck('mobile_number', e) && validName(e) &&  emptyCheck('firstname',e)  && mobileNumberCheck($('#mobile_number').val(),e) && privacyCheck(e))
            {
                $('#country_code_selected').val(countryCodeSelected);
                if($('#email').val()=="") {
                    $('#form-validate').submit();
                }
            }
            if ($('#email').val()!="" && mobileNumberCheck($('#mobile_number').val(),e)) {
                if(IsEmail('email', e)) {
                    $('#form-validate').submit();
                }
            }
        }

        if ((emptyCheck('password', e))) {
            if (emptyCheck('confirmPassword', e)) {
                passwordCheck($('#password').val(), $('#confirmPassword').val(), e);
            }
        }

        validName(e);

        emptyCheck('confirmPassword',e);
        // mobileNumberCheck($('#mobile_number').val(),e);
        privacyCheck(e);
        var code = $('.iti__selected-dial-code').html() ;
        var iraq = '764' ;
        $('#privacyStatement').after(`<input type='hidden' name='country_code1' id='country_code1' value=${iraq}>`);
    });

    function mobileNumberCheck(phoneNo,e) {

        if (phoneNo!="")
        {
            var numbers = /^[0-9]+$/ ;
            if(phoneNo.length > 7) {
                $('.mobileLengthError').show();
                e.preventDefault();
                return false;
            } else if (phoneNo.length === 7) {
                $('.mobileLengthError').hide();
                if (!numbers.test(phoneNo)) {
                    $('.mobileFormatError').show();
                    e.preventDefault();
                    return false;
                }
                else {
                    $(".mobileFormatError").hide();
                    return true;
                }
            } else  if (phoneNo.length < 7) {
                $('.mobileLengthError').show();
                e.preventDefault();
                return false;
            }
        }
    }

    function IsEmail(email,e) {
        // var regex = /^([a-zA-Z0-9+])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
        var regex = /^\w+([\.-]?\w+)*@\w+([\.-]?\w+)*(\.\w{2,3})+$/;

        if(!regex.test($('#email').val())) {
            $('#emailError').show();
            e.preventDefault();
            return false;
        } else{
            $('#emailError').hide();
            return true;
        }
    }

    function passwordCheck(password,confirmPassword,e) {

        $(`#passwordError`).hide();
        $(`#confirmPasswordError`).hide();

        if (password != confirmPassword) {
            $(`#confirmPassword`).after("<p id='confirmPasswordError' style='color: red;'> Passwords don't match! </p>")
            e.preventDefault();
            return false;
        }
        else if (password == confirmPassword)
        {
            var format=  /^(?=.*\d)(?=.*[a-z])(?=.*[^a-zA-Z0-9])(?!.*\s).{8,15}$/;

            if (format.test(password) == false) {
                $(`#password`).after("<p id='passwordError' style='color: red;'> Password should contain: <br>  - At least 8 characters <br> - An Alphabet <br> - A Number <br> - A Special Character</p>");
                e.preventDefault();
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
            return false;
        }
        else {
            $(`.${thisptr}error`).hide();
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
            initialCountry: "964",
            // geoIpLookup: function(success, failure) {
            //     $.get("https://ipinfo.io", function() {}, "jsonp").always(function(resp) {
            //         var countryCode = (resp && resp.country) ? resp.country : '';
            //         success(countryCode);
            //     });
            // },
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
    function showPassword(selector) {
        if( selector[0].type == 'password') {
            selector[0].type = 'text' ;
        } else {
            selector[0].type = 'password';
        }
    }

    function privacyCheck(e)
    {
        if (!($("input[id='privacyStatement']").prop('checked'))) {
            $("#privacyError").show();
            e.preventDefault();
            return false;
        } else if($("input[id='privacyStatement']").prop('checked')) {
            $('#privacyError').hide();
            return true;
        }
    }

    function validName(e) {
        let nameReg = /^[A-Za-z ]+$/ ;
        if ($('#firstname').val()!="" && (nameReg.test($('#firstname').val())== false)) {
            $('#nameError').show();
            e.preventDefault();
            return false;
        } else {
            $('#nameError').hide();
            return true;
        }
    }

});
