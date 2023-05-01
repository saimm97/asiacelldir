require(["jquery","jquery/ui"],function($){
    "use strict";

    $("input:not([type=checkbox])").blur(function(e){
        emptyCheck(this.id,e);
    });

    $('#registerBtn').click(function (e) {
        IsEmail('email',e);
        passwordCheck($('#password').val(),$('#confirmPassword').val()) ;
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
    function passwordCheck(password,confirmPassword) {
        if (password != confirmPassword) {
            $(`#confirmPassword`).after("<p id='pswrdError' style='color: red;'> Passwords don't match! </p>")
            return false;
        }
        else {
            $(`#pswrdError`).hide();
        }
    }

    function emptyCheck(thisptr,e) {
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
