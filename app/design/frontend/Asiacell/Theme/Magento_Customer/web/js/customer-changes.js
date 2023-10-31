define([
    'jquery','Magento_Ui/js/modal/modal','mage/url','mage/translate'
], function ($,modal,url) {
    'use strict';
    function main(config, element) {
         url.setBaseUrl(BASE_URL);
      /*changed First name and Lastname*/
        var interval  = null;
        $(".myinputs").keyup(function () {
            if (this.value.length == this.maxLength) {
                $(this).next('.myinputs').focus();
            }
        });

           /*Changed new Email*/
      $(document).on('click','.profileeditemail',function(){
          $(this).hide();
          $(this).parents('.field').find('.editfieldemail').show();
          $(this).parents('.field').find('.savedataemail').show();
          $(this).parents('.field').find('.userdataemail').hide();
          $('.emailcancel').show();

        });
      $("#emailcancel").click(function(e) {
        $('.savedataemail').hide();
        $('.emailcancel').hide();
        $('.editfieldemail').hide();
        $('.profileeditemail').show();
        $('.userdataemail').show();
        $('#emailerror').hide();
      });
      $("#savedataemail").click(function(e) {
                //e.preventDefault();
                var siteurl = url.build('user/index/changeuseremail');
                var newemail= $('#editfieldemail').val();
                var old_email= $('#old_email').val();
                var regex = /^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{3,4})+$/;
                $(".error").remove();
                if (!regex.test(newemail)) {
                   $('#emailerror').empty().show().html(`<span class="error message">${$.mage.__("Please add valid email")}</span>`).delay(3000).fadeOut(300);
                  return false;
                }
                if(newemail == "") {
                  $('#emailerror').empty().show().html(`<span class="error message">${$.mage.__("Email is required")}</span>`).delay(3000).fadeOut(300);
                  return false;
                }
                if (newemail == old_email) {
                  $('#emailerror').empty().show().html(`<span class="error message">${$.mage.__("Please update email")}</span>`).delay(3000).fadeOut(300);
                  return false;
                }
                var checkemail=checkCustomerEmail();

          });
        function checkCustomerEmail(){
            var customerCheckUrl=url.build('user/account/checkuseremail');
               var newemail= $('#editfieldemail').val();
               var old_mobile=$("#old_mobile").val();
               var country_code=$("#old_country_code").val();
               var main_mobile= country_code + old_mobile;
               $.ajax({
                method:"POST",
                url: customerCheckUrl,
                type: 'POST',
                data:{newemail:newemail},
                success: function(data){
                    console.log(data);
                  if (data.customer == true) {
                     $('#emailnotvalid').html(`<span class="error message">${$.mage.__("Email already registered.")}</span>`);
                     return false;
                  }else{
                    jQuery("#popup-modal").css("display", "block");
                    jQuery("#close").click(function () { jQuery("#popup-modal").css("display","none")});
                    $('.user_number').text(main_mobile);
                    jQuery(".check_otp2").css("display", "block");
                    var otpapiresponce = otpapisend();
                  }
                }
              });
        }
        $('.check_otp2').click(function(e) {
            $(".error").remove();
            $("#nameresponce6").html('');
            var otp1 = $('#myinputs1').val();
            var otp2 = $('#myinputs2').val();
            var otp3 = $('#myinputs3').val();
            var otp4 = $('#myinputs4').val();

            if (otp1 == "") {
                $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
                return false;
            }
            if (otp2 == "") {
                $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
                return false;
            }
            if (otp3 == "") {
                $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
                return false;
            }
            if (otp4 == "") {
                $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
                return false;
            }
            var otp = otp1 + otp2 + otp3 + otp4;
            if ($('#otp_timers').text() == $.mage.__("EXPIRED")) {
                $('.resend_otps').removeClass('disabled');
                $('#nameresponce6').html(`<span class="error message">${$.mage.__("OTP expired.")}</span>`);
                return false;
            } else {
                if (otp != "" && $.isNumeric(otp) && otp > 0) {
                    validatesOtpEmail(otp);
                } else {
                    $('#nameresponce6').after(`<span class="error message">${$.mage.__("Please enter a valid number.")}</span>`);
                }
            }

        });
        function validatesOtpEmail(otps) {
        if (ajaxValidate && ajaxValidate.readyState != 4) {
            ajaxValidate.abort();
        }
        $('.check_otp2').prop('disabled', true);
        $("#nameresponce6").html('');
        $(".error").remove();

        var country_code = $('#country_code').val();
        var newemail= $('#editfieldemail').val();
        var mobile_number = $('#old_mobile').val();
        var cus_id =$('#customerid').val();
        //var is_mobile = $('#is_mobile').val();
        var siteurl = url.build('user/account/changeuseremail');
        var ajaxValidate = jQuery.ajax({
            url: siteurl,
            data: {
                'mobile_number': mobile_number,
                'user_otp': otps,
                'customerid':cus_id,
                //'is_mobile':is_mobile,
                'country_code': country_code,
                'email': newemail
            },
            async: true,
            type: 'POST',
            dataType: 'json',
            success: function(result) {
                console.log(result);
                //$('.check_otp2').prop('disabled', true);
                if (!result.error) {
                    $("#nameresponce6").html('<p class="success message">' + result.message + '</p>');
                    setTimeout(function() {
                        location.reload(true);
                    }, 1000);

                } else {
                    $('.check_otp2').prop('disabled', false);
                    $("#nameresponce6").html('<p class="error message">' + result.message + '</p>');
                }
            },
            error: function(result) {
                $('.check_otp2').removeProp('disabled');
                $("#nameresponce6").html('<p class="error message">' + result.message + '</p>');
            }
        });
    }
     /*Changed new password jquery*/

      $('.editfieldpassword').hide();
      $('.editfieldpasswordid').hide();
      $('.savedatapassword').hide();
      $('.cancelpassword').hide();
      $('#currentpassword').hide();


      $(document).on('click','.profileeditpassword',function(){
          $(this).hide();
          $('#currentpassword').show();
          $('#newpassword').show();
          $('#confirmpassword').show();
          $('.cancelpassword').show();
          $('.password1').hide();
          $('#password').prop("disabled", false);
          $('#password-confirmation').prop("disabled", false);
          $('#current-password').prop("disabled", false);
          $(this).parents('.field').find('.savedatapassword').show();
          $(this).parents('.field').find('.profileeditpassword').hide();
          $(this).parents('.field').find('.userdatapassword').hide();
        });

      $(document).on('click','.cancelpassword',function(){
          $(this).hide();
          $('#currentpassword').hide();
          $('#newpassword').hide();
          $('#confirmpassword').hide();
          $('.cancelpassword').hide();
          $('.password1').show();
          $('#password').prop("disabled", true);
          $('#password-confirmation').prop("disabled", true);
          $('#current-password').prop("disabled", true);
          $(this).parents('.field').find('.savedatapassword').hide();
          $(this).parents('.field').find('.profileeditpassword').show();
          $(this).parents('.field').find('.userdatapassword').show();
        });

      $("#savedatapassword").click(function(e) {
                e.preventDefault();
                var siteurl=url.build('user/account/changeuserpassword');
                var editfieldpasswordid = $('#editfieldpasswordid').val();
                var currentpassword = $('#current-password').val();
                var newpassword = $('#password').val();
                var confirmpassword = $('#password-confirmation').val();
                var emailregister=$('#emailregister').val();
                $(".error").remove();
                if(currentpassword == "" || newpassword== "" || confirmpassword== "") {
                  $('#currentpassword').before(`<span class="error message">${$.mage.__("All field is required")}</span>`);
                  return false;
                }else if(currentpassword==newpassword){
                    $('#password').after(`<span class="error message">${$.mage.__("New password is seems like currentpassword")}</span>`);
                  return false;
                }else if(confirmpassword!==newpassword){
                    $('#password-confirmation').after(`<span class="error message">${$.mage.__("Confirm password doesnt match")}</span>`);
                  return false;
                }
                var password_regex1=/[A-Z]{3}([0-9]{1,4})?|[A-Z]{1,3}/i;
                var password_regex2=/([0-9])/;
                var password_regex3=/[ `!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~]/;
                console.log(password_regex1.test(confirmpassword));
                console.log(password_regex2.test(confirmpassword));
                console.log(password_regex3.test(confirmpassword));
                if(confirmpassword.length<8 || password_regex1.test(confirmpassword)==false || password_regex2.test(confirmpassword)==false || password_regex3.test(confirmpassword)==false)
                 {
                  $('#password-confirmation').after(`<span class="error message">${$.mage.__("Password Must Be At Least 8 Digits Long And Contains One UpperCase, One LowerCase And One Special Character")}</span>`);
                  return false;
                 }
           $.ajax({
            type: 'POST',
            url: siteurl,
            data: {editfieldpasswordid:editfieldpasswordid,currentpassword:currentpassword,newpassword:newpassword,emailregister:emailregister},
            showLoader: true,
            cache: false,
            success: function (response) { console.log(response);
                 if(response.trim() =='success')
                 {
                   var result = `<p class="success message">${$.mage.__("Your password changed")}</p>`;
                   $('#nameresponce4').html(result);
                   setTimeout(function () {
                    location.reload(true);}, 5000);
                 }
                 else
                 {
                   $("#nameresponce4").html(`<p class="error message">${$.mage.__("Your password not changed.")}</p>`);
                 }
            }
             });
          });

      /*country code*/
      $('.editfieldcountry').hide();
      $('.editfieldcountrycode').hide();
      $('.savedatacountry').hide();
      $(document).on('click','.profileeditcountry',function(){
          $(this).hide();
          $(this).parents('.field').find('.editfieldcountry').show();
          $(this).parents('.field').find('.editfieldcountrycode').show();
          $(this).parents('.field').find('.savedatacountry').show();
          $(this).parents('.field').find('.profileeditcountry').hide();
          $(this).parents('.field').find('.userdatacountry').hide();
        });
      $("#savedatacountry").click(function(e) {
        e.preventDefault();
        var siteurl=window.location.origin+"/userfullnamesave/index/userfullnamesave";
        var nationality = $('#manual-entry-nationality').val();
        var email= $('#old_email').val();
        $(".error").remove();
        $("#nameresponce6").html('');
        if (nationality == "") {
            $('#manual-entry-nationality').after(`<span class="error">${$.mage.__("nationality  is required")}</span>`);
            return false;
        }
        $.ajax({
            type: 'POST',
            url: siteurl,
            data: {nationality:nationality,email:email},
            showLoader: true,
            cache: false,
            success: function (response) {
                 if($.trim(response)=='success')
                 {
                   var result = `<p class="success message">${$.mage.__("You saved the account information.")}</p>`;
                   $('#nameresponce90').html(result);
                   setTimeout(function () {
                    location.reload(true);}, 5000);
                 }
                 else
                 {
                   $("#nameresponce90").html(`<p class="error message">${$.mage.__("Not saved the account information.")}</p>`);
                 }
            }
             });
       });
      /*close country code*/

      /*mobile number changed jquery*/

      //$('.editfieldmobile').hide();
      //$('.editfieldmobilecode').hide();
      //$('.savedatamobile').hide();
      $('.countryflage').hide();
      $(document).on('click','.profileeditmobile',function(){
          $(this).hide();
          $(this).parents('.field').find('.editfieldmobile').show();
          $(this).parents('.field').find('.editfieldmobilecode').show();
          $(this).parents('.field').find('.savedatamobile').show();
          $(this).parents('.field').find('.profileeditmobile').hide();
          $(this).parents('.field').find('.userdatamobile').hide();
          $('.countryflage').show();
          $('.mobilecancel').show();
        });
    $(".mobilecancel").click(function(e) {
        $('.mobilecancel').hide();
        $('.countryflage').hide();
        $('.savedatamobile').hide();
        $('.editfieldmobilecode').hide();
        $('.profileeditmobile').show();
        $('.userdatamobile').show();


    });
    $("#savedatamobile").click(function(e) {
        e.preventDefault();
        var siteurl = window.location.origin + "/changeusermobile/index/changeusermobile";
        //var siteurl = url.build('changeusermobile/index/changeusermobile');
        var email = $('#email').val();
        var mobilecode = $("#country_code").val();
        var countrycode = $("#mobile_code").val();
        var mobilenumber = $('#mobile_number').val();
        $(".error").remove();
        $("#nameresponce6").html('');
        if (mobilenumber == "") {
            $('#mobile_number').after(`<span class="error message">${$.mage.__("mobile number is required")}</span>`);
            return false;
        }
        if (mobilenumber.length != 10) {
            $('#mobile_number').after(`<span class="error message">${$.mage.__("Mobile Number Required 10 Digits")}</span>`);
            return false;
        }
        var ccode = $("#country_code").val();
        if (!isNaN(mobilecode)) {
            var mobilenumber = mobilenumber.replace(ccode, '');
            var cmobilenumber = mobilecode + mobilenumber;
        } else {
            var cmobilenumber = mobilenumber;
        }
        var old_mobile = $("#old_mobile").val();
        if (old_mobile == '') { var old_mobile = $("#old_mobile").val($('#mobile_number').val())  }
        var old_country_code = $("#old_country_code").val();
        old_mobile = old_country_code + old_mobile;
        if (cmobilenumber == old_mobile) {
            $('#mobile_number').after(`<span class="error message">${$.mage.__("Please first update mobile number.")}</span>`);
            return false;
        }
        var checkmobile=checkCustomerMobile(); console.log(checkmobile);
    });
    $('.check_otp1').click(function(e) {
        $(".error").remove();
        $("#nameresponce6").html('');
        var otp1 = $('#myinputs1').val();
        var otp2 = $('#myinputs2').val();
        var otp3 = $('#myinputs3').val();
        var otp4 = $('#myinputs4').val();

        if (otp1 == "") {
            $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
            return false;
        }
        if (otp2 == "") {
            $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
            return false;
        }
        if (otp3 == "") {
            $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
            return false;
        }
        if (otp4 == "") {
            $('#nameresponce6').html(`<span class="error message">${$.mage.__("otp is required")}</span>`);
            return false;
        }
        var otp = otp1 + otp2 + otp3 + otp4;
        if ($('#otp_timers').text() == $.mage.__("EXPIRED")) {
            $('.resend_otps').removeClass('disabled');
            $('#nameresponce6').html(`<span class="error message">${$.mage.__("OTP expired.")}</span>`);
            return false;
        } else {
            if (otp != "" && $.isNumeric(otp) && otp > 0) {
                validatesOtp(otp);
            } else {
                $('.otp-fields-box').after(`<span class="error message">${$.mage.__("Please enter a valid number.")}</span>`);
            }
        }

    });

    $(".resend_otps").click(function(e) {
        if (!$('.resend_otps').hasClass('disabled')) {
            otpapisend(1);
        }
    });
    function checkCustomerMobile(){
        var customerCheckUrl=url.build('user/account/checkusermobile');
        var mobilenumber = jQuery('#mobile_number').val();
        var old_mobile = $("#old_mobile").val();
        var ccode = $("#country_code").val();
        var countrycode = jQuery("#country_code").val();
           $.ajax({
            method:"POST",
            url: customerCheckUrl,
            type: 'POST',
            data:{countrycode:countrycode,mobile:mobilenumber},
            success: function(data){
                console.log(data);
              if (data.customer == true) {
                  $('#mobilenotvalid').html(`<span class="error message">${$.mage.__("Mobile number already registered.")}</span>`);
                 return false;
              }else{
                jQuery("#popup-modal").css("display", "block");
                jQuery("#close").click(function () { jQuery("#popup-modal").css("display","none")});
                $('.user_number').text(ccode+mobilenumber);
                jQuery(".check_otp1").css("display", "block");
                var otpapiresponce = otpapisend();
              }
            }
          });
    }
    function otpapisend(resendFlag = 0) {
        if (ajaxRequest && ajaxRequest.readyState != 4) {
            ajaxRequest.abort();
        }
        $(".error").remove();
        $("#nameresponce6").html('');
        clearInterval(interval);
        document.getElementById("otp_timers").innerHTML = "";
        $('.resend_otps').addClass('disabled');
        var mobilenumber = jQuery('#mobile_number').val();
        var countrycode = jQuery("#country_code").val();
        var cmobilenumber = mobilenumber;
        var ccode = $("#country_code").val();
        $('.myinputs').val('');
        $('.check_otp1').prop('disabled', true);
        $("#nameresponce6").html(`<p class="success message">${$.mage.__("Sending the OTP to your Mobile Number")}</p>`);
         var siteurl = url.build('user/account/generateotp');
        var ajaxRequest = jQuery.ajax({
            type: 'POST',
            url: siteurl,
            data: {
                countrycode: countrycode,
                cmobilenumber: cmobilenumber,
                resend: resendFlag,
                userloggedin:true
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
                document.getElementById("otp_timers").innerHTML = $.mage.__("EXPIRED");
                 //alert("coming here");
                 otpreset();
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
        var email =  $('#old_email').val();
        var mobile_number = $('#mobile_number').val();
        var is_mobile = $('#is_mobile').val();
        var siteurl = url.build('user/account/changeusermobile');
        var ajaxValidate = jQuery.ajax({
            url: siteurl,
            data: {
                'mobile_number': mobile_number,
                'user_otp': otps,
                'is_mobile':is_mobile,
                'country_code': country_code,
                'email': email
            },
            async: true,
            type: 'POST',
            dataType: 'json',
            success: function(result) {
                console.log(result);
                //$('.check_otp1').prop('disabled', true);
                if (!result.error) {
                    $("#nameresponce6").html('<p class="success message">' + result.message + '</p>');
                    setTimeout(function() {
                        location.reload(true);
                    }, 1000);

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
    /*close mobile code jquery*/

    };
return main;
});
