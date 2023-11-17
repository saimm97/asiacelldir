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
        var baseurl= config.baseurl;
        //console.log(baseurl);
        url.setBaseUrl(BASE_URL);
        var interval  = null;
        var customerCheckUrl =url.build('user/index/check/');

        $('#email').on('keyup', function(e) {
            if($(this).val().length === 0 || e.keyCode == 8 || e.keyCode == 46) {
                $(".otp-send").hide();
                $(".display").hide();
                $('.d-block .iti__flag-container').css('display', 'none');
                $(".reg-link").html('');  $(".new-customer").show();
            }
        });
        $(document).on("keyup", "#email", function(event) {
            event.preventDefault();
            var inputValue = $(this).val();

            if (inputValue.indexOf('@') != -1 || !$.isNumeric(inputValue)) {
                if(inputValue!='') {
                    $(".number-hint").addClass('d-none')
                } $(".otp-send").hide();
                console.log("email"); $(".reg-link").html('');
                $('.d-block .iti__flag-container').css('display', 'none');
                $('#mobile-main').css('display', 'none');
                $('#email').css('border', '');
                $(".title-txt").css("display", "block");
                $(this).removeAttr('maxlength');
                $(this).removeAttr('number');
                $(this).removeAttr('validate-mobile-number');
                $(this).attr('email', true);
                $('#login-label').html($.mage.__("Mobile Number or Email")).css('color', '#999999');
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
                }

            } else {
                 $('iti__flag-container').css('display', 'block');
                $(this).attr('number', true);
                $(this).attr('maxlength','10');
                $(this).attr('validate-mobile-number', true);
                $(this).removeAttr('email');
                $('.d-block .iti__flag-container').css('display', 'block');
                var countryCodeValue=$("#country_code").val();
                let regex = /\+964\d\d\d\d\d\d\d\d\d\d/i;
                var mob = regex.test(countryCodeValue+inputValue);
                if(!mob) {
                    $(".otp-send").hide();
                    $('#login-label').html($.mage.__('MOBILE NUMBER'));
                    $('#email').css('border', '1px solid red');
                    //$('.merror').empty().show().html('Enter a valid register mobile number').delay(1000).fadeOut(300);
                } else {
                    $("#mobile-main").css("display", "none");
                    $('#login-label').html($.mage.__('MOBILE NUMBER')).css('color', 'black');
                    $('#email').css('border', '');
                    $('#email').attr('type', 'tel');
                    $(".display").hide();$(".otp-send").show();
                    /*country flag select start*/
                    var countryCodeValue=$("#country_code").val();
                    var input = document.querySelector("#email");

                    let mobileNumber = $('#email'),
                    countryCodeInput = $('input[name="country_code"]');
                    setCountryDropdown(mobileNumber, countryCodeInput);
                    validateMobileNumber(mobileNumber, countryCodeInput);
                    /*ends*/
                    //$(".iti__flag.iti__iq").css("display", "none");
                    $(".error").html(""); /*$(".register").hide();$(".new-customer").show();*/
                    $("#error").hide();
                }
                if ($(".number-hint").hasClass("d-none")) {
                    $(".number-hint").removeClass("d-none");
                }

            }
        });
        $("#toggle_pwd").click(function () {
            $(this).toggleClass("fa-eye fa-eye-slash");
            var type = $(this).hasClass("fa-eye-slash") ? "text" : "password";
            $("#pass").attr("type", type);
        });
        $(document).ready(function() {
            $('#customer-reg').prop('checked', true);
            $('input[type="radio"][value="vendornew"]').on('change', function() {
                $('input[type="radio"][value="customernew"]').prop('checked', false);
            });

            $("#otp-send").click(function(e) {
                e.preventDefault();
                $('#email-error').hide();
                var cmobile = $("#email").val(); console.log(cmobile);
                $('#mobile').val($("#email").val());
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
                            $('#email').css('border', '1px solid red');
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
            var loginpopup = 0
            if($('#loginpopup').val()){
                loginpopup = 1;
            }
            $.ajax({
                method:"POST",
                url: customerAuthenticate,
                type: 'POST',
                data:{emailId:inputValue, pass: pass, loginpopup:loginpopup},
                success: function(data){
                    console.log(data);

                    if (data.customer== true) {
                        $("#pass-error").html("");
                        $('label#pass-label').css('color', '#999999');
                        $('#pass').css('border-color', '1px solid rgba(0, 0, 0, 0.12)');
                        if($('#loginpopup').val()){
                            $("#iscustomerlogin").val(1);
                            $("#login-popup-modal-close-btn").trigger('click');
                            $(".sp_proceed").trigger('click');

                            $("li.link.authorization-link").replaceWith("<div class='login-customer'>\
                                <span class='customer-show'>Hi, "+data.cname+"</span>\
                                <ul class='navigation' onmouseout='jQuery('ul.dropdown').hide();' onmouseover='jQuery('ul.dropdown').show();'  >\
                                <li><a href='#'><span class='avatar'></span></a>\
                                    <ul class='dropdown' style='display: none; height: 145px; padding-top: 20px; margin-top: 0px; padding-bottom: 20px; margin-bottom: 0px;'>\
                                        <li><a class='header_account_link' href='/customer/account/'>My Account</a></li>\
                                        <li><a class='header_account_link' href='/sales/order/history/'>My Orders</a></li>\
                                        <li><a class='header_account_link' href='/customer/account/logout/'>Signout</a></li>\
                                    </ul>\
                                </li>\
                                </ul>\
                            </div>");
                            return false;
                        }else{
                            $('#send2').click();
                        }
                    }else{
                        $('label#pass-label').css('color', 'red');
                        $('#pass').css('border-color', 'red');
                        $('#pass-error').empty().show().html(data.message).css('color', 'red').delay(3000).fadeOut(300);
                    }

                }
            });

        }
        function checkCustomer(inputValue){
            $('body').trigger('processStart');
            $.ajax({
                method:"POST",
                url: customerCheckUrl,
                type: 'POST',
                data:{emailId:inputValue},
                success: function(data){
                    console.log(data);
                    $('body').trigger('processStop');
                    if (data.customer != true) {
                        $(".display").hide(); $('.error').empty().show().html(data.message).delay(3000).fadeOut(300);
                        if (data.newcustomer == 'true') {
                            $(".new-customer").hide();
                            $(".reg-link").html(`<a id="new-cus" href="#">${$.mage.__("Register")}</a>`);
                        }
                    }else{
                        $(".otp-send").hide();
                        $(".reg-link").html('');
                        $(".display").show(); $(".error").html("");
                    }


                }
            });
        }
        $(".reg-link").on('click',function(e){
            var type ="email";
            var inputValue =$("#email").val();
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
            window.location.href = url.build('customer/account/create/');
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

                if (otp != "" && $.isNumeric(otp) && otp > 0 && $('#otp_timers').text()!=$.mage.__('Please enter a valid number.')) {
                    validatesOtp(otp);
                } else {
                    $('.otp-fields-box').after(`<span class="error">${$.mage.__("Please enter a valid number.")}</span>`);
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
            var formkey = $("input[name='form_key']").val();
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
                    resend: resendFlag,
                    form_key:formkey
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
            var mobilenumber = jQuery('#email').val();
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
                                    if($('#loginpopup').val()){
                                        $("#iscustomerlogin").val(1);
                                        $("li.link.authorization-link").replaceWith("<div class='login-customer'>\
     <span class='customer-show'>Hi, "+result.cname+"</span>\
     <ul class='navigation' onmouseout='jQuery('ul.dropdown').hide();' onmouseover='jQuery('ul.dropdown').show();'>\
     <li><a href='#'><span class='avatar'></span></a>\
		<ul class='dropdown' style='display: none; height: 145px; padding-top: 20px; margin-top: 0px; padding-bottom: 20px; margin-bottom: 0px;'>\
			<li><a class='header_account_link' href='/customer/account/'>My Account</a></li>\
			<li><a class='header_account_link' href='/sales/order/history/'>My Orders</a></li>\
			<li><a class='header_account_link' href='/customer/account/logout/'>Signout</a></li>\
		</ul>\
    </li>\
    </ul>\
 </div>");
                                        $("#login-popup-modal-close-btn").trigger('click');
                                        $(".sp_proceed").trigger('click');
                                        return false;
                                    }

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
