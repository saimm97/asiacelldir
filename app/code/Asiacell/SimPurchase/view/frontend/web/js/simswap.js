require([
    'jquery',
    'jquery/ui',
    'mage/translate',
    'mage/url',
    'mage/mage',
],function($,urlBuilder){
    "use strict";

    $(document).ready(function(){
        $('#home-delivery').click();
        $(".swapBeginningError").css('display','none')
        $("#swap-number").on("input", function() {
            $(".swapBeginningError").css('display','none')
            let inputValue = $(this).val();
            if (inputValue.startsWith('0')) {
                $(".swapBeginningError").css('display','block')
                inputValue = inputValue.substring(1);
                $(this).val(inputValue);
            }
        });

        $(".telBeginningError").css('display','none')
        $("#telephone").on("input", function() {
            $(".telBeginningError").css('display','none')
            let inputValue = $(this).val();
            if (inputValue.startsWith('0')) {
                $(".telBeginningError").css('display','block')
                inputValue = inputValue.substring(1);
                $(this).val(inputValue);
            }
        });
    })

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

    // $('#pickup-from-store').click(function() {
    //     $('#add-new-address').prop('checked', false);
    //     if($('.home-delivery-options-container').is(':visible')){
    //         $('.home-delivery-options-container').hide();
    //     }
    // });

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

    // if($('#pickup-from-store').is(':checked')){
    //     $('.simswap-store-container').show();
    // }

    // $('#pickup-from-store').click(function() {
    //     $('.simswap-store-container').show();
    // });

    // $('select[name="pickup_store"]').on('change', function() {
    //     var selectedValue = $(this).val();
    //     if (selectedValue !== '') {
    //         $('#show-address').show();
    //         $('.pickupStoreError').hide();
    //
    //         var storeName = $(this).find('option:selected').data('storename').trim();
    //         var storeCity = $(this).find('option:selected').data('storecity').trim();
    //         var storeLatitude = $(this).find('option:selected').data('storelatitude');
    //         var storeLongitude = $(this).find('option:selected').data('storelongitude');
    //
    //         $('.store-data[data-store-name]').text(storeName);
    //         $('.store-data[data-store-city]').text(storeCity);
    //
    //         if(storeLatitude == "" || storeLongitude == ""){
    //             $('.store-data[data-store-location]').hide();
    //         }else{
    //             $('.store-data[data-store-location]').show();
    //             var locationUrl = 'http://maps.google.com/?daddr=' + storeLatitude + ',' + storeLongitude;
    //             $('.store-data[data-store-location]').attr('href', locationUrl);
    //         }
    //     }else{
    //         $('#show-address').hide();
    //     }
    // });


    $(document).ready(function() {
        // Google maps integration
        var map = new google.maps.Map(document.getElementById('map_canvas'), {
            zoom: 13,
            center: new google.maps.LatLng(33.331296013978815, 44.40344854404548),
            mapTypeId: google.maps.MapTypeId.ROADMAP
        });

        var input = document.getElementById('searchTextField');
        const searchBox = new google.maps.places.SearchBox(input);
        map.controls[google.maps.ControlPosition.TOP_LEFT].push(input);

        map.addListener("bounds_changed", () => {
            searchBox.setBounds(map.getBounds());
        });
        let markers = [];

        var vMarker = new google.maps.Marker({
            position: new google.maps.LatLng(33.331296013978815, 44.40344854404548),
            draggable: true
        });
        markers.push(vMarker);
        google.maps.event.addListener(vMarker, 'dragend', function(evt) { console.log(evt.latLng.lat().toFixed(6)); console.log(evt.latLng.lng().toFixed(6));
            $('input[name="latitude"]').val(evt.latLng.lat().toFixed(6)).keyup();
            $('input[name="longitude"]').val(evt.latLng.lng().toFixed(6)).keyup();
            var latlng = new google.maps.LatLng(evt.latLng.lat(), evt.latLng.lng());
            var geocoder = geocoder = new google.maps.Geocoder();
            var  infowindow = new google.maps.InfoWindow();
            geocoder.geocode({
                'latLng': latlng
            }, function(results, status) {
                if (status == google.maps.GeocoderStatus.OK) {
                    console.log(results);
                    addressformated(results);

                }
            });
            map.panTo(evt.latLng);
        });

        map.setCenter(vMarker.position);

        vMarker.setMap(map);

        searchBox.addListener("places_changed", () => {
            const places = searchBox.getPlaces();
            if (places.length == 0) {
                return;
            }

            markers.forEach((marker) => {
                marker.setMap(null);
            });
            markers = [];


            const bounds = new google.maps.LatLngBounds();

            places.forEach((place) => {
                if (!place.geometry || !place.geometry.location) {
                    console.log("Returned place contains no geometry");
                    return;
                }


                var vMarker = new google.maps.Marker({
                    position: place.geometry.location,
                    draggable: true
                });
                markers.push(vMarker);
                var latlng = new google.maps.LatLng(place.geometry.location);
                var geocoder = geocoder = new google.maps.Geocoder();
                geocoder.geocode({
                    'latLng': latlng
                }, function(results, status) {
                    if (status == google.maps.GeocoderStatus.OK) { console.log(results);
                        addressformated(results);
                    }
                });
                google.maps.event.addListener(vMarker, 'dragend', function(evt) {
                    $('input[name="latitude"]').val(evt.latLng.lat().toFixed(6)).keyup();
                    $('input[name="longitude"]').val(evt.latLng.lng().toFixed(6)).keyup();
                    var latlng = new google.maps.LatLng(evt.latLng.lat(), evt.latLng.lng());
                    var geocoder = geocoder = new google.maps.Geocoder();
                    geocoder.geocode({
                        'latLng': latlng
                    }, function(results, status) {
                        if (status == google.maps.GeocoderStatus.OK) {//console.log(results);
                            addressformated(results);

                        }
                    });
                    map.panTo(evt.latLng);
                });

                map.setCenter(markers.position);

                vMarker.setMap(map);
                if (place.geometry.viewport) {

                    bounds.union(place.geometry.viewport);
                } else {
                    bounds.extend(place.geometry.location);
                }
            });
            map.fitBounds(bounds);
        });

        $(document).on('change', "select[name='governorate']", function() {
            getAreaCityOptions();
        });

        $(document).on('change', "select[name='area_city']", function() {
            $("input[name='city']").val($(this).val());
        });
        $(document).on('change', "#primary_shipping", function() {
            $("#primary_billing").prop('checked', this.checked);
        });
        function addressformated(results){
            var address_components = results[0].address_components;
            var components={};
            jQuery.each(address_components, function(k,v1) {
                jQuery.each(v1.types, function(k2, v2){components[v2]=v1.long_name});
            });
            console.log(components);
            var street;
            var street2;
            var city;
            var postal_code;
            var state;
            var country;

            if (components.premise) {
                street =components.premis;
            }
            if (!street) {
                street = components.sublocality;
            }
            if (!street) {
                street = components.establishment;
            }
            if (!street) {
                street = components.administrative_area_level_2;
            }
            if (components.sublocality_level_1) {
                street2=components.sublocality_level_1;
            }
            if(components.locality) {
                city = components.locality;
            }
            if(!city) {
                city = components.administrative_area_level_1;
            }
            if(components.postal_code) {
                postal_code = components.postal_code;
            }
            if(components.administrative_area_level_1) {
                state = components.administrative_area_level_1;
            }
            if(components.country) {
                country = components.country;
            }
            console.log(street+city+postal_code+state+country);
            $('#street_1').first().val(street).keyup();
            $('#city').val(city).keyup();
            if (postal_code)
            {
                $('#zip').val(postal_code).keyup();
            } else {
                $('#zip').val("10001")
            }
            $('#region').val(state).keyup();
        }
    });

});
