/*global define*/
define([
    'Magento_Ui/js/form/form',
    'jquery'
], function(
    Component,
    $
) {
    'use strict';
    return Component.extend({
        initialize: function () {
            this._super();
            // component initialization logic

            return this;
        },

        renderMap: function () {
            // Creating map object
            var map = new google.maps.Map(document.getElementById('map_canvas'), {
                zoom: 10,
                center: new google.maps.LatLng(29.378586, 47.990341),
                mapTypeId: google.maps.MapTypeId.ROADMAP
            });
            /*search map marker*/
            var input = document.getElementById('searchTextField');
            const searchBox = new google.maps.places.SearchBox(input);
            map.controls[google.maps.ControlPosition.TOP_LEFT].push(input);
            // Bias the SearchBox results towards current map's viewport.
            map.addListener("bounds_changed", () => {
                searchBox.setBounds(map.getBounds());
            });
            let markers = [];
            // creates a draggable marker to the given coords
            var vMarker = new google.maps.Marker({
                position: new google.maps.LatLng(29.378586, 47.990341),
                draggable: true
            });
            markers.push(vMarker);
            google.maps.event.addListener(vMarker, 'dragend', function (evt) {
                $('input[name="custom_attributes[latitude]"]').val(evt.latLng.lat().toFixed(6)).keyup();
                $('input[name="custom_attributes[longitude]"]').val(evt.latLng.lng().toFixed(6)).keyup();
                /*location drage*/
                var latlng = new google.maps.LatLng(evt.latLng.lat(), evt.latLng.lng());
                var geocoder = geocoder = new google.maps.Geocoder();
                geocoder.geocode({ 'latLng': latlng }, function (results, status) {
                    if (status == google.maps.GeocoderStatus.OK) {
                        if (results[1]) {
                            if (results[1].address_components[0].types[0] == 'plus_code') {
                                var str = results[1].formatted_address.replace(results[1].address_components[0].long_name, '');
                                var plus_code = str.replace(',', '');
                                $('input[name="street[0]"]').val(plus_code).keyup();
                            } else {
                                $('input[name="street[0]"]').val(results[1].formatted_address).keyup();
                            }
                        }
                    }
                });
                /*close*/
                map.panTo(evt.latLng);
            });
            // centers the map on markers coords
            map.setCenter(vMarker.position);
            // adds the marker on the map
            vMarker.setMap(map);
            // Listen for the event fired when the user selects a prediction and retrieve
            // more details for that place.
            searchBox.addListener("places_changed", () => {
                const places = searchBox.getPlaces();
                if (places.length == 0) {
                    return;
                }
                // Clear out the old markers.
                markers.forEach((marker) => {
                    marker.setMap(null);
                });
                markers = [];

                // For each place, get the icon, name and location.
                const bounds = new google.maps.LatLngBounds();

                places.forEach((place) => {
                    if (!place.geometry || !place.geometry.location) {
                        console.log("Returned place contains no geometry");
                        return;
                    }

                    // Create a marker for each place.
                    var vMarker = new google.maps.Marker({
                        position: place.geometry.location,
                        draggable: true
                    });
                    markers.push(vMarker);
                    var latlng = new google.maps.LatLng(place.geometry.location);
                    var geocoder = geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ 'latLng': latlng }, function (results, status) {
                        if (status == google.maps.GeocoderStatus.OK) {
                            if (results[1]) {
                                var inputserchboxval = jQuery("#searchTextField").val();
                                $('input[name="street[0]"]').val(inputserchboxval).keyup();
                            }
                        }
                    });
                    google.maps.event.addListener(vMarker, 'dragend', function (evt) {
                        $('input[name="custom_attributes[latitude]"]').val(evt.latLng.lat().toFixed(6)).keyup();
                        $('input[name="custom_attributes[longitude]"]').val(evt.latLng.lng().toFixed(6)).keyup();
                        /*location drage*/
                        var latlng = new google.maps.LatLng(evt.latLng.lat(), evt.latLng.lng());
                        var geocoder = geocoder = new google.maps.Geocoder();
                        geocoder.geocode({ 'latLng': latlng }, function (results, status) {
                        if (status == google.maps.GeocoderStatus.OK) {
                            if (results[1]) {
                                if (results[1].address_components[0].types[0] == 'plus_code') {
                                    var str = results[1].formatted_address.replace(results[1].address_components[0].long_name, '');
                                    var plus_code = str.replace(',', '');
                                    $('input[name="street[0]"]').val(plus_code).keyup();
                                } else {
                                    $('input[name="street[0]"]').val(results[1].formatted_address).keyup();
                                }
                            }
                        }
                        });
                        /*close*/
                        map.panTo(evt.latLng);
                    });
                    // centers the map on markers coords
                    map.setCenter(markers.position);
                    // adds the marker on the map
                    vMarker.setMap(map);
                    if (place.geometry.viewport) {
                        // Only geocodes have viewport.
                        bounds.union(place.geometry.viewport);
                    } else {
                        bounds.extend(place.geometry.location);
                    }
                });
                map.fitBounds(bounds);
            });
            /*close marker*/
        }
    });
});
