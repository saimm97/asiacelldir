define(['jquery','jquery/ui','countryCode', 'intlTelInput', 'intlTelInputUtils','mage/translate'],function($){
    "use strict";

    $(document).ready(function(){
        $('.img-container').hide();
        $('.iti__selected-dial-code').text('+964');
        $(".zeroBeginningError").css('display','none')
        $("#mobile_number").on("input", function() {
            $(".zeroBeginningError").css('display','none')
            let inputValue = $(this).val();
            if (inputValue.startsWith('0')) {
                $(".zeroBeginningError").css('display','block')
                inputValue = inputValue.substring(1);
                $(this).val(inputValue);
            }
        });

    })

    $('#OTPcontainer').hide();
    $("#privacyError").css('display','none');
    $('#nameError').css('display','none');
    $('.mobileFormatError').css('display','none');
    $('.mobileLengthError').css('display','none');
    $('#emailError').css('display','none');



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
            if(emptyCheck('mobile_number', e)){
                mobileNumberCheck($('#mobile_number').val(),e)
            }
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
            if ($('#email').val()!="" && mobileNumberCheck($('#mobile_number').val(),e) && privacyCheck(e)) {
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
            if(phoneNo.length > 10) {
                $('.mobileLengthError').css('display','block');
                e.preventDefault();
                return false;
            } else if (phoneNo.length === 10) {
                $('.mobileLengthError').css('display','none');
                if (!numbers.test(phoneNo)) {
                    $('.mobileFormatError').css('display','block');
                    e.preventDefault();
                    return false;
                }
                else {
                    $(".mobileFormatError").css('display','none');
                    return true;
                }
            } else  if (phoneNo.length < 10) {
                $('.mobileLengthError').css('display','block');
                e.preventDefault();
                return false;
            }
        }
    }

    function IsEmail(email,e) {
        // var regex = /^([a-zA-Z0-9+])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
        var regex = /^\w+([\.-]?\w+)*@\w+([\.-]?\w+)*(\.\w{2,3})+$/;
        if(!regex.test($('#email').val())) {
            $('#emailError').css('display','block');
            e.preventDefault();
            return false;
        } else{
            $('#emailError').css('display','none');
            return true;
        }
    }

    function passwordCheck(password,confirmPassword,e) {

        $(`#passwordError`).css('display','none');
        $(`#confirmPasswordError`).css('display','none');

        if (password != confirmPassword) {
            $(`#confirmPassword`).after(`<p id='confirmPasswordError' style='color: #e02b27; font-size: 1.2rem;'> ${$.mage.__("Passwords don't match!")} </p>`)
            e.preventDefault();
            return false;
        }
        else if (password == confirmPassword)
        {
            var format=  /^(?=.*\d)(?=.*[a-z])(?=.*[^a-zA-Z0-9])(?!.*\s).{8,15}$/;

            if (format.test(password) == false) {
                $(`#password`).after(`<p id='passwordError' style='color: #e02b27; font-size: 1.2rem;'> ${$.mage.__("Password should contain:")} <br>  - ${$.mage.__("At least 8 characters")} <br> - ${$.mage.__("An Alphabet")} <br> - ${$.mage.__("A Number")} <br> - ${$.mage.__("A Special Character")}</p>`);
                e.preventDefault();
                return false;
            } else {
                $(`#passwordError`).css('display','none');
                return true;
            }
        }
        else {
            $(`#confirmPasswordError`).css('display','none');
        }
    }

    function emptyCheck(thisptr,e) {
        $(`.${thisptr}error`).css('display','none');
        if(!$(`#${thisptr}`).val()) {
            $(`#${thisptr}`).after(`<p class='${thisptr}error' style='color: #e02b27; font-size: 1.2rem;'>${$.mage.__("This field can't be Empty")}</p>`);
            e.preventDefault();
            return false;
        }
        else {
            $(`.${thisptr}error`).css('display','none');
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
             allowDropdown:false,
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

    function showPassword(selector) {
        if( selector[0].type == 'password') {
            selector[0].type = 'text' ;
        } else {
            selector[0].type = 'password';
        }
    }

    function privacyCheck(e)
    {
         $('#privacyError').css('display','none');
            return true;

    }

    function validName(e) {
        let nameReg = /^[A-Za-z ]+$/ ;
        if ($('#firstname').val()!="" && (nameReg.test($('#firstname').val())== false)) {
            $('#nameError').css('display','block');
            e.preventDefault();
            return false;
        } else {
            $('#nameError').css('display','none');
            return true;
        }
    }

});
