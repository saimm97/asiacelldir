define([
    'jquery',
    'countryCode'
], function ($, countryCode) {
    'use strict';

    let mobileNumber = $('#mobile_number'),
    regi_email = $('#regi_email'),
        countryCodeInput = $('input[name="country_code"]');
    $(".zeroBeginningError").css('display','none')
    $("#mobile_number").on("input", function() {
        $(".zeroBeginningError").css('display','none')
        let inputValue = $(this).val();
        if (inputValue.startsWith('0')) {
            $(".zeroBeginningError").css('display','block').css("color","red")
            $(".zeroBeginningError").css('display','block')
            inputValue = inputValue.substring(1);
            $(this).val(inputValue);
        }
    });

    if($('.sparsh-mobile-number-login-option').length) {
        countryCode.changeLoginUser($('input[name="user_option"]'), 'login[username]');
    }
    countryCode.setCountryDropdown(mobileNumber, countryCodeInput);
    countryCode.validateMobileNumber(mobileNumber, countryCodeInput);

    mobileNumber.blur(function() {
        if ($.trim(mobileNumber.val())) {
            countryCodeInput.val(mobileNumber.intlTelInput('getSelectedCountryData').dialCode)
        }
    });

    countryCode.setCountryDropdown(regi_email, countryCodeInput);
    countryCode.validateMobileNumber(regi_email, countryCodeInput);
    $('.dropdown_wrap .iti__flag-container').css('display', 'none');
    $('#regi_email').css('padding-left', '15px');
    regi_email.blur(function() {
        if ($.trim(regi_email.val()) && $.isNumeric(regi_email.val())) {
            countryCodeInput.val(regi_email.intlTelInput('getSelectedCountryData').dialCode)
        }
    });
});
