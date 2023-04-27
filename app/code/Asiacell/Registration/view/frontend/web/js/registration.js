require([
    "jquery"
], function($){
    $(document).ready(function() {
        console.log('All right Sparky!!');
    });
});

alert("helloo");

// define([
//     "jquery",
//     "jquery/ui"
// ], function($){
// //     "use strict";
// //     alert("hello") ;
//
//     function emptyCheck(thisptr) {
//         if(!$(`#${thisptr}`).val()) {
//             $(`#${thisptr}`).after("<p style='color: red;'>This field can't be blank</p>");
//             return false;
//         }
//         return true;
//     }
//
//
//
//
// //     function main(config, element) {
// //         alert("hello") ;
// //         var $element = $(element);
// //         var AjaxUrl = config.AjaxUrl;
// //         // $(document).on('input','#email',function(e){
// //         //     var re = /([A-Z0-9a-z_-][^@])+?@[^$#<>?]+?\.[\w]{2,4}/.test(this.value);
// //         //     console.log(this.value);
// //         //     if(!re) {
// //         //         $('#error').show();
// //         //     } else {
// //         //         checkEmail(this.value);
// //         //     }
// //         // });
// //         // var emailCheckUrl = "<?php echo $this->getUrl().'user/index/check/'?>";
// //         // function checkEmail(emailInput){
// //         //     $.ajax({
// //         //         method:"POST",
// //         //         url: AjaxUrl,
// //         //         type: 'POST',
// //         //         data:{emailId:emailInput},
// //         //         success: function(data){
// //         //             //console.log(data);
// //         //             if (data.customer== true) {
// //         //                 $(".display").show(); $("#error").hide();
// //         //             }else{ $(".display").hide(); $("#error").show(); }
// //         //         }
// //         //     });
// //         // }
// //
// //         function validateInputFields() {
// //
// //             passwordCheck($('#password').val(),$('#confirmPassword').val()) ;
// //             IsEmail($('#email').val())
// //             if (!($("input[id='privacyStatement']").prop('checked'))) {
// //                 alert("You need to agree to the AsiaCell's Privacy Statements First");
// //             }
// //         }
// //
// //
// //         function emptyCheck(thisptr) {
// //             if(!$(`#${thisptr}`).val()) {
// //                 $(`#${thisptr}`).after("<p style='color: red;'>This field can't be blank</p>");
// //                 return false;
// //             }
// //             return true;
// //         }
// //
// //         function IsEmail(email) {
// //             $(`#emailError`).hide()
// //             var regex = /^([a-zA-Z0-9_\.\-\+])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
// //             if(!regex.test(email)) {
// //                 $(`#email`).after("<p style='color: red;' id='emailError'>Enter a Valid Email</p>");
// //                 return false;
// //
// //             } else{
// //                 $(`#emailError`).hide();
// //                 return true;
// //             }
// //         }
// //         function passwordCheck(password,confirmPassword) {
// //
// //             $(`#confirmPassword`).after("<p></p>");
// //             if(!(emptyCheck('password')) || !(emptyCheck('confirmPassword')) || password!=confirmPassword ) {
// //                 $(`#confirmPassword`).after("<p style='color: red;'> Passwords don't match! </p>")
// //                 return false;
// //             }
// //         }
// //
// //     };
// //     return main;
// //
// //     function emptyCheck(thisptr) {
// //         if(!$(`#${thisptr}`).val()) {
// //             $(`#${thisptr}`).after("<p style='color: red;'>This field can't be blank</p>");
// //             return false;
// //         }
// //         return true;
// //     }
// //
// //
// });
// function emptyCheck(thisptr) {
//     if(!$(`#${thisptr}`).val()) {
//         $(`#${thisptr}`).after("<p style='color: red;'>This field can't be blank</p>");
//         return false;
//     }
//     return true;
// }
