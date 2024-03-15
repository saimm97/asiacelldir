define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'mage/url',
    'mage/validation',
    'mage/translate',
    'intlTelInput',
    'intlTelInputUtils'
], function($,modal,url){
    "use strict";

    function main(config, element) {
        var baseurl= config.baseurl;
        var customerEmail = config.customerEmail;
        var options = {
            type: 'popup',
            responsive: true,
            innerScroll: false,
            clickableOverlay: false,
            buttons: [],
            opened: function($Event) {
                $('.modal-header button.action-close', $Event.srcElement).hide();
            },
            keyEventHandlers: {
                escapeKey: function () { return; }
            }
        };

        var popup = modal(options, $('#social-media-popup-modal'));
        $( document ).ready(function() {
            // Check all validation
            $("#social-media-popup-modal").modal("openModal");
            $("#social-media-popup-modal #otp_wrap").hide();
            $("#social-media-form-validate .mobile-format-error").hide();
            $("#social-media-form-validate .mobile-length-error").hide();
            $("#social-media-form-validate .zero-beginning-error").hide();
            $("#social-media-form-validate .existing-customer-error").hide();
            $("#social-media-form-validate #otp-send").attr("disabled", true);

            $(document).on("input", "#mobile_number", function(event) {
                var mobileNumber = $(this).val();
                if (mobileNumber.startsWith('0')) {
                    $("#social-media-form-validate .zero-beginning-error").show();
                    mobileNumber = mobileNumber.substring(1);
                    $(this).val(mobileNumber);
                    return false;
                } else if (mobileNumber.startsWith(' ')) {
                    $("#social-media-form-validate .zero-beginning-error").hide();
                    mobileNumber = mobileNumber.substring(1);
                    $(this).val(mobileNumber);
                    return false;
                } else {
                    $("#social-media-form-validate .zero-beginning-error").hide();
                }

                if (mobileNumber.length > 0) {
                    var mobileNumberInput = $("#mobile_number");
                    setCountryDropdown(mobileNumberInput);
                    $('#social-media-form-validate .d-block .iti__flag-container').show();
                } else {
                    $('#social-media-form-validate .d-block .iti__flag-container').hide();
                }

                if (mobileNumber.length == '10') {
                    var customerMobileCheck = url.build('sociallogin/popup/checkMobile/');                    
                    $.ajax({
                        method: "POST",
                        url: customerMobileCheck,                        
                        data: {
                            newMobileNumber: mobileNumber
                        },
                        success: function(response){
                            if (response.isExistingCustomer == true) {
                                $("#social-media-form-validate .existing-customer-error").empty().show().html(`<span class="error message">${$.mage.__("Mobile number already registered")}</span>`).delay(3000).fadeOut(300);
                                $("#social-media-form-validate div.otp-send #otp-send").remove();
                                //$("#social-media-form-validate #otp-send").attr("disabled", true);
                                return false;
                            } else {
                                $("#social-media-form-validate .existing-customer-error").empty().show().html(`<span class="success message">${$.mage.__("Mobile number is available")}</span>`).delay(3000).fadeOut(300);
                                $("#social-media-form-validate div.otp-send").empty().append(`<button id="otp-send" type="submit">${$.mage.__("Send OTP")}</button>`)
                                //$("#social-media-form-validate #otp-send").attr("disabled", false);
                            }
                        }
                    });
                } else {
                    $("#social-media-form-validate div.otp-send #otp-send").remove();
                    $("#social-media-form-validate #otp-send").attr("disabled", true);
                }
            });

            function setCountryDropdown(telInput) {
                telInput.intlTelInput({
                    allowDropdown: false,
                    separateDialCode: true,
                    autoPlaceholder: false,
                    formatOnDisplay: false,
                    preventInvalidNumbers: true,
                    preferredCountries: [],
                    excludeCountries: ["il"],
                    initialCountry: "964",
                    utilsScript: intlTelInputUtils
                });
            }

            $("#social-media-form-validate").submit(function(event){
                event.preventDefault();
                var mobileNumber = $(this).find("#mobile_number").val();
                var mobileNumberRegEx = /^[0-9]+$/ ;
                if (mobileNumber.length > 10 || mobileNumber.length < 10) {
                    $(this).find(".mobile-length-error").show().delay(3000).fadeOut(300);
                    return false;
                } else {
                    $(this).find(".mobile-length-error").hide();
                    if (mobileNumberRegEx.test(mobileNumber)) {
                        $(this).find(".mobile-format-error").hide();
                    } else {
                        $(this).find(".mobile-format-error").show().delay(3000).fadeOut(300);
                        return false;
                    }
                }
                generateOtpForMobileNumber(mobileNumber, 0);
            });

            $("#otp_wrap .resend_otps").click(function(event){
                if (!$(this).hasClass('disabled')) {
                    var mobileNumber = $("#social-media-form-validate #mobile_number").val();
                    generateOtpForMobileNumber(mobileNumber, 1);
                }
            });

            $("#otp_wrap .change_number").click(function(e){
                $("#social-media-form-validate").show();
                $("#social-media-popup-modal #otp_wrap").hide();
            });

            function generateOtpForMobileNumber(mobileNumber, resendOtpCount) {
                $("#otp_wrap #is_otp_expired").val(0);
                //var generateOtpUrl = url.build('sociallogin/popup/generateOtp');
                var generateOtpUrl = url.build('otp/index/index');
                var hideMobileNumber = mobileNumber.replace(/(\d{1})(.*)(\d{3})/, '****$3')
                var formKey = $('input[name="form_key"]').val();
                var successMessage;
                var errorMessage = $.mage.__("Something went wrong. Please try again later.");
                $('#otp_wrap .user_number').text(hideMobileNumber);
                $('#otp_wrap .resend_otps').addClass("disabled");
                $.ajax({
                    method: "GET",
                    url: generateOtpUrl,
                    async: true,
                    showLoader: true,
                    /* data: {
                        countryCode: "+964",
                        newMobileNumber: mobileNumber,
                        resendOtpCount: resendOtpCount
                    }, */
                    data: {
                        'resend': resendOtpCount,
                        'form_key': formKey,
                        'mobile': mobileNumber,
                        'customerEmail': customerEmail,
                        'country_code': "+964"
                    },
                    success: function(response){
                        if (response.success == true) {
                            $("#social-media-form-validate").hide();
                            $("#social-media-popup-modal #otp_wrap").show();
                            if (resendOtpCount == '1') {
                                successMessage = $.mage.__("OTP has been sent again. Please Enter the OTP");
                                $("#otp_wrap #otpmessages").empty().html('<p class="success message">' + successMessage + '</p>');
                            } else {
                                successMessage = $.mage.__("Enter the OTP received on your mobile number");
                                $("#otp_wrap #otpmessages").empty().html('<p class="success message">' + successMessage + '</p>');
                            }
                            SetOTPTimer();
                        } else {
                            $("#otp_wrap #otpmessages").empty().html('<p class="success message">' + errorMessage + '</p>');
                        }
                    },
                    error: function(response) {
                        $("#otp_wrap #otpmessages").empty().html('<p class="error message">' + errorMessage + '</p>');
                    }
                });
            }

            function SetOTPTimer() {
                // Set the date we're counting down to
                var currentDate = new Date();
                var countDownDate = new Date(currentDate.getTime() + 60000).getTime();
    
                // Update the count down every 1 second
                var interval = setInterval(function() {
    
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
                    // document.getElementById("otp_timers").innerHTML = minutes + "." + seconds;
                    document.getElementById("otp_timers").innerHTML = seconds + $.mage.__(" seconds ");
    
                    // If the count down is finished, write some text
                    if (distance < 0) {
                        clearInterval(interval);
                        document.getElementById("otp_timers").innerHTML = $.mage.__("EXPIRED");
                        $("#otp_wrap .resend_otps").removeClass("disabled");
                        $("#otp_wrap #is_otp_expired").val("1");
                    }
                }, 1000);
            }

            $("#otp_wrap .verify_otp").click(function(event) {
                $("#otp_wrap #otpmessages").html('');
                var otp1 = $("#otp_wrap #myinputs1").val();
                var otp2 = $("#otp_wrap #myinputs2").val();
                var otp3 = $("#otp_wrap #myinputs3").val();
                var otp4 = $("#otp_wrap #myinputs4").val();

                if (otp1 == "") {
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("otp is required")}</span>`);
                    return false;
                }
                if (otp2 == "") {
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("otp is required")}</span>`);
                    return false;
                }
                if (otp3 == "") {
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("otp is required")}</span>`);
                    return false;
                }
                if (otp4 == "") {
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("otp is required")}</span>`);
                    return false;
                }

                var comninedOtp = otp1 + otp2 + otp3 + otp4;
                var isOtpExpired = $("#otp_wrap #is_otp_expired").val();
                if (isOtpExpired == "1") {
                    $('#otp_wrap .resend_otps').removeClass('disabled');
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("otp is required")}</span>`);
                    return false;
                } else {
                    if (comninedOtp != "" && $.isNumeric(comninedOtp) && comninedOtp > 0 && isOtpExpired != '1') {
                        validatesOtp(comninedOtp);
                    } else {
                        $('.otp-fields-box').after(`<span class="error">${$.mage.__("Please enter a valid number.")}</span>`);
                    }
                }
            });

            function validatesOtp(comninedOtp) {
                if (validateOtpAjax && validateOtpAjax.readyState != 4) {
                    validateOtpAjax.abort();
                }
                $("#otp_wrap #otpmessages").html('');
                var mobileNumber = $("#social-media-form-validate #mobile_number").val();
                var validateOtpUrl = url.build('sociallogin/popup/validateOtp');
                var validateOtpAjax = $.ajax({
                    method: 'POST',
                    url: validateOtpUrl,
                    data: {
                        'mobile_number': mobileNumber,
                        'user_otp': comninedOtp,
                        'country_code': "+964",
                        'customer_email': customerEmail
                    },
                    success: function(response) {
                        console.log(response);
                        if (response.success == true) {
                            $("#otp_wrap #otpmessages").empty().html('<p class="success message">' + response.message + '</p>');
                            $("#otp_wrap .verify_otp").attr("disabled", true);
                            setTimeout(function(event){
                                $("#otp_wrap .verify_otp").attr("disabled", false);
                                $("#social-media-popup-modal #otp_wrap").hide();
                                window.location.replace(baseurl);
                            }, 3100);
                        } else {
                            $("#otp_wrap #otpmessages").empty().html('<p class="error message">' + response.message + '</p>');
                        }
                    },
                    error: function(response) {
                        $("#otp_wrap #otpmessages").empty().html('<p class="error message">' + response.message + '</p>');
                    }
                });
            }
        });
    };
    return main;
});
