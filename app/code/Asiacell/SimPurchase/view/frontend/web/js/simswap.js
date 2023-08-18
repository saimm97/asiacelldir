define(['jquery','jquery/ui','mage/translate'],function($){
    "use strict";

    $('#country').addClass('form-floating');

    $('#home-delivery').click(function() {
        $('.simswap-store-container').hide();
        if($('.home-delivery-options-container').is(':visible')){
            $('.home-delivery-options-container').hide();
        }else{
            $('.home-delivery-options-container').show();
            if(($("#customer_loggedin").val()) && $("#customer_addresses_count").val() > 0){
                $('.home-delivery-options:first').prop('checked', true);
            }else{
                $('#add-new-address').prop('checked', true);
                $('.new-address-fields-container').show();
            }
        }
    });

    $('#pickup-from-store').click(function() {
        $('#add-new-address').prop('checked', false);
        if($('.home-delivery-options-container').is(':visible')){
            $('.home-delivery-options-container').hide();
        }
    });

    $('#add-new-address').click(function() {
        if (!$('.new-address-fields-container').is(':visible')){
            $('.new-address-fields-container').show();
        }
    });

    $('.customer-delivery-address-container').click(function() {
        if($('.new-address-fields-container').is(':visible')){
            $('.new-address-fields-container').hide();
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

            var storeName = $(this).find('option:selected').data('storename').trim();
            var storeCity = $(this).find('option:selected').data('storecity').trim();
            var storeLatitude = $(this).find('option:selected').data('storelatitude');
            var storeLongitude = $(this).find('option:selected').data('storelongitude');

            $('.store-data[data-store-name]').text(storeName);
            $('.store-data[data-store-city]').text(storeCity);

            if(storeLatitude == "" || storeLongitude == ""){
                $('.store-data[data-store-location]').hide();
            }else{
                $('.store-data[data-store-location]').show();
                var locationUrl = 'http://maps.google.com/?daddr=' + storeLatitude + ',' + storeLongitude;
                $('.store-data[data-store-location]').attr('href', locationUrl);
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

        if($('#home-delivery').is(':checked') && $('#add-new-address').is(':checked')){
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
        }else{
            $('.new-address-fields-container').hide();
        }

        if (!$('#terms_agreed').is(':checked')) {
            $('.termsAgreedError').show();
            simswapValidationError = 1;
        }

        if (!$('#add-new-address').is(':checked')) {
            if($('#pickup-from-store').is(':checked')){
                if($('select[name="pickup_store"]').val() != ''){
                    //case when pickup from store is selected
                    $("#company").val($(this).find('option:selected').data('storename').trim());
                    $("#telephone").val($(this).find('option:selected').data('storetelephone'));
                    $("#street_1").val($(this).find('option:selected').data('storestreet').replace(/\\n/g, '').trim());
                    $("#country").val($(this).find('option:selected').data('storecountry'));
                    $("#custom_region").val($(this).find('option:selected').data('storestate'));
                    $("#city").val($(this).find('option:selected').data('storecity').trim());
                    $("#zip").val($(this).find('option:selected').data('storezipcode'));
                }else{
                    simswapValidationError = 1;
                    $('.pickupStoreError').show();
                }
            }else{
                //case when existing address is selected
                let selectedValue = $("input[name='home-delivery-options']:checked");
                $("#company").val(selectedValue.data("company"));
                $("#telephone").val(selectedValue.data("telephone"));
                $("#street_1").val(selectedValue.data("street"));
                $("#country").val(selectedValue.data("country_id"));
                $("#custom_region").val(selectedValue.data("customregion"));
                $("#city").val(selectedValue.data("city"));
                $("#zip").val(selectedValue.data("postcode"));
            }
        }else{
            //case when address form is submitted
            if ($("#form_region_id").val() !== '0') {
                $("#custom_region").val($("#region_id").val());
            } else if ($("#form_region").val() !== null) {
                $("#custom_region").val($("#region").val());
            } else {
                $("#custom_region").val('');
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
