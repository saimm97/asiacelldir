require(["jquery","jquery/ui"],function($){
    "use strict";

    $("input:not([type=checkbox])").blur(function(e){
        emptyCheck(this.id,e);
    });

    $('#registerBtn').click(function (e) {
        IsEmail('email',e);
        passwordCheck($('#password').val(),$('#confirmPassword').val(),e) ;
        emptyCheck('email',e);
        emptyCheck('password',e);
        emptyCheck('confirmPassword',e);
        if (!($("input[id='privacyStatement']").prop('checked'))) {
            alert("You need to agree to the AsiaCell's Privacy Statements First");
        }
    });

    function IsEmail(email,e) {
        $(`#emailError`).hide()
        var regex = /^([a-zA-Z0-9_\.\-\+])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
        if(!regex.test($('#email').val())) {
            $(`#email`).after("<p style='color: red;' id='emailError'>Enter a Valid Email</p>");
            e.preventDefault();
            return false;

        } else{
            $(`#emailError`).empty();
            return true;
        }
    }
    function passwordCheck(password,confirmPassword,e) {

        $(`#passwordError`).hide();
        $(`#confirmPasswordError`).hide();
        if (password.length < 8) {
            $(`#password`).after("<p id='passwordError' style='color: red;'> Password length should be atleast 8 including alphabets and symbols as well </p>");
            e.preventDefault();
        }
        else if (password != confirmPassword) {
            $(`#confirmPassword`).after("<p id='confirmPasswordError' style='color: red;'> Passwords don't match! </p>")
            e.preventDefault();
            return false;
        }
        else {
            $(`#confirmPasswordError`).hide();
        }
    }

    function emptyCheck(thisptr,e) {
        $(`.${thisptr}error`).hide();
        if(!$(`#${thisptr}`).val()) {
            $(`#${thisptr}`).after(`<p class='${thisptr}error' style='color: red;'>This field can't be blank</p>`);
            e.preventDefault();
            return false;
        }
        else {
            $(`.${thisptr}error`).hide();
            return true;
        }
    }
});
