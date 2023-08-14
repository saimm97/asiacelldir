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
        cartItems = window.checkoutConfig.quoteItemData;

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
            $.localStorage.set('is-initial-loading', true);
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
                                    $('#checkout-step-shipping .field.addresses').hide();
                                    $('#checkout-step-shipping #opc-new-shipping-address').hide();
                                    $('#checkout-step-shipping #shipping-new-address-form').hide();
                                    $('#checkout-step-shipping .new-address-popup .action-show-popup.new-address').hide();
                                    $('#checkout-step-shipping .new-address-popup .action-show-popup.continue-button').show();
                                    $('#checkout-step-shipping .opc-help-cms').hide();
                                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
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
                    }
                } else {
                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').hide();
                    if ($.localStorage.get('is-not-display-address-method-clicked')) {
                        $('#checkout-step-shipping .field.addresses').show();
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

            if (quote.shippingMethod()['method_code'] !== 'storepickup') {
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
                    if (m === 'sim_purchase_cat_id') {
                        if (n.label === 'Sim Cat Id' && n.value != '') {
                            result = true;  
                        }
                    }
                });
            });
            return result;
        },

        triggerFormSubmit: function () {
            $('#shipping-step-title').hide();
            $('#co-shipping-method-form').trigger('submit');
        }
    });
});
