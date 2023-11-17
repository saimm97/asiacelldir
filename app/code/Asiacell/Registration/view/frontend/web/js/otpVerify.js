define(['jquery','jquery/ui','countryCode', 'intlTelInput', 'intlTelInputUtils','mage/translate'],function($){

    $('.failingVerification').css('display','none');
    $('.resend_otp').css('display','none');
    sendMobileOtpAjax()
    var interval = null;

    $(".resend_otp,.resend_otp_failed").click(function(e) {
        // e.preventDefault();
        $('#otp_timer').empty();
        jQuery('#responce').text(' ');
        jQuery('#responce').empty();
        $('#otpMessage').text(`${$.mage.__("OTP has been sent again. Please Enter the OTP.")}`);
        var interval = null;
        resendOTP();
        return false;
    });

    $(".otp_verify").keyup(function (e) {
        if (e.which === 8) {
            var currentIndex = $('.otp_verify').index(this);
            if (currentIndex > 0) {
                $('.otp_verify').eq(currentIndex - 1).focus();
            }
        }
        if(isNumber(this.value)) {
            if (this.value.length == this.maxLength) {
                $(this).next('.otp_verify').focus();
            }
        }
    });

    $(".resend_otp_failed").click(function(e) {
        $('.loading-mask').hide();
    })


    function SetOTPTimer() {
        $('#otp_timer').show();
        // Set the date we're counting down to
        var currentDate = new Date();
        var countDownDate = new Date(currentDate.getTime() + 60000).getTime();
        window.clearInterval(interval);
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
            document.getElementById("otp_timer").innerHTML = seconds + $.mage.__(" seconds ");

            // If the count down is finished, write some text

            if (distance < 0) {
                clearInterval(interval);
                document.getElementById("otp_timer").innerHTML = " ";
                if ($('.resend_otp_failed').is(':hidden')) {
                    $('.resend_otp').css('display','block');
                }
                var message = $.mage.__("EXPIRED");
                jQuery('#responce').text(message);
                $('.check_otp').prop('disabled', true);
            }
        }, 1000);
    }

    $(".submit_otp").click(function(e) {
        e.preventDefault();
       if($('#otp_timer').text() !=' ') {
           checkOTP();
       }
        return false;
    });

    // $('.submit_otp').click(function (e) {
    //     validatesOtp()
    // })
    //
    function checkOTP() {
        // var otps = $("input[name='otp_verify_btn[]']").map(function() {
        //     return $(this).val();
        // }).get();
        var otps = $('#otp1').val() + $('#otp2').val() + $('#otp3').val() + $('#otp4').val() ;

        if (/\D/.test(otps)) {
            alert("Please Enter Digits only in OTP ");
        }
        else {
            // otps = otps.join('');
            if ($('#otp_timer').text() == $.mage.__("EXPIRED")) {
                $('.resend_otp').removeClass('disabled');
                var message = $.mage.__("EXPIRED");
                jQuery('#responce').text(message);
            } else {
                // if (otps != "" && $.isNumeric(otps) && otps > 0) {
                validatesOtp(otps);
                // } else {
                //     var message = 'Please enter a valid number.';
                //     jQuery('#responce').text(message);
                // }
            }
        }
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
        var customerEmail = $('#customerEmail').val();

        var ajaxValidate = jQuery.ajax({
            url: $('#verifyAction').val(),
            data: {
                'mobile': mobile,
                'otp_verify': otps,
                'form_key': formKey,
                // 'type': type,
                // 'country_code': country_code,
                // 'login_with': login_with,
                'customerEmail': customerEmail,
            },
            async: true,
            showLoader: true,
            type: 'GET',
            success: function(result) {
                console.log(result)
                if (result.success) {
                    $('#response').text(result.message);
                    window.location.href = result.url ;
                } else if (result.error) {
                    // $('#response').text(result.message);
                    $('.resend_otp').css('display','none');
                    $('.failingVerification').css('display','block');
                    $('.loading-mask').hide();
                    $("#otp_timer").hide();
                    // sendMobileOtpAjax();
                }
            },
            error: function(result) {
                $('#response').text(result.message);
                $('.check_otp').removeProp('disabled');
                $('body').trigger('processStop');
            }
        });

    }
    function resendOTP() {
        $('.resend_otp').css('display','none');
        $('.failingVerification').css('display','none');
        $('.submit_otp').show();
        // if (!$('.resend_otp').hasClass('disabled')) {
        sendMobileOtpAjax(1);
        document.getElementById("otp_timer").innerHTML = '';
        SetOTPTimer();
        // }
    }

    function sendMobileOtpAjax(resendFlag = 0) {
        jQuery('#responce').text('');
        clearInterval(interval);
        if (ajaxRequest && ajaxRequest.readyState != 4) {
            ajaxRequest.abort();
        }
        document.getElementById("otp_timer").innerHTML = "";
        var itemId = jQuery(".iti__selected-flag").text();
        var country_code = $('#country_code').val();
        var customerEmail = $('#customerEmail').val();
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
        //$('.check_otp').prop('disabled', true);
        var ajaxRequest = jQuery.ajax({
            url: $('#otp_url').val(),
            data: {
                'resend': resendFlag,
                'form_key': formKey,
                'mobile': mobile,
                'customerEmail': customerEmail,
                'country_code': country_code
            },
            async: true,
            showLoader: true,
            type: 'GET',
            success: function(result) {

                console.log(result)
                if(result.success)
                    $('.check_otp').removeProp('disabled');
                // window.location.href = $('#otp_verify').val();
                $('#form-validate').hide();
                $('#OTPcontainer').show();
                // if (!result.error) {
                SetOTPTimer();
                $('.loading-mask').hide();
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

    function numberCheck(selector,e) {
        if(/^\d+$/.test(selector.val())) {
            return true;
        } else {
            e.preventDefault();
            return false;
        }
    }

    function isNumber(number) {
        var numberRegex =  /^([0-9+])/ ;
        if(numberRegex.test(number)) {
            return true ;
        } else {
            return false ;
        }

    }

});
