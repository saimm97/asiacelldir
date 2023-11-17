define(['jquery','mage/url','mage/validation','mage/translate'], function ($, url) {
    'use strict';

    return function () {
        url.setBaseUrl(BASE_URL);
            var interval  = null;
        $('.wk-list-container-class').removeClass('vendor-otp-section');
        var dtToday = new Date();
        var month = dtToday.getMonth() + 1;
        var day = dtToday.getDate();
        var year = dtToday.getFullYear();
        if(month < 10)
            month = '0' + month.toString();
        if(day < 10)
            day = '0' + day.toString();
        var maxDate = year + '-' + month + '-' + day;
        $('#validity_registration').attr('min', maxDate);

        $(document).on("change",'.upload_document_file', function(){
        var fileExtension = ['pdf','doc','xls','docx'];
        if ($.inArray($(this).val().split('.').pop().toLowerCase(), fileExtension) == -1) {
            $(this).next().text($.mage.__('Invalid Format! Format Must Be pdf, doc, xls or docx.')).show();
            $(this).replaceWith($(this).val('').clone(true));
        }else{
            if (this.files[0].size > 2097152) {
                if ($(".mage-error").length) {
                    $(this).next().next().text("Sorry!! Max allowed file size is 2MB").show();
                } else {
                    $(this).next().text("Sorry!! Max allowed file size is 2MB").show();
                }
                $(this).replaceWith($(this).val('').clone(true));
            } else {
                if ($(".mage-error").length) {
                    $(this).next().next('.file-error').hide();
                } else {
                    $(this).next('.file-error').hide();
                }
            }
        }
        });

             $(document).on("input", "#mobile_number", function(event) {
                event.preventDefault();
                var mobileCheckUrl =url.build('user/vendor/mobilecheck/');
                var inputValue = $(this).val();
                if (inputValue.indexOf('@') != -1 || !$.isNumeric(inputValue)) {
                    console.log("input not valid mobile number");
                }else{
                    var country= $("#country_code").val();
                    var vmobile = $("#mobile_number").val();
                    if (vmobile.length == 10) {
                    $.ajax({
                        method:"POST",
                        url: mobileCheckUrl,
                        type: 'POST',
                        data:{
                            countrycode:country,
                            mobile:vmobile
                        },
                        success: function(data){
                            console.log(data);
                        if (data.customer == true) {
                            console.log(" mobile not exist");
                            $('#check').removeClass("success");
                            $('#check').addClass("error");
                            $('#check').empty().show().html(data.message).delay(3000).fadeOut(300);
                        }else{
                           console.log(" mobile exist");
                           $('#check').removeClass("error");
                           $('#check').addClass("success");
                        $('#check').empty().show().html(data.message).delay(3000).fadeOut(300);
                        }
                        }
                      });
                    }
                }
            });
            $("#otp-send").click(function(e) {
                e.preventDefault();
                var dataForm = $('#form-validate');
                dataForm.mage('validation', {});
                var status = dataForm.validation('isValid');
                var mobile = $("#mobile_number").val();
                var country= $("#country_code").val();
                var mobnumber= country+mobile;
                if (mobile.length != 10 && mobile != "") {
                    $('#submiterr').empty().show().html('Please enter the valid mobile number').delay(3000).fadeOut(300);
                    return false;
                }
                if (status) {
                    $('#mobile').val(mobile);
                   $("#vendor-reg").css("display", "none");
                   $("#otp_wrap").css("display", "block");
                   $(".wk-list-container-class").addClass('vendor-otp-section');
                   $('.user_number').text(mobnumber);
                   var otpapiresponce = otpapisend();
                }

            });
        $(".change_number").click(function(e) {
            e.preventDefault();
            $('.wk-list-container-class').removeClass('vendor-otp-section');
            $("#otp_wrap").css("display", "none");
            $("#vendor-reg").css("display", "block");
        });
        $(".resend_otps").click(function(e) {
            if (!$('.resend_otps').hasClass('disabled')) {
                otpapisend(1);
            }
        });
        function otpapisend(resendFlag = 0) {
            if (ajaxRequest && ajaxRequest.readyState != 4) {
                ajaxRequest.abort();
            }
            //$(".error").remove();
            $("#nameresponce6").html('');
            clearInterval(interval);
            document.getElementById("otp_timers").innerHTML = "";
            $('.resend_otps').addClass('disabled');
            var mobilenumber = $('#mobile_number').val(); console.log(mobilenumber);
            var countrycode = $("#country_code").val();
            var cmobilenumber = mobilenumber;
            $('.myinputs').val('');
            $('.check_otp1').prop('disabled', true);
            $("#nameresponce6").html(`<p class="success message">${$.mage.__("Sending the OTP to your Mobile Number")}</p>`);
             var siteurl = url.build('user/vendor/generateotp');
            var ajaxRequest = jQuery.ajax({
                type: 'POST',
                url: siteurl,
                data: {
                    countrycode: countrycode,
                    cmobilenumber: cmobilenumber,
                    resend: resendFlag
                },
                async: true,
                dataType: 'json',
                success: function(response) {
                    console.log(response);
                    $('.check_otp1').prop('disabled', false);
                    if (response.status == 'success') {
                        $("#nameresponce6").html('<p class="success message">' + response.message + '</p>');
                        SetOTPTimer();
                    } else {
                        $("#nameresponce6").html('<p class="error message">' + response.message + '</p>');
                    }
                },
                error: function(result) {
                    $("#nameresponce6").html('<p class="error message">' + result.message + '</p>');
                    $('.check_otp1').removeProp('disabled');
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
                // document.getElementById("otp_timers").innerHTML = minutes + "." + seconds;
                document.getElementById("otp_timers").innerHTML = seconds + $.mage.__(" seconds ");

                // If the count down is finished, write some text
                if (distance < 0) {
                    clearInterval(interval);
                    document.getElementById("otp_timers").innerHTML = $.mage.__("Timer is up.");
                    $('.resend_otps').removeClass('disabled');
                }

            }, 1000);
        }
        $('.check_otp1').click(function(e) {
            $(".error").remove();
            $("#nameresponce6").html('');
            var otp1 = $('#myinputs1').val();
            var otp2 = $('#myinputs2').val();
            var otp3 = $('#myinputs3').val();
            var otp4 = $('#myinputs4').val();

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
            var otp = otp1 + otp2 + otp3 + otp4;
            if ($('#otp_timers').text() == $.mage.__("Timer is up.")) {
                $('.resend_otps').removeClass('disabled');
                $('.otp-fields-box').after(`<span class="error">${$.mage.__("otp is required")}</span>`);
                return false;
            } else {
                if (otp != "" && $.isNumeric(otp) && otp > 0) {
                    validatesOtp(otp);
                } else {
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("Please enter a valid number.")}</span>`);
                }
            }

        });
        $(".myinputs").keyup(function (e) {
            if (e.which === 8) {
                var currentIndex = $('.myinputs').index(this);
                if (currentIndex > 0) {
                    $('.myinputs').eq(currentIndex - 1).focus();
                }
            }
            if (this.value.length == this.maxLength) {
                $(this).next('.myinputs').focus();
            }
        });
        function validatesOtp(otps) {
        if (ajaxValidate && ajaxValidate.readyState != 4) {
            ajaxValidate.abort();
        }
        $('.check_otp1').prop('disabled', true);
        $("#nameresponce6").html('');
        $(".error").remove();

        var country_code = $('#country_code').val();
        var mobile_number = $('#mobile_number').val();
        var siteurl = url.build('user/vendor/validateotp');
        var ajaxValidate = jQuery.ajax({
            url: siteurl,
            data: {
                'mobile_number': mobile_number,
                'user_otp': otps,
                'country_code': country_code
            },
            async: true,
            type: 'POST',
            dataType: 'json',
            success: function(result) {
                console.log(result);

                if (!result.error) {
                    $('.check_otp1').prop('disabled', true);
                    $("#otp_wrap").css("display", "none");
                    $('.wk-list-container-class').removeClass('vendor-otp-section');
                      $("#vendor-reg").css("display", "block");
                    $("#otp-verify").html('<p class="success message">' + result.message + '</p>');
                    $("#send2").click()
                } else {
                    $('.check_otp1').prop('disabled', false);
                    $("#nameresponce6").html('<p class="error message">' + result.message + '</p>');
                }
            },
            error: function(result) {
                $('.check_otp1').removeProp('disabled');
                $("#nameresponce6").html('<p class="error message">' + result.message + '</p>');
            }
        });
    }
    }
})
