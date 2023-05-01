require(["jquery","jquery/ui"],function($){
    "use strict";

        $("input:not([type=checkbox])").blur(function(e){
            emptyCheck(this.id,e);
        });

        $('#registerBtn').click(function () {
            IsEmail('email');
            passwordCheck($('#password').val(),$('#confirmPassword').val()) ;
            emptyCheck('email');
            emptyCheck('password');
            emptyCheck('confirmPassword');
            if (!($("input[id='privacyStatement']").prop('checked'))) {
                alert("You need to agree to the AsiaCell's Privacy Statements First");
            }
        });

        function IsEmail(email) {
            $(`#emailError`).hide()
            var regex = /^([a-zA-Z0-9_\.\-\+])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
            if(!regex.test(email)) {
                $(`#email`).after("<p style='color: red;' id='emailError'>Enter a Valid Email</p>");
                return false;

            } else{
                $(`#emailError`).empty();
                return true;
            }
        }
        function passwordCheck(password,confirmPassword) {
            if (password != confirmPassword) {
                $(`#confirmPassword`).after("<p id='pswrdError' style='color: red;'> Passwords don't match! </p>")
                return false;
            }
            else {
                $(`#pswrdError`).hide();
            }
        }

    function emptyCheck(thisptr) {
        if(!$(`#${thisptr}`).val()) {
            $(`#${thisptr}`).after(`<p class='${thisptr}error' style='color: red;'>This field can't be blank</p>`);
            return false;
        }
        else {
            $(`.${thisptr}error`).hide();
            return true;
        }
    }
});
