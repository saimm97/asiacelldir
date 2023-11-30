/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'jquery',
    'mage/url',
    'underscore',
    'Magento_Ui/js/form/form',
    'ko',
    'Magento_Customer/js/model/customer',
    'Magento_Customer/js/model/address-list',
    'Magento_Checkout/js/model/address-converter',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/action/create-shipping-address',
    'Magento_Checkout/js/action/select-shipping-address',
    'Magento_Checkout/js/model/shipping-rates-validator',
    'Magento_Checkout/js/model/shipping-address/form-popup-state',
    'Magento_Checkout/js/model/shipping-service',
    'Magento_Checkout/js/action/select-shipping-method',
    'Magento_Checkout/js/model/shipping-rate-registry',
    'Magento_Checkout/js/action/set-shipping-information',
    'Magento_Checkout/js/model/step-navigator',
    'Magento_Ui/js/modal/modal',
    'Magento_Checkout/js/model/checkout-data-resolver',
    'Magento_Checkout/js/checkout-data',
    'uiRegistry',
    'mage/translate',
    'Magento_Checkout/js/model/shipping-rate-service'
], function (
    $,
    url,
    _,
    Component,
    ko,
    customer,
    addressList,
    addressConverter,
    quote,
    createShippingAddress,
    selectShippingAddress,
    shippingRatesValidator,
    formPopUpState,
    shippingService,
    selectShippingMethodAction,
    rateRegistry,
    setShippingInformationAction,
    stepNavigator,
    modal,
    checkoutDataResolver,
    checkoutData,
    registry,
    $t
) {
    'use strict';

    var popUp = null,
    cartItems = window.checkoutConfig.quoteItemData,
    quoteData = window.checkoutConfig.quoteData;

    return Component.extend({
        defaults: {
            template: 'Magento_Checkout/shipping',
            shippingFormTemplate: 'Magento_Checkout/shipping-address/form',
            shippingMethodListTemplate: 'Magento_Checkout/shipping-address/shipping-method-list',
            shippingMethodItemTemplate: 'Magento_Checkout/shipping-address/shipping-method-item',
            imports: {
                countryOptions: '${ $.parentName }.shippingAddress.shipping-address-fieldset.country_id:indexedOptions'
            }
        },
        visible: ko.observable(!quote.isVirtual()),
        errorValidationMessage: ko.observable(false),
        isCustomerLoggedIn: customer.isLoggedIn,
        isFormPopUpVisible: ko.observable(false),
        isFormInline: addressList().length === 0,
        isNewAddressAdded: ko.observable(false),
        saveInAddressBook: 1,
        quoteIsVirtual: quote.isVirtual(),

        /**
         * @return {exports}
         */
        initialize: function () {
            $.ajax({
                url: url.build('acvendor/check/vendor'),
                dataType: 'json',
                success: function (data) {
                    if (data.isSeller) {
                        $.localStorage.set('isOtherVendor', true);
                    } else {
                        $.localStorage.set('isOtherVendor', false);
                    }
                },
                error: function (data) {
                    console.log(data);
                }
            });
            
            $.localStorage.set('is-initial-loading', true);
            $.localStorage.set('isloadDeliveryShop', true);
            $.localStorage.set('is-delivery-destrict', false);
            $.localStorage.set('is-delivery-estimation', false);
            $.localStorage.set('selected-delivery-shop-id', false);
            var interval12 = setInterval(function(){
                if ( $( ".opc-block-summary .grand.totals .price" ).length ) { 
                    var OrginalTotal = window.checkoutConfig.quoteData.base_subtotal.replace('IQD','').replace(',','').trim();   
						
                    jQuery('.opc-block-summary .grand.totals .price').attr('data-price',OrginalTotal.match(/\d+/g));
                   if(jQuery('.confirmed-number-data').length > 0){
                        var WebAddress = window.location.hash.substr(1);
                        if (WebAddress == 'shipping') {
                            $(".table.data.table.table-totals.custom-totals").hide();
                        }else{
                            $(".table.data.table.table-totals.custom-totals").show();
                        }
                   }
                   
                    clearInterval(interval12);
                }
                //$(".table.data.table.table-totals.custom-totals").hide();
				setTimeout(function(){ 
                    jQuery(".table-checkout-shipping-method .col-method input:radio:first").attr("checked", true).trigger("click");
                }, 1000);
                setTimeout(function(){ 
                    jQuery(".table-checkout-shipping-method .col-method input:radio:first").click();
                }, 1500);
                $(".table-checkout-shipping-method .col-method input:radio:first").attr("checked", true).trigger("click");
            },300);
            this.removeDeliveryParamsFromQuote();
            var self = this,
                hasNewAddress,
                fieldsetName = 'checkout.steps.shipping-step.shippingAddress.shipping-address-fieldset';

            this._super();

            if (!quote.isVirtual()) {
                stepNavigator.registerStep(
                    'shipping',
                    '',
                    $t('Your Details'),
                    this.visible, _.bind(this.navigate, this),
                    this.sortOrder
                );
            }

            checkoutDataResolver.resolveShippingAddress();

            hasNewAddress = addressList.some(function (address) {
                return address.getType() == 'new-customer-address'; //eslint-disable-line eqeqeq
            });

            this.isNewAddressAdded(hasNewAddress);

            this.isFormPopUpVisible.subscribe(function (value) {
                if (value) {
                    var siteurl = url.build('customerlogindetails/index/index');
                    $.ajax({
                        type: 'POST',
                        url: siteurl,
                        showLoader: true,
                        cache: false,
                        success: function (response) {
                            //console.log(response);
                            var data = $.parseJSON(response);
                            if (data.message == 'true') {
                                var firstname = data.sfname;
                                var lastname = data.slname;
                                var email = data.semail;
                                var telephone = data.mobilenumber;
                                var city = data.scity;
                                jQuery('input[name="firstname"]').val(firstname).keyup();
                                jQuery('input[name="lastname"]').val(lastname).keyup();
                                jQuery('input[name="email"]').val(email).keyup();
                                jQuery('input[name="telephone"]').val(telephone).keyup();
                                jQuery('input[name="city"]').val(city).keyup();
                                var mobilenumber = data.mobilenumber;
                                if (mobilenumber != null) {
                                    if (mobilenumber.substring(0, 3) == '965' && mobilenumber.length >= 11) {
                                        mobilenumber = mobilenumber.substring(3, mobilenumber.length);
                                    }
                                    mobilenumber = mobilenumber.toString().substring(0, 8);
                                }
                                $('#telephone').val(mobilenumber);
                            }
                        }
                    });
                }
            });

            quote.shippingMethod.subscribe(function () {
                self.errorValidationMessage(false);
            });

            registry.async('checkoutProvider')(function (checkoutProvider) {
                var shippingAddressData = checkoutData.getShippingAddressFromData();

                if (shippingAddressData) {
                    checkoutProvider.set(
                        'shippingAddress',
                        $.extend(true, {}, checkoutProvider.get('shippingAddress'), shippingAddressData)
                    );
                }
                checkoutProvider.on('shippingAddress', function (shippingAddrsData) {
                    if (shippingAddrsData.street && !_.isEmpty(shippingAddrsData.street[0])) {
                        checkoutData.setShippingAddressFromData(shippingAddrsData);
                    }
                });
                shippingRatesValidator.initFields(fieldsetName);
            });

            return this;
        },

        /**
         * @return {Boolean}
         */
        isAnyAddressEditable: function () {
            var editable = false;
            $.each(addressList(), function(index, v) {
                if (v.isEditable()) {
                    editable = true;
                }
            });
            return editable;
        },

        /**
         * Navigator change hash handler.
         *
         * @param {Object} step - navigation step
         */
        navigate: function (step) {
            step && step.isVisible(true);
        },

        /**
         * @return {*}
         */
        getPopUp: function () {
            var self = this,
                buttons;

            if (!popUp) {
                buttons = this.popUpForm.options.buttons;
                this.popUpForm.options.buttons = [
                    {
                        text: buttons.save.text ? buttons.save.text : $t('Save Address'),
                        class: buttons.save.class ? buttons.save.class : 'action primary action-save-address',
                        click: self.saveNewAddress.bind(self)
                    },
                    {
                        text: buttons.cancel.text ? buttons.cancel.text : $t('Cancel'),
                        class: buttons.cancel.class ? buttons.cancel.class : 'action secondary action-hide-popup',

                        /** @inheritdoc */
                        click: this.onClosePopUp.bind(this)
                    }
                ];

                /** @inheritdoc */
                this.popUpForm.options.closed = function () {
                    self.isFormPopUpVisible(false);
                };

                this.popUpForm.options.modalCloseBtnHandler = this.onClosePopUp.bind(this);
                this.popUpForm.options.keyEventHandlers = {
                    escapeKey: this.onClosePopUp.bind(this)
                };

                /** @inheritdoc */
                this.popUpForm.options.opened = function () {
                    // Store temporary address for revert action in case when user click cancel action
                    self.temporaryAddress = $.extend(true, {}, checkoutData.getShippingAddressFromData());
                };
                popUp = modal(this.popUpForm.options, $(this.popUpForm.element));
            }

            return popUp;
        },

        /**
         * Revert address and close modal.
         */
        onClosePopUp: function () {
            checkoutData.setShippingAddressFromData($.extend(true, {}, this.temporaryAddress));
            this.isFormPopUpVisible(false);
            $('input[name=deliveryAddress]').removeAttr("checked", "checked");
            $("#checkout-step-shipping").css("display", "block");
            // this.getPopUp().closeModal();
        },

        /**
         * Show address form popup
         */
        showFormPopUp: function () {
            //this.isFormPopUpVisible(true);
            $('#checkout-step-shipping #opc-new-shipping-address').show();
            $('#checkout-step-shipping #shipping-new-address-form').show();
            $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
            $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').hide();
            $('#checkout-step-shipping .opc-help-cms').show();
        },

        /**
         * Show Callback form
         */
        showCallbackform: function () {
            if (quote.shippingMethod()) {
                this.source.set('params.methodCode', quote.shippingMethod()['method_code']);
                if (quote.shippingMethod()['method_code'] === "storepickup") {
                    if ($(".storepickup-selector").val() === '') {
                        $(".storepickup-selector-error").removeClass("d-none");
                        return false;
                    } else {
                        $(".storepickup-selector-error").addClass("d-none");
                    }
                }
            }
            //this.isFormPopUpVisible(true);
            $("#callbackdetail").removeClass('d-none');
            $("#shipping .step-title").hide();
            $('#checkout-step-shipping #opc-new-shipping-address').hide();
            $('#checkout-step-shipping #shipping-new-address-form').hide();
            $("#checkout-step-shipping .addresses").hide();
            $("#checkout-step-shipping .new-address-popup").hide();
            $("#opc-shipping_method").hide();
            $('#shipping-step-title').hide();
            $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
        },

        /**
         * hide New Address form
         */
        hideNewAddressform: function () {
            var editable = false;
            $.each(addressList(), function(index, v) {
                if (v.isEditable()) {
                    editable = true;
                }
            });
            $('#checkout-step-shipping #opc-new-shipping-address').hide();
            $('#checkout-step-shipping #shipping-new-address-form').hide();
            $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').show();
            $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
            if (editable) {
                $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
            }
        },

        /**
         * Save new shipping address
         */
        saveNewAddress: function () {
            var addressData,
                newShippingAddress;

            this.source.set('params.invalid', false);
            this.triggerShippingDataValidateEvent();

            if (!this.source.get('params.invalid')) {
                addressData = this.source.get('shippingAddress');
                // if user clicked the checkbox, its value is true or false. Need to convert.
                addressData['save_in_address_book'] = this.saveInAddressBook ? 1 : 0;

                // New address must be selected as a shipping address
                newShippingAddress = createShippingAddress(addressData);
                selectShippingAddress(newShippingAddress);
                checkoutData.setSelectedShippingAddress(newShippingAddress.getKey());
                checkoutData.setNewCustomerShippingAddress($.extend(true, {}, addressData));
                this.isFormPopUpVisible(false);
                this.isNewAddressAdded(true);
                $('#checkout-step-shipping #opc-new-shipping-address').hide();
                $('#checkout-step-shipping #shipping-new-address-form').hide();
                $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
            }
        },

        /**
         * Shipping Method View
         */
        rates: shippingService.getShippingRates(),
        isLoading: shippingService.isLoading,
        isSelected: ko.computed(function () {
            if ($.localStorage.get('is-initial-loading')) {
                if (quote.shippingMethod()) {
                    if (quote.shippingMethod()['method_code'] === 'storepickup') {
                        //console.log("selected");
                        $.localStorage.set('is-not-display-address-method-clicked', true);
                        if (!$('#checkout-step-shipping .field.addresses').length) {
                            var interval1 = setInterval(function(){
                                if ($('#checkout-step-shipping .field.addresses').length) {
                                    clearInterval(interval1);
                                    //console.log("interval if selected");
                                    $('#checkout-step-shipping .field.addresses, #checkout-step-shipping .new-address-popup').hide();
                                    $('#checkout-step-shipping #opc-new-shipping-address').hide();
                                    $('#checkout-step-shipping #shipping-new-address-form').hide();
                                    $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                                    $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                                    $('#checkout-step-shipping .opc-help-cms').hide();
                                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
                                    $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
                                }
                            }, 100);
                        } else {
                            //console.log("else selected");
                            $('#checkout-step-shipping .field.addresses').hide();
                            $('#checkout-step-shipping #opc-new-shipping-address').hide();
                            $('#checkout-step-shipping #shipping-new-address-form').hide();
                            $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                            $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                            $('#checkout-step-shipping .opc-help-cms').hide();
                            $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
                            $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
                        }
                    }
                }
                $.localStorage.set('is-initial-loading', false);
            }
            $(".action-hide-popup").trigger("click");
            return quote.shippingMethod() ?
                quote.shippingMethod()['carrier_code'] + '_' + quote.shippingMethod()['method_code'] :
                null;
        }),

        /**
         * @param {Object} shippingMethod
         * @return {Boolean}
         */
        selectShippingMethod: function (shippingMethod) {
            var editable = false;
            $.each(addressList(), function(index, v) {
                if (v.isEditable()) {
                    editable = true;
                }
            });
            $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').show();
            $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
            $('#checkout-step-shipping #opc-new-shipping-address').hide();
            $('#checkout-step-shipping #shipping-new-address-form').hide();
            $('#checkout-step-shipping .opc-help-cms').hide();
            if (shippingMethod) {
                if (shippingMethod['method_code'] === 'storepickup') {
                    $.localStorage.set('is-not-display-address-method-clicked', true);
                    if (!$('#shipping.checkout-shipping-address').length) {
                        var interval = setInterval(function(){
                            if ($('#shipping.checkout-shipping-address').length) {
                                clearInterval(interval);
                                $('#checkout-step-shipping .field.addresses').hide();
                                $('#checkout-step-shipping #opc-new-shipping-address').hide();
                                $('#checkout-step-shipping #shipping-new-address-form').hide();
                                $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                                $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                                $('#checkout-step-shipping .opc-help-cms').hide();
                                $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
                                $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
                            }
                        }, 100);
                    } else {
                        $('#checkout-step-shipping .field.addresses').hide();
                        $('#checkout-step-shipping #opc-new-shipping-address').hide();
                        $('#checkout-step-shipping #shipping-new-address-form').hide();
                        $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                        $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                        $('#checkout-step-shipping .opc-help-cms').hide();
                        $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
                        $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
                        $("#checkout-step-shipping .new-address-popup").show();
                    }
                } else {
                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').hide();
                    $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').show();
                    var deliveryRadio = $('.select-shop .controls .radio').is(':checked');
                    if (deliveryRadio) {
                        $('.select-shop-options .select-shop .controls.select #delivery-shop, .select-shop-options .new-address-popup, .select-shop-options .new-address-popup button').show();
                        if ($.localStorage.get('selected-delivery-shop-id')) {
                            $('.select-shop-options .select-shop .controls.select #delivery-district').show();
                        } else {
                            $('.select-shop-options .select-shop .controls.select #delivery-district').hide();
                        }
                        $('#checkout-step-shipping .field.addresses, #checkout-step-shipping .new-address-popup').hide();
                        $('#checkout-step-shipping #opc-new-shipping-address').hide();
                        $('#checkout-step-shipping #shipping-new-address-form').hide();
                        $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                        $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                        $('#checkout-step-shipping .opc-help-cms').hide();
                        $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').hide();
                    } else {
                        if ($.localStorage.get('is-not-display-address-method-clicked')) {
                            $('#checkout-step-shipping .field.addresses, #checkout-step-shipping .new-address-popup').show();
                            $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').show();
                            $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                            $.localStorage.set('is-not-display-address-method-clicked', false);
                            if (editable) {
                                $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                            }
                        }
                        if (editable) {
                            $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                        }
                        if (addressList().length === 0) {
                            $('#checkout-step-shipping #opc-new-shipping-address').show();
                            $('#checkout-step-shipping #shipping-new-address-form').show();
                            $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').hide();
                            $('#checkout-step-shipping .opc-help-cms').show();
                        }
                    }
                }
            }

            if(jQuery('.table-checkout-shipping-method .col-method .radio').length > 0){
				var NewTotal = 0;
                var paylaterNewTotal = 0;
                var dollarIndianLocale = Intl.NumberFormat('ar-KU'); //en-IN
                /*if ($(".pay-later.custom-total .price").attr('data-price') !== undefined) {
                    var paylatertotal = jQuery('.pay-later.custom-total .price').attr('data-price').trim();
                }else{
                    var paylatertotal = 0;
                } */
				var language = jQuery('html').attr('lang');
				var PriceSign = 'IQD';
				if(language == 'ar'){
					PriceSign = 'دينار';
					var dollarIndianLocale = Intl.NumberFormat('ar-KU');
				}else if(language == 'ku'){
					PriceSign = 'دينار‏';
					var dollarIndianLocale = Intl.NumberFormat('ar-KU');
				}
                var CurrentTotal = jQuery('.opc-block-summary .grand.totals .price').attr('data-price').trim();
                var CurrentShipPrice = jQuery('.opc-block-summary .shipping.totals .price').text().replace(PriceSign,'').replace(',','').trim();
                var CurrentShipPrice = shippingMethod['amount'];
                if (shippingMethod['method_code'] === 'storepickup') {
                    if(CurrentShipPrice == 3000){
                            NewTotal = parseFloat(CurrentTotal) - 3000;
                            jQuery('.opc-block-summary .grand.totals .price').html(PriceSign+'&nbsp;'+dollarIndianLocale.format(NewTotal));
                            jQuery('.opc-block-summary .shipping.totals .price').html(PriceSign+'&nbsp;0');
                            /*if(paylatertotal>0){
                                paylaterNewTotal = parseFloat(paylatertotal) - 3000;
                            }else{
                                paylaterNewTotal = parseFloat(paylatertotal);
                            }
                            jQuery('.opc-block-summary .pay-later.custom-total .price').html('IQD&nbsp;'+dollarIndianLocale.format(paylaterNewTotal));*/
                    }
					
					 if(CurrentShipPrice == 0){
                            NewTotal = parseFloat(CurrentTotal);
                            jQuery('.opc-block-summary .grand.totals .price').html(PriceSign+'&nbsp;'+dollarIndianLocale.format(NewTotal));
                            jQuery('.opc-block-summary .shipping.totals .price').html(PriceSign+'&nbsp;'+dollarIndianLocale.format(0));
                            /* paylaterNewTotal = parseFloat(paylatertotal);
                            jQuery('.opc-block-summary .pay-later.custom-total .price').html('IQD&nbsp;'+dollarIndianLocale.format(paylaterNewTotal)); */
                        }
                }else{
                        if(CurrentShipPrice == 0){
                            NewTotal = parseFloat(CurrentTotal);
                            jQuery('.opc-block-summary .grand.totals .price').html(PriceSign+'&nbsp;'+dollarIndianLocale.format(NewTotal));
                            jQuery('.opc-block-summary .shipping.totals .price').html(PriceSign+'&nbsp;'+dollarIndianLocale.format(3000));
                            /* paylaterNewTotal = parseFloat(paylatertotal);
                            jQuery('.opc-block-summary .pay-later.custom-total .price').html('IQD&nbsp;'+dollarIndianLocale.format(paylaterNewTotal)); */
                        }

						if(CurrentShipPrice == 3000){
                            NewTotal = parseFloat(CurrentTotal) + 3000;
                            jQuery('.opc-block-summary .grand.totals .price').html(PriceSign+'&nbsp;'+dollarIndianLocale.format(NewTotal));
                            jQuery('.opc-block-summary .shipping.totals .price').html(PriceSign+'&nbsp;'+dollarIndianLocale.format(3000));
                            /* paylaterNewTotal = parseFloat(paylatertotal);
                            jQuery('.opc-block-summary .pay-later.custom-total .price').html('IQD&nbsp;'+dollarIndianLocale.format(paylaterNewTotal)); */
                        }		
                }
            }
            jQuery('.checkout-progress-step.shipping').on( "click", function() {
                $(".table.data.table.table-totals.custom-totals").hide();
				$('.custom-totals').addClass('d-none');
                /*var WebAddress = window.location.hash.substr(1);
                if (WebAddress == 'shipping') {
                    $(".table.data.table.table-totals.custom-totals").hide();
                }else{
                    $(".table.data.table.table-totals.custom-totals").show();
                }*/
            });
            selectShippingMethodAction(shippingMethod);
            checkoutData.setSelectedShippingRate(shippingMethod['carrier_code'] + '_' + shippingMethod['method_code']);

            return true;
        },

        /**
         * Set shipping information handler
         */
        setShippingInformation: function () {
            if (quote.shippingMethod()['method_code'] === "storepickup") {
                if ($(".storepickup-selector").val() === '') {
                    $(".storepickup-selector-error").removeClass("d-none");
                    return false;
                } else {
                    $(".storepickup-selector-error").addClass("d-none");
                }
            }
            if (this.validateShippingInformation()) {
                quote.billingAddress(null);
                checkoutDataResolver.resolveBillingAddress();
                registry.async('checkoutProvider')(function (checkoutProvider) {
                    var shippingAddressData = checkoutData.getShippingAddressFromData();

                    if (shippingAddressData) {
                        checkoutProvider.set(
                            'shippingAddress',
                            $.extend(true, {}, checkoutProvider.get('shippingAddress'), shippingAddressData)
                        );
                    }
                });
                setShippingInformationAction().done(
                    function () {
                        stepNavigator.next();
                        $('#update-custom-total').trigger('click');
                    }
                );
            }
        },

        /**
         * @return {Boolean}
         */
        validateShippingInformation: function () {
            var shippingAddress,
                addressData,
                loginFormSelector = 'form[data-role=email-with-possible-login]',
                emailValidationResult = customer.isLoggedIn(),
                field,
                option = _.isObject(this.countryOptions) && this.countryOptions[quote.shippingAddress().countryId],
                messageContainer = registry.get('checkout.errors').messageContainer;

            if (!quote.shippingMethod()) {
                this.errorValidationMessage(
                    $t('The shipping method is missing. Select the shipping method and try again.')
                );

                return false;
            }

            if (!customer.isLoggedIn()) {
                $(loginFormSelector).validation();
                emailValidationResult = Boolean($(loginFormSelector + ' input[name=username]').valid());
            }

            var deliveryRadio = $('.select-shop .controls .radio').is(':checked');
            if (quote.shippingMethod()['method_code'] !== 'storepickup' && !deliveryRadio) {
                if (this.isFormInline) {
                    this.source.set('params.invalid', false);
                    this.triggerShippingDataValidateEvent();

                    if (!quote.shippingMethod()['method_code']) {
                        this.errorValidationMessage(
                            $t('The shipping method is missing. Select the shipping method and try again.')
                        );
                    }

                    if (emailValidationResult &&
                        this.source.get('params.invalid') ||
                        !quote.shippingMethod()['method_code'] ||
                        !quote.shippingMethod()['carrier_code']
                    ) {
                        this.focusInvalid();

                        return false;
                    }

                    shippingAddress = quote.shippingAddress();
                    addressData = addressConverter.formAddressDataToQuoteAddress(
                        this.source.get('shippingAddress')
                    );

                    //Copy form data to quote shipping address object
                    for (field in addressData) {
                        if (addressData.hasOwnProperty(field) &&  //eslint-disable-line max-depth
                            shippingAddress.hasOwnProperty(field) &&
                            typeof addressData[field] != 'function' &&
                            _.isEqual(shippingAddress[field], addressData[field])
                        ) {
                            shippingAddress[field] = addressData[field];
                        } else if (typeof addressData[field] != 'function' &&
                            !_.isEqual(shippingAddress[field], addressData[field])) {
                            shippingAddress = addressData;
                            break;
                        }
                    }

                    //if (customer.isLoggedIn() && !this.isMigrationOrder() && !this.isEsimOrder() && !this.isRawSimOrder()) {
                    if (customer.isLoggedIn()) {
                        shippingAddress['save_in_address_book'] = 1;
                    }
                    selectShippingAddress(shippingAddress);
                } else if (customer.isLoggedIn() &&
                    option &&
                    option['is_region_required'] &&
                    !quote.shippingAddress().region
                ) {
                    messageContainer.addErrorMessage({
                        message: $t('Please specify a regionId in shipping address.')
                    });

                    return false;
                }
            }

            if (!emailValidationResult) {
                $(loginFormSelector + ' input[name=username]').focus();

                return false;
            }

            return true;
        },

        /**
         * Trigger Shipping data Validate Event.
         */
        triggerShippingDataValidateEvent: function () {
            this.source.trigger('shippingAddress.data.validate');

            if (this.source.get('shippingAddress.custom_attributes')) {
                this.source.trigger('shippingAddress.custom_attributes.data.validate');
            }
        },

        /**
         * Display call back form or not based on products
         */
        isDisplayCallBackForm: function () {
            var result = false;
            $.each(cartItems, function(index, v) {
                $.each(v.options, function(m, n) {
                    if (m == 'sim_purchase_cat_id') {
                        if (n.label == 'Sim Cat Id' && n.value != '') {
                            result = true;  
                        }
                    }
                });
            });
            return result;
        },

        triggerFormSubmit: function () {
            $('#shipping-step-title').hide();
            $(".table.data.table.table-totals.custom-totals").show();
			$('.custom-totals').removeClass('d-none');
            $('#co-shipping-method-form').trigger('submit');
            if (quote.shippingMethod()['method_code'] == "storepickup") {
                this.removeDeliveryParamsFromQuote();
            } else {
                if( $('.auto-detect-location .controls .radio').is(':checked') ){
                    this.removeDeliveryParamsFromQuote();
                }
            }
        },

        displayLocationAddresses: function (value) {
            var editable = false;
            $.each(addressList(), function(index, v) {
                if (v.isEditable()) {
                    editable = true;
                }
            });
            if (!$.localStorage.get('is-initial-loading')) {
                if (value == 'AUTO_DETECT') {
                    $('#checkout-step-shipping .field.addresses, #checkout-step-shipping .new-address-popup').show();
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').show();
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                    if (editable) {
                        $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                    }
                    if (addressList().length == 0) {
                        $('#checkout-step-shipping #opc-new-shipping-address').show();
                        $('#checkout-step-shipping #shipping-new-address-form').show();
                        $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').hide();
                        $('#checkout-step-shipping .opc-help-cms').show();
                    }
                    $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').show();
                    $('.select-shop-options .select-shop .controls.select #delivery-shop, .select-shop-options .new-address-popup, .select-shop-options .new-address-popup button').hide();
                    $('.select-shop-options .select-shop .controls.select #delivery-district').hide();
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                } else {
                    $('#checkout-step-shipping .field.addresses, #checkout-step-shipping .new-address-popup').hide();
                    $('#checkout-step-shipping #opc-new-shipping-address').hide();
                    $('#checkout-step-shipping #shipping-new-address-form').hide();
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                    $('#checkout-step-shipping .opc-help-cms').hide();
                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').hide();
                    $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').show();
                    $('.select-shop-options .select-shop .controls.select #delivery-shop, .select-shop-options .new-address-popup, .select-shop-options .new-address-popup button').show();
                    if ($.localStorage.get('selected-delivery-shop-id')) {
                        $('.select-shop-options .select-shop .controls.select #delivery-district').show();
                    } else {
                        $('.select-shop-options .select-shop .controls.select #delivery-district').hide();
                    }
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                    this.deliveryShop();
                    $.localStorage.set('isloadDeliveryShop', false);
                }
            }
            if ($.localStorage.get('is-initial-loading')) {
                $('.auto-detect-location .controls .radio').prop("checked", true);

                $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').hide();
                $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').show();
                if ($.localStorage.get('is-not-display-address-method-clicked')) {
                    $('#checkout-step-shipping .field.addresses, #checkout-step-shipping .new-address-popup').show();
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').show();
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                    $.localStorage.set('is-not-display-address-method-clicked', false);
                    if (editable) {
                        $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                    }
                }
                if (editable) {
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                }
                if (addressList().length === 0) {
                    $('#checkout-step-shipping #opc-new-shipping-address').show();
                    $('#checkout-step-shipping #shipping-new-address-form').show();
                    $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').hide();
                    $('#checkout-step-shipping .opc-help-cms').show();
                }
                $('.select-shop-options .select-shop .controls.select #delivery-shop, .select-shop-options .new-address-popup, .select-shop-options .new-address-popup button').hide();
                $('.select-shop-options .select-shop .controls.select #delivery-district').hide();
            }
        },
        
        deliveryShop: function () {
            if ($.localStorage.get('isloadDeliveryShop')) {
                $.ajax({
                    url: url.build('deliveryfee/index/deliveryShop'),
                    type: 'GET',
                    showLoader: true,
                    success: function (data) {
                        if (data.success && typeof data.message == 'object') {
                            console.log(data.message);
                            $('.select-shop .delivery-shop').find('option').remove();
                            $.each(data.message, function(index, v) {
                                $('.select-shop .delivery-shop').append('<option value="'+v.shop_id+'">'+v.delivery_shop_name+'</option>');
                            });
                            $.localStorage.set('is-delivery-destrict', true);
                            $.localStorage.set('isloadDeliveryShop', false);
                        } else {
                            console.log(data);
                            $.localStorage.set('isloadDeliveryShop', true);
                        }
                    },
                    error: function (data) {
                        console.log(data);
                        $.localStorage.set('isloadDeliveryShop', true);
                    }
                });
            }
        },

        deliveryDistrict: function () {
            if ($.localStorage.get('is-delivery-destrict')) {
                var shopId = $('select#delivery-shop').val();
                console.log(shopId);
                if (shopId != '') {
                    $('.select-shop-options .select-shop .controls.select #delivery-district').show();
                    $.localStorage.set('selected-delivery-shop-id', true);
                } else {
                    $.localStorage.set('selected-delivery-shop-id', false);
                }
                var postData = [];
                postData.push(
                    { name: 'shopId', value: shopId }
                );
                $.ajax({
                    url: url.build('deliveryfee/index/deliveryDistrict'),
                    type: 'POST',
                    data: postData,
                    dataType: 'json',
                    showLoader: true,
                    success: function (data) {
                        if (data.success && typeof data.message == 'object') {
                            //console.log(data.message);
                            $('.select-shop .delivery-district').find('option').remove();
                            $.each(data.message, function(index, v) {
                                $('.select-shop .delivery-district').append('<option data-latitude="'+v.latitude+'" data-longitude="'+v.longitude+'" value="'+v.district_id+'">'+v.district_name+'</option>');
                            });
                            $.localStorage.set('is-delivery-estimation', true);
                        } else {
                            console.log(data);
                        }
                    },
                    error: function (data) {
                        console.log(data);
                    }
                });
            }
        },

        deliveryFeeEstimation: function () {
            if ($.localStorage.get('is-delivery-estimation')) {
                var latitude = $("select#delivery-district option:selected").attr("data-latitude");
                var longitude = $("select#delivery-district option:selected").attr("data-longitude");
                var postData = [];
                postData.push(
                    { name: 'latitude', value: latitude },
                    { name: 'longitude', value: longitude }
                );
                $.ajax({
                    url: url.build('deliveryfee/index/deliveryFeeEstimation'),
                    type: 'POST',
                    data: postData,
                    dataType: 'json',
                    showLoader: true,
                    success: function (data) {
                        if (data.success && typeof data.message == 'object') {
                            console.log(data.message);
                            var deliveryData = data.message;
                            var deliveryFee = deliveryData.result.delivery_fee;
                            console.log(deliveryFee);
                            var newShippingAddress, addressData;
                            addressData = quote.shippingAddress();
                            newShippingAddress = createShippingAddress(addressData);
                            selectShippingAddress(newShippingAddress);
                            checkoutData.setSelectedShippingAddress(newShippingAddress.getKey());
                            checkoutData.setNewCustomerShippingAddress($.extend(true, {}, addressData));
                            if ($.inArray(0, quote.shippingAddress().street) < 0) {
                                quote.shippingAddress().street = [0];
                                quote.shippingAddress().street = [1];
                                quote.shippingAddress().street[0] = deliveryData.result.shop;
                                quote.shippingAddress().street[1] = "";
                            } else {
                                quote.shippingAddress().street[0] = deliveryData.result.shop;
                                quote.shippingAddress().street[1] = "";
                            }

                            quote.shippingAddress().city = deliveryData.result.city;
                            quote.shippingAddress().region = deliveryData.result.city;
                            quote.shippingAddress().regionCode = "BAG";
                            quote.shippingAddress().regionId = "1108";
                            quote.shippingAddress().countryId = 'IQ';
                            quote.shippingAddress().telephone = customer.customerData.custom_attributes.mobile_number.value;
                            quote.shippingAddress().firstname = customer.customerData.firstname;
                            quote.shippingAddress().lastname = customer.customerData.lastname;
                            quote.shippingAddress().postcode = "123456";

                            $('.select-shop .controls .radio').prop("checked", true);
                            $('.select-shop-options .select-shop .controls.select #delivery-district').show();
                        } else {
                            console.log(data);
                        }
                    },
                    error: function (data) {
                        console.log(data);
                    }
                });
            }
        },

        removeDeliveryParamsFromQuote: function () {
            $.ajax({
                url: url.build('deliveryfee/index/removeDeliveryFields'),
                success: function (data) {
                    if (data.success && typeof data.message == 'object') {
                        console.log(data.message);
                    } else {
                        console.log(data);
                    }
                },
                error: function (data) {
                    console.log(data);
                }
            });
        },

        isOtherVendor: function () {
            //console.log("IS OTHER VENDOR", $.localStorage.get('isOtherVendor'));
            if ($.cookie('vendor_cookie_for_delivery_shop') == 'vendor_cookie_for_delivery_shop') {
                console.log("Cookie is set");
                return $.cookie('is_other_vendor');
            } else {
                console.log("Cookie is not set");
                return $.localStorage.get('isOtherVendor');
            }
        }
    });
});