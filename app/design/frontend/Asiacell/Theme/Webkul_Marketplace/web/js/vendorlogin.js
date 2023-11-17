define([
    "jquery",
    'Magento_Ui/js/modal/modal',
    'mage/url',
    'countryCode', 'intlTelInput', 'intlTelInputUtils',
    'mage/validation',
    'mage/translate'
], function($,modal,url){
    "use strict";

    function main(config, element) {
        var $element = $(element);
        var label = config.label;
        label=$.mage.__('Mobile Number');
        var baseurl= config.baseurl;
        //console.log(baseurl);
        url.setBaseUrl(BASE_URL);
        var interval  = null;
        var customerCheckUrl =url.build('user/index/check/');
        $('#mobile_number').on('keyup', function() {
            if($(this).val().length == 0) {
                //$('.iti__flag-container').css('display', 'none');
            }
        });
        $(document).on("keyup", "#mobile_number", function(event) {
            event.preventDefault();
            var inputValue = $(this).val();
            if ( inputValue.length == 0){ $(".reg-link").html(''); $(".display").hide(); $(".new-customer").show();}
            if (inputValue.indexOf('@') != -1 || !$.isNumeric(inputValue)) {
/*                console.log("email"); $(".reg-link").html('');
                $('.d-block .iti__flag-container').css('display', 'none');
                $('#mobile-main').css('display', 'none');
                $('#mobile_number').css('border', '');
                $(".title-txt").css("display", "block");
                $(this).removeAttr('maxlength');
                $(this).removeAttr('number');
                $(this).removeAttr('validate-mobile-number');
                $(this).attr('email', true);
                $('#login-label').html(label).css('color', '#999999');
                var re = /([A-Z0-9a-z_-][^@])+?@[^$#<>?]+?\.[\w]{3,4}/.test(inputValue);
                if(!re) {
                    //$('.error').show().html("Enter a valid register email");
                } else {
                    checkCustomer(inputValue);
                    $("#login-form").keydown(function (event) {
                        if (event.which == 13) {
                            event.preventDefault();
                            $('#login-check').click();
                        }
                    });
                    $("#login-check").click(function(e) {
                        e.preventDefault();
                        var pass=$('#pass').val();
                        var dataForm = $('#login-form');
                        dataForm.mage('validation', {});
                        var status = dataForm.validation('isValid');
                        if (status) {
                            authenticate(inputValue,pass);
                        }
                    });
                }*/

            } else {
                $(this).attr('number', true);
                $(this).attr('maxlength','10');
                $(this).attr('validate-mobile-number', true);
                $(this).removeAttr('email');
                $('.iti__flag-container').css('display', 'block');
                var countryCodeValue=$("#country_code").val();
                let regex = /\+964\d\d\d\d\d\d\d\d\d\d/i;
                var mob = regex.test(countryCodeValue+inputValue);
                if(!mob) {
                    $(".otp-send").hide();
                    $('#login-label').html($.mage.__('MOBILE NUMBER'));
                    $('#mobile_number').css('border', '1px solid red');
                    //$('.merror').empty().show().html('Enter a valid register mobile number').delay(1000).fadeOut(300);
                } else {
                    $("#mobile-main").css("display", "none");
                    $('#login-label').html($.mage.__('MOBILE NUMBER')).css('color', 'black');
                    $('#mobile_number').css('border', '');
                    $('#mobile_number').attr('type', 'tel');
                    /*country flag select start*/
                    var countryCodeValue=$("#country_code").val();
                    var input = document.querySelector("#mobile_number");

                    let mobileNumber = $('#mobile_number'),
                    countryCodeInput = $('input[name="country_code"]');
                    setCountryDropdown(mobileNumber, countryCodeInput);
                    validateMobileNumber(mobileNumber, countryCodeInput);
                    /*ends*/
                    //$(".iti__flag.iti__iq").css("display", "none");
                    $(".error").html(""); /*$(".register").hide();$(".new-customer").show();*/
                    $("#error").hide();$(".display").hide();

                    checkSeller();

                }
                console.log("mobile");
            }
        });
        $("#toggle_pwd").click(function () {
            $(this).toggleClass("fa-eye fa-eye-slash");
            var type = $(this).hasClass("fa-eye-slash") ? "text" : "password";
            $("#pass").attr("type", type);
        });
        $(document).ready(function() {
            $(".numberBeginningError").css('display','none')
            $(".vendor-login-number-field").on("input", function() {
                $(".numberBeginningError").css('display','none')
                let inputValue = $(this).val();
                if (inputValue.startsWith('0')) {
                    $(".numberBeginningError").css('display','block')
                    inputValue = inputValue.substring(1);
                    $(this).val(inputValue);
                }
            });

            $("#otp-send").click(function(e) {
                e.preventDefault();
                $('#email-error').hide();
                var cmobile = $("#mobile_number").val(); console.log(cmobile);
                $('#mobile').val($("#mobile_number").val());
                var vendor =  $("#is_vendor").val();
                $.ajax({
                    method:"POST",
                    url: customerCheckUrl,
                    type: 'POST',
                    data:{
                        mobile:cmobile,
                        is_vendor:vendor
                    },
                    success: function(data){
                        console.log(data);
                        if (data.customer != true) {
                            console.log("mobile not exist");
                            $(".otp-send").hide(); //console.log(data.message);
                            $(".title-txt").css("display", "none");
                            $("#mobile-main").css("display", "block");
                            $('#login-label').html($.mage.__('MOBILE NUMBER')).css('color', 'red');
                            $('#mobile_number').css('border', '1px solid red');
                            $('.merror').empty().show().html(data.message).delay(3000).fadeOut(300);

                            /*$(".register").show();
                            $(".new-customer").hide();*/
                        }else{
                            console.log(" mobile exist");
                            $('.error').html('');
                            var hidemobile=cmobile.replace(/(\d{1})(.*)(\d{3})/, '****$3')
                            $('.user_number').text(hidemobile);
                            //$myModal.modal('openModal');
                            var otpapiresponce = otpapisend();
                            /*$(".register").hide();
                            $(".new-customer").show();*/
                            $("#user-login").css("display", "none");
                            $("#otp_wrap").css("display", "block");
                        }

                    }
                });
            });
        });
        function checkSeller() {
              $('#email-error').hide();
                var cmobile = $("#mobile_number").val(); console.log(cmobile);
                $('#mobile').val($("#mobile_number").val());
                var vendor =  $("#is_vendor").val();
                $.ajax({
                    method:"POST",
                    url: customerCheckUrl,
                    type: 'POST',
                    data:{
                        mobile:cmobile,
                        is_vendor:vendor
                    },
                    success: function(data){
                        console.log(data);
                        if (data.customer != true) {
                            console.log("mobile not exist");
                            $(".otp-send").hide(); //console.log(data.message);
                            $(".title-txt").css("display", "none");
                            $("#mobile-main").css("display", "block");
                            $('#login-label').html($.mage.__('MOBILE NUMBER')).css('color', 'red');
                            $('#mobile_number').css('border', '1px solid red');
                            $('.merror').empty().show().html(data.message).delay(3000).fadeOut(300);
                        }else{
                            $(".otp-send").show();
                        }

                    }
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

        $(".change_number").click(function(e) {
            e.preventDefault();
            jQuery("#user-login").css("display", "block");
            jQuery("#otp_wrap").css("display", "none");
            $('.send4').removeProp('disabled');
            $(".otp-send").hide();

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
        function authenticate(inputValue,pass){
            var customerAuthenticate=url.build('user/index/authenticate/');
            $.ajax({
                method:"POST",
                url: customerAuthenticate,
                type: 'POST',
                data:{emailId:inputValue, pass: pass},
                success: function(data){
                    //console.log(data);
                    if (data.customer== true) {
                        $("#pass-error").html("");
                        $('label#pass-label').css('color', '#999999');
                        $('#pass').css('border-color', '1px solid rgba(0, 0, 0, 0.12)');
                        $('#send2').click();
                    }else{
                        $('label#pass-label').css('color', 'red');
                        $('#pass').css('border-color', 'red');
                        $('#pass-error').empty().show().html(data.message).css('color', 'red').delay(3000).fadeOut(300);
                    }

                }
            });

        }
        function checkCustomer(inputValue){
            $.ajax({
                method:"POST",
                url: customerCheckUrl,
                type: 'POST',
                data:{emailId:inputValue},
                success: function(data){
                    console.log(data);
                    if (data.customer != true) {
                        $(".display").hide(); $('.error').empty().show().html(data.message).delay(3000).fadeOut(300);
                        if (data.newcustomer == 'true') {
                            $(".new-customer").hide();
                            $(".reg-link").html(`<a id="new-cus" href="#">${$.mage.__("Register")}</a>`);
                        }
                    }else{
                        $(".reg-link").html('');
                        $(".display").show(); $(".error").html("");
                    }


                }
            });
        }
        $(".reg-link").on('click',function(e){
            var type ="email";
            var inputValue =$("#mobile_number").val();
            var options = {
                type: 'popup',
                responsive: true,
                modalClass: 'registration-type-modal',
                buttons: [{
                    text: $.mage.__('Back'),
                    class: 'action primary back-btn',
                    click: function () {
                        this.closeModal();
                    }},
                    {
                        text: $.mage.__('Continue'),
                        id: 'continueBtn',
                        class: 'action primary continue-select',
                        click: function ()
                        {
                            if($('input[type="radio"]:checked').val() == 'customernew')
                            {
                                window.location.href =  url.build('customer/account/create/')+ "?type=" + type+ "&value=" + inputValue;
                            }
                            else if ($('input[type="radio"]:checked').val() == 'vendornew')
                            {
                                window.location.href =  url.build('marketplace/')+ "?type=" + type+ "&value=" + inputValue;
                            }

                        }
                    }]
            };
            $( "input[type='radio']" ).css( "display", "block" );
            modal(options, $('#modalregister'));
            //$("#modalregister").modal("openModal");
            //window.location.href =
        });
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
            if ($('#otp_timers').text() == $.mage.__("EXPIRED")) {
                $('.resend_otps').removeClass('disabled');
                $('.otp-fields-box').after(`<span class="error">${$.mage.__("otp is required")}</span>`);
                return false;
            } else {
                if (otp != "" && $.isNumeric(otp) && otp > 0) {
                    validatesOtp(otp);
                } else {
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("Timer is up.")}</span>`);
                }
            }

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
            $(".error").remove();
            $("#nameresponce6").html('');
            clearInterval(interval);
            document.getElementById("otp_timers").innerHTML = "";
            $('.resend_otps').addClass('disabled');
            var mobilenumber = $('#mobile').val(); console.log(mobilenumber);
            var countrycode = $('#country_code').val();
            var cmobilenumber = mobilenumber;
            $('.myinputs').val('');
            //$('.check_otp1').prop('disabled', true);
            $("#nameresponce6").html(`<p class="success message">${$.mage.__("Sending the OTP to your Mobile Number")}</p>`);
            var siteurl = url.build('user/account/generateotp');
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
                    //$('.check_otp1').prop('disabled', false);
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
                    otpreset();
                    document.getElementById("otp_timers").innerHTML = $.mage.__("Timer is up.");
                    $('.resend_otps').removeClass('disabled');
                }

            }, 1000);
        }
        function otpreset() {
            //alert("coming here");
            var mobilenumber = jQuery('#mobile_number').val();
            var countrycode = jQuery("#country_code").val();
            var otpreseturl=url.build('user/account/resetotp');
            var ajaxRequest = jQuery.ajax({
                type: 'POST',
                url: otpreseturl,
                data: {
                    countrycode: countrycode,
                    cmobilenumber: mobilenumber
                },
                async: true,
                dataType: 'json',
                success: function(response) {
                    console.log(response);
                    if (response.status == 'success') {
                        //$("#nameresponce6").html('<p class="success message">otp sent for reset</p>');
                    } else {
                        //$("#nameresponce6").html('<p class="error message">otp not sent</p>');
                    }
                },
                error: function(result) {

                }
            });
         }
        function validatesOtp(otps) {
            if (ajaxValidate && ajaxValidate.readyState != 4) {
                ajaxValidate.abort();
            }
            //$('.check_otp1').prop('disabled', true);
            $("#nameresponce6").html('');
            $(".error").remove();

            var country_code = $('#country_code').val();
            var mobile_number = $('#mobile').val();
            var is_vendor= $('#is_vendor').val();
            var siteurl = url.build('user/account/validateotp');
            var ajaxValidate = jQuery.ajax({
                url: siteurl,
                data: {
                    'mobile_number': mobile_number,
                    'user_otp': otps,
                    'vendor':is_vendor,
                    'country_code': country_code
                },
                async: true,
                type: 'POST',
                dataType: 'json',
                success: function(result) {
                    console.log(result);
                    //$('.check_otp1').prop('disabled', true);
                    if (!result.error) {
                        $("#otp_wrap").css("display", "none");
                        $(".otp-send").hide();
                        $(".new-customer").hide();
                        $("#user-login").css("display", "block"); //console.log(result.message);
                        $("#nameresponce").html('<p class="success message">' + result.message + '</p>').delay(3000).fadeOut(300);;
                        setTimeout(function() {
                            if (is_vendor == 1) {
                                location.reload(true);
                            } else {
                                if (result.newcustomer == 'true') {
                                    var type ="mobile";
                                    var Register=$.mage.__('Register');
                                    var mobileredirect =url.build('customer/account/create/')+ "?type=" + type+ "&value=" + mobile_number+ "&verified=" + result.verified;
                                    $(".reg-link-mob").html('<a class="reg-link" href='+mobileredirect+'>'+Register+'</a>');
                                    $(".reg-link-mob").css("display", "block");
                                }else{
                                    window.location.replace(baseurl);
                                }
                            }

                        }, 2000);

                    } else {
                        $("#nameresponce6").html('<p class="error message">' + result.message + '</p>');
                    }
                },
                error: function(result) {
                    $('.check_otp1').removeProp('disabled');
                    $("#nameresponce6").html('<p class="error message">' + result.message + '</p>');
                }
            });
        }


    };
    return main;


});
