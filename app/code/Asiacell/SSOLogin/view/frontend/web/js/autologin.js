define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'mage/url',
    'mage/validation',
    'mage/translate'
], function($,modal,url){
    "use strict";

    function main(config, element) {
        var $element = $(element);
        var baseurl= config.baseurl;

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

            var popup = modal(options, $('#popup-mpdal'));
            $( document ).ready(function() {
                $("#popup-mpdal").modal("openModal");
            });
            
           $("#autologin-submit").click(function(e) {
                e.preventDefault();
                //alert("form ready for submit");
                var customerautologinUrl =url.build('autologin/index/savecustomer/');
                var customerfirstname = $("#fname").val(); 
                var customerlastname =  $("#lname").val();
                var customeremail =  $("#autologinemail").val();
                var customermobile=$("#mobile_numer").val();
                if ($('#autologin-validate').valid()) {
                $.ajax({
                        method:"POST",
                        url: customerautologinUrl,
                        type: 'POST',
                        data:{
                            mobile:customermobile,
                            customerfirstname:customerfirstname,
                            customerlastname:customerlastname,
                            customeremail:customeremail
                        },
                        success: function(data){
                            console.log(data);    
                        if (data.customer == true) {
                         $('#emailmsg').empty().show().html(`<span class="error message">${$.mage.__("Email already registered.")}</span>`).delay(3000).fadeOut(300);
                         return false;
                        }else{
                         if (data.customerdetails == 'saved') {
                           $('#emailmsg').empty().show().html(`<span class="success message">${$.mage.__("Customer details Updated")}</span>`).delay(3000).fadeOut(300);   
                            setTimeout(function(){ window.location.href =baseurl; }, 1000);
                         }else{
                            $('#emailmsg').empty().show().html(`<span class="error message">${$.mage.__("Issue with customer details.")}</span>`).delay(3000).fadeOut(300);
                            return false;
                         }   
                        

                        }  
                        }
                      }); 
                }
            });
            $(document).on("input", "#autologinemail", function(event) {
            event.preventDefault();
            var emailValue = $(this).val();
            if( !validateEmail(emailValue)) { 
                return false; 
            }else{
                var customeremailcheck = url.build('autologin/index/checkuseremail/');
                $.ajax({
                    method:"POST",
                    url: customeremailcheck,
                    type: 'POST',
                    data:{
                        newemail:emailValue
                    },
                    success: function(data){
                        console.log(data);    
                        if (data.customer == true) {
                         $('#emailmsg').empty().show().html(`<span class="error message">${$.mage.__("Email already registered.")}</span>`).delay(3000).fadeOut(300);
                         return false;
                        }else{
                          $('#emailmsg').empty().show().html(`<span class="success message">${$.mage.__("Email Avaliable.")}</span>`).delay(3000).fadeOut(300);  
                        }

                    }
                });
            }
            
            });    
            function validateEmail(email) {
              var regex = /^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{3,4})+$/;
              return regex.test(email);
            }

    };
    return main;


});
