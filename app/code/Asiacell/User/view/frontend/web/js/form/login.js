define([
    'jquery'
], function($) {
    'use strict';

    return function () {
        $(".zero-starting-error").addClass('d-none');
        $("#email").on("input", function () {
            console.log("login js");
            $(".zero-starting-error").addClass('d-none');
            let inputValue = $(this).val();
            if (inputValue.startsWith('0')) {
                $(".number-hint").removeClass('d-none');
                $(".zero-starting-error").removeClass('d-none');
                inputValue = inputValue.substring(1);
                $(this).val(inputValue);
            }
        });
    }
});
