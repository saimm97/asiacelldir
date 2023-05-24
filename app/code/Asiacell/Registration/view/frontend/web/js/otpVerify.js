define(['jquery','jquery/ui','countryCode', 'intlTelInput', 'intlTelInputUtils'],function($){

    SetOTPTimer();

    $(".resend_otp").click(function(e) {
        e.preventDefault();
        resendOTP();
        return false;
    });
    function SetOTPTimer()
    {
        $('.resend_otp').hide();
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
                $("#otp_timer").innerHTML = "EXPIRED";
                $('.resend_otp').show();
                // var message = $t('PIN expired.');
                $('#responce').text("PIN Expired");
                $('.check_otp').prop('disabled', true);
            }
        }, 1000);
    }

    $(".check_otp").click(function(e) {
        e.preventDefault();
        checkOTP();
        return false;
    });
    function checkOTP() {
        var otps = $("input[name='otp_verify_btn[]']").map(function() {
            return $(this).val();
        }).get();
        otps = otps.join('');
        if ($('#otp_timer').text() == 'EXPIRED') {
            $('.resend_otp').removeClass('disabled');
            var message = 'PIN expired.';
            jQuery('#responce').text(message);
        } else {
            alert(otps);
            if (otps != "" && $.isNumeric(otps) && otps > 0) {
                validatesOtp(otps);
            } else {
                var message = 'Please enter a valid number.';
                jQuery('#responce').text(message);
            }
        }
    }

    function validatesOtp(otps = '') {
        alert("zxczxcxzc")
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
            url: $('#verifyAction').val(),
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

    function resendOTP() {
        if (!$('.resend_otp').hasClass('disabled')) {
            sendMobileOtpAjax(1);
        }
    }

});
