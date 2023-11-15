/*global define*/
define([
    'Magento_Ui/js/form/form',
    'uiRegistry',
    'ko',
    'underscore',
    'jquery',
    'mage/url',
    'Magento_Checkout/js/model/step-navigator',
    'mage/translate',
    'Magento_Customer/js/model/address-list',
    'Magento_Checkout/js/model/cart/totals-processor/default',
    'Magento_Checkout/js/model/cart/cache',
    'mage/calendar',
    'Magento_Checkout/js/model/quote',
    'Magento_Customer/js/model/customer'
], function(
    Component,
    uiRegistry,
    ko,
    _,
    $,
    url,
    stepNavigator,
    $t,
    addressList,
    defaultTotal,
    cartCache,
    calendar,
    quote,
    customer
) {
    'use strict';
    var formKey = window.checkoutConfig.formKey,
    currentDate = new Date(),
    dobMinDate = new Date(1930, 0, 1),
    dobYearRange = '1930:'+(currentDate.getFullYear() - 13),
    kycYearRange = currentDate.getFullYear()+':'+(currentDate.getFullYear() + 10),
    cartItems = window.checkoutConfig.quoteItemData;
        $(document).on("change",'.multi', function(){
            var fileExtension = ['pdf','doc','docx','xls','xlsx'];
            if ($.inArray($(this).val().split('.').pop().toLowerCase(), fileExtension) == -1) {
                $(this).next('.file-error').empty().show().html($.mage.__('Invalid Format! Format Must Be pdf, doc, xls or docx.')).delay(3000).fadeOut(300);
                $(this).replaceWith($(this).val('').clone(true));
            }
        });
        $(document).on("click",'.close', function(){
             $(this).closest("span.upload-doc-set").find("input[name='attachment']").val("");
             jQuery("#submitajax").css("display", "block");
        });
        $(document).on("click",'.close1', function(){
             $(this).closest("span.upload-doc-set").find("input[name='attachment1']").val("");
             jQuery("#submitajax1").css("display", "block");
        });

        $(document).on("input", '#entry-phone', function () {
            $(".zero-starting-error").addClass('d-none');
            let inputValue = $(this).val();
            if (inputValue.startsWith('0')) {
                $(".zero-starting-error").removeClass('d-none')
                inputValue = inputValue.substring(1);
                $(this).val(inputValue);
            }
            if (inputValue.length > 10) {
                inputValue = inputValue.substring(0, 10);
                $(this).val(inputValue);
            }
        });

    return Component.extend({
        isCustomerLoggedIn: customer.isLoggedIn,
        customerFirstName: isCustomerLoggedIn ? customer.customerData.firstname : '',
        customerLastName: isCustomerLoggedIn ? customer.customerData.lastname : '',
        customerPhoneNumber: isCustomerLoggedIn ? customer.customerData.custom_attributes.mobile_number.value : '',

        initialize: function () {
            this._super();
            // component initialization logic
            this.uploaddata();
            // ko.bindingHandlers.datepickerCallback = {
            //     init: function (element, valueAccessor, allBindingsAccessor) {
            //         var $el = $(element);
            //         var options = {
            //             changeMonth: true,
            //             changeYear: true,
            //             dateFormat: "dd-mm-yy"
            //         };
            //         var dobOptions = {
            //             yearRange: dobYearRange,
            //             minDate: dobMinDate,
            //             maxDate: '-13Y',
            //             changeMonth: true,
            //             changeYear: true,
            //             dateFormat: "dd-mm-yy",
            //             defaultDate: '01-01-1995'
            //         };
            //         if ($el.hasClass('manual-entry-dob')) {
            //             $el.datepicker(dobOptions);
            //         } else {
            //             $el.datepicker(options);
            //         }
            //         var writable = valueAccessor();
            //         if (!ko.isObservable(writable)) {
            //             var propWriters = allBindingsAccessor()._ko_property_writers;
            //             if (propWriters && propWriters.datepicker) {
            //                 writable = propWriters.datepicker;
            //             } else {
            //                 return;
            //             }
            //         }
            //         writable($(element).datepicker("getDate"));
            //     },
            //     update: function (element, valueAccessor) {
            //         var widget = $(element).data("DatePicker");
            //         if (widget) {
            //             var date = ko.utils.unwrapObservable(valueAccessor());
            //             widget.date(date);
            //         }
            //     }
            // };
            return this;
        },

        /**
         * Form submit handler
         *
         * This method can have any name.
         */
        onSubmit: function() {
            $('#callbackdetail-checkout-form .error').remove();

            var self = this,
            formCheck = true;
            self.uploaddata();
            $('#callbackdetail-checkout-form').find('.required-entry').each(function () {
                if ($(this).val() === '' || $(this).val().length === 0) {
                    formCheck = false;
                    $(this).addClass('mage-error');
                    $(this).after('<span class="error field-error">' + $t('This is a required field.') + '</span>');
                } else {
                    $(this).removeClass('mage-error');
                }
            });
            /*if( $("#attachment-file").val() == '' ){
                var message = $t('upload document required.');
                $('#attachment').after('<div class="error field-error">'+message+'</div>');
                formCheck = false;
            }*/
            if (formCheck) {
                var callbackFormData = $('#callbackdetail-checkout-form').serializeArray();
                var postData = [],
                    firstName,
                    lastName,
                    dob;
                postData.push({
                    name: 'form_key',
                    value: formKey
                });
                $.map(callbackFormData, function(n, i){
                    postData.push({
                        name: n['name'],
                        value: n['value']
                    });
                    if (n['name'] == 'entry-firstname') {
                        firstName = n['value'];
                    }
                    if (n['name'] == 'entry-lastname') {
                        lastName = n['value'];
                    }
                    if (n['name'] == 'date_field') {
                        dob = n['value'];
                    }
                });
                this.saveCallbackData(postData);
            }
        },

        uploaddata: function() {
            setTimeout(function() {
              $("#submitajax").click(function(){
               var file_data = $("#attachment").prop("files")[0];
                var form_data = new FormData();
                form_data.append("attachment", file_data);
                $(".error").remove();
                $.ajax({
                    url: url.build('checkoutcallback'),
                    type: 'POST',
                    data: form_data,
                    enctype: 'multipart/form-data',
                    cache: false,
                    contentType: false,  //this is must required
                    processData: false, //this is must required
                    beforeSend: function() {
                        $('body').trigger('processStart');
                    },
                    success: function (response) {
                        var response = $.parseJSON(response);
                        if (response.error) {
                            $('#attachment').after('<div class="error field-error">'+response.message+'</div>');
                        }else{
                            $("#responce1").text(response.message);
                            $('#responce1').addClass('success');
                            jQuery("#submitajax").css("display", "none");
                            $('#attachment-file').val(file_data.name);
                        }
                        $('body').trigger('processStop');
                    },
                    error: function (data) {
                        console.log(data);
                    }
                });
             });
             $("#submitajax1").click(function(){
                var file_data = $("#attachment1").prop("files")[0];
                var form_data = new FormData();
                form_data.append("attachment1", file_data);
                $(".error").remove();
                $.ajax({
                    url: url.build('checkoutcallback'),
                    type: 'POST',
                    data: form_data,
                    enctype: 'multipart/form-data',
                    cache: false,
                    contentType: false,  //this is must required
                    processData: false, //this is must required
                    beforeSend: function() {
                        $('body').trigger('processStart');
                    },
                    success: function (response) {
                        var response = $.parseJSON(response);
                        if (response.error) {
                            $('#responce2').after('<div class="error field-error">'+response.message+'</div>');
                        }else{
                            $("#responce2").html(response.message);
                            $('#responce2').addClass('success');
                            jQuery("#submitajax1").css("display", "none");
                            $('#attachment1-file').val(file_data.name);
                        }
                        $('body').trigger('processStop');
                    },
                    error: function (data) {
                        console.log(data);
                    }
                });
             });
            }, 5000);
        },

        saveCallbackData(postData){
            postData.push({
                name: 'savedata',
                value: 1
            });
            $.ajax({
                url: url.build('checkoutcallback'),
                type: 'POST',
                data: postData,
                dataType: 'json',
                showLoader: true,
                success: function (data) {
                    if (data.success && data.error == false) {
                        //$('#shipping-method-buttons-container button.continue').trigger('click');
                        $('#co-shipping-method-form').trigger('submit');
                    }
                },
                error: function (data) {
                    console.log(data);
                }
            });
        },

        showShippingWithAddressForm: function() {
            var methodCode = this.source.get('params.methodCode');
            if (methodCode !== '') {
                if (methodCode === 'storepickup') {
                    $('#checkout-step-shipping .field.addresses').hide();
                    $('#checkout-step-shipping #opc-new-shipping-address').hide();
                    $('#checkout-step-shipping #shipping-new-address-form').hide();
                    $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
                    $("#checkout-step-shipping .new-address-popup").show();
                } else {
                    $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').show();
                    var deliveryRadio = $('.select-shop .controls .radio').is(':checked');
                    if (deliveryRadio) {
                        $('.select-shop .controls .radio').prop("checked", true);
                        $('#checkout-step-shipping .field.addresses').hide();
                        $('.home-delivery-location-options .select-shop .controls.select #delivery-shop').show();
                        if ($.localStorage.get('selected-delivery-shop-id')) {
                            $('.home-delivery-location-options .select-shop .controls.select #delivery-district').show();
                        } else {
                            $('.home-delivery-location-options .select-shop .controls.select #delivery-district').hide();
                        }
                    } else {
                        $('.auto-detect-location .controls .radio').prop("checked", true);
                        $('#checkout-step-shipping .field.addresses').show();
                        $("#checkout-step-shipping .new-address-popup").show();
                        $('.home-delivery-location-options .select-shop .controls.select #delivery-shop').hide();
                        $('.home-delivery-location-options .select-shop .controls.select #delivery-district').hide();
                    }
                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').hide();
                }
            }
            $("#callbackdetail").addClass('d-none');
            $("#shipping .step-title").show();
            //$("#checkout-step-shipping .addresses").show();
            /* $("#checkout-step-shipping .new-address-popup").show(); */
            $("#opc-shipping_method").show();
            $('#shipping-step-title').show();
        }
    });
});
