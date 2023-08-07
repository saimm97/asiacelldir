define(['jquery','jquery/ui','mage/translate'],function($){
    "use strict";

    $('.home-delivery-options-container').hide();
    $('.new-address-fields-container').hide();
    $('.swapNumberFormatError').hide();
    $('.swapNumberLengthError').hide();
    $('.civilIdFormatError').hide();
    $('.civilIdLengthError').hide();
    $('.companyEmptyError').hide();
    $('.telephoneFormatError').hide();
    $('.telephoneLengthError').hide();
    $('.telephoneEmptyError').hide();
    $('.postcodeFormatError').hide();
    $('.termsAgreedError').hide();
    $('.simswap-store-container').hide();
    $('#show-address').hide();
    $('.pickupStoreError').hide();
    $('#country').addClass('form-floating');

    $('#home-delivery').click(function() {
        $('.simswap-store-container').hide();
        if($('.home-delivery-options-container').is(':visible')){
            $('.home-delivery-options-container').hide();
        }else{
            if(($("#customer_loggedin").val()) && $("#customer_addresses_count").val() > 0){
                $('.home-delivery-options:first').prop('checked', true);
            }else{
                $('#add-new-address').prop('checked', true);
                $('.new-address-fields-container').show();
            }
            $('.home-delivery-options-container').show();
        }
    });

    $('#pickup-from-store').click(function() {
        if($('.home-delivery-options-container').is(':visible')){
            $('.home-delivery-options-container').hide();
        }
    });

    $('#add-new-address').click(function() {
        if (!$('.new-address-fields-container').is(':visible')){
            $('.new-address-fields-container').show();
        }
    });

    $('.home-delivery-options').click(function() {
        if($('.new-address-fields-container').is(':visible')){
            $('.new-address-fields-container').hide();
        }else{
            $('#add-new-address').prop('checked', true);
        }
    });

    if($('#pickup-from-store').is(':checked')){
        $('.simswap-store-container').show();
    }

    $('#pickup-from-store').click(function() {
        $('.simswap-store-container').show();
    });

    $('select[name="pickup_store"]').on('change', function() {
        var selectedValue = $(this).val();
        if (selectedValue !== '') {
            $('#show-address').show();
            $('.pickupStoreError').hide();

            var storeName = $(this).find('option:selected').text().trim();
            var storeStreet = $(this).find('option:selected').data('storestreet').replace(/\\n/g, '').trim();
            var storeCity = $(this).find('option:selected').data('storecity').trim();
            var storeZipcode = $(this).find('option:selected').data('storezipcode');
            var storeState = $(this).find('option:selected').data('storestate');
            var storeCountry = $(this).find('option:selected').data('storecountry');
            var storeTelephone = $(this).find('option:selected').data('storetelephone');
            var storeEmail = $(this).find('option:selected').data('storeemail');
            var storeLatitude = $(this).find('option:selected').data('storelatitude');
            var storeLongitude = $(this).find('option:selected').data('storelongitude');
            var storeImage = $(this).find('option:selected').data('storeimage');
            var storeWebsiteUrl = $(this).find('option:selected').data('storewebsiteurl');
            var storeFacebookUrl = $(this).find('option:selected').data('storefacebookurl');
            var storeTwitterUrl = $(this).find('option:selected').data('storetwitterurl');

            $('.store-data[data-store-name]').text(storeName);
            $('.store-data[data-store-street]').text(storeStreet + ',');
            $('.store-data[data-store-city]').text(storeCity + ', ' + storeZipcode);
            $('.store-data[data-store-state]').text(storeState + ', ' + storeCountry);
            $('.store-data[data-store-telephone]').text(storeTelephone);
            $('.store-data[data-store-email]').text(storeEmail);

            if(storeLatitude == "" || storeLongitude == ""){
                $('.store-data[data-store-location]').hide();
            }else{
                $('.store-data[data-store-location]').show();
                var locationUrl = 'http://maps.google.com/?daddr=' + storeLatitude + ',' + storeLongitude;
                $('.store-data[data-store-location]').attr('href', locationUrl);
            }

            if(storeImage != ''){
                // var imageUrl = url.build('pub/media/magedelight/storepickup/storeinfo/image'+ storeImage);
                $('.store-data[data-store-image]').attr('src', storeImage);;
            }

            if(storeWebsiteUrl != ''){
                $('.store-data[data-store-website]').attr('href', storeWebsiteUrl);
            }
            if(storeFacebookUrl != ''){
                $('.store-data[data-store-facebook]').attr('href', storeFacebookUrl);
            }
            if(storeTwitterUrl != ''){
                $('.store-data[data-store-twitter]').attr('href', storeTwitterUrl);
            }
        }else{
            $('#show-address').hide();
        }
    });

    $('#form-validate').submit(function(e){
        $('.swapNumberFormatError').hide();
        $('.swapNumberLengthError').hide();
        $('.civilIdFormatError').hide();
        $('.civilIdLengthError').hide();
        $('.companyEmptyError').hide();
        $('.telephoneFormatError').hide();
        $('.telephoneLengthError').hide();
        $('.telephoneEmptyError').hide();
        $('.postcodeFormatError').hide();
        $('.termsAgreedError').hide();
        $('.pickupStoreError').hide();


        let swapNumber = $("#swap-number").val();
        let civilId = $("#civil-id").val();
        let telephoneNumber = $("#telephone").val();
        let postcode = $("#zip").val();
        let companyName = $("#company").val();

        let simswapValidationError = 0;

        if(swapNumber != ""){
            if(/\D/.test(swapNumber)) {
                $('.swapNumberFormatError').show();
                simswapValidationError = 1;
            }else if(swapNumber.length < '10'){
                $('.swapNumberLengthError').show();
                simswapValidationError = 1;
            }
        }

        if(civilId != ""){
            if(/\D/.test(civilId)) {
                $('.civilIdFormatError').show();
                simswapValidationError = 1;
            }else if(civilId.length < '7'){
                $('.civilIdLengthError').show();
                simswapValidationError = 1;
            }
        }

        if($('#add-new-address').is(':checked')){
            if(telephoneNumber != ""){
                if(/\D/.test(telephoneNumber)) {
                    $('.telephoneFormatError').show();
                    simswapValidationError = 1;
                }else if(telephoneNumber.length < '10'){
                    $('.telephoneLengthError').show();
                    simswapValidationError = 1;
                }
            } else{
                $('.telephoneEmptyError').show();
                simswapValidationError = 1;
            }

            if(companyName == ""){
                $('.companyEmptyError').show();
                simswapValidationError = 1;
            }

            if(postcode != ""){
                if(/\D/.test(postcode)) {
                    $('.postcodeFormatError').show();
                    simswapValidationError = 1;
                }
            }
        }

        if (!$('#terms_agreed').is(':checked')) {
            $('.termsAgreedError').show();
            simswapValidationError = 1;
        }

        if (!$('#add-new-address').is(':checked')) {
            if($('#pickup-from-store').is(':checked')){
                if($('select[name="pickup_store"]').val() != ''){
                    $("#company").val($(this).find('option:selected').text().trim());
                    $("#telephone").val($(this).find('option:selected').data('storetelephone'));
                    $("#street_1").val($(this).find('option:selected').data('storestreet').replace(/\\n/g, '').trim());
                    $("#country").val($(this).find('option:selected').data('storecountry'));
                    $("#city").val($(this).find('option:selected').data('storecity').trim());
                    $("#zip").val($(this).find('option:selected').data('storezipcode'));
                }else{
                    simswapValidationError = 1;
                    $('.pickupStoreError').show();
                }
            }else{
                let selectedValue = $("input[name='home-delivery-options']:checked");
                $("#company").val(selectedValue.data("company"));
                $("#telephone").val(selectedValue.data("telephone"));
                $("#street_1").val(selectedValue.data("street"));
                $("#country").val(selectedValue.data("country_id"));
                $("#city").val(selectedValue.data("city"));
                $("#zip").val(selectedValue.data("postcode"));
            }

        }

        if ($('#save_address_book').is(':checked')) {
            $('#save_to_address_book_flag').val("true");
        }

        if ($('#pickup-from-store').is(':checked')) {
            $('#store_pickup_flag').val("true");
        }

        if (simswapValidationError > 0){
            e.preventDefault();
            return false;
        }

    });

});
