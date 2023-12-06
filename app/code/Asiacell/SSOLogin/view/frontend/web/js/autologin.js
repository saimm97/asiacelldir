define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'mage/url',
    'mage/validation',
    'mage/translate'
], function($,modal,url){
    "use strict";

    function main(config, element) {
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

        var popup = modal(options, $('#sso-popup-modal'));
        $( document ).ready(function() {
            $("#sso-popup-modal").modal("openModal");
        });

        $(document).on("input", "#autologinemail", function(event) {
            var emailValue = $(this).val();
            if (!validateEmail(emailValue)) { 
                $('#emailmsg').empty().show().html(`<span class="error message">${$.mage.__("Please enter valid email.")}</span>`).delay(3000).fadeOut(300);
                return false;
            } else {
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
                        } else {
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
