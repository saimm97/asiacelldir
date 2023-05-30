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
    'Magento_Checkout/js/model/shipping-rate-service',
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

    var popUp = null;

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
        isFormPopUpVisible: formPopUpState.isVisible,
        isFormInline: addressList().length === 0,
        isNewAddressAdded: ko.observable(false),
        saveInAddressBook: 1,
        quoteIsVirtual: quote.isVirtual(),
        CheckVal: ko.observable(false),

        /**
         * @return {exports}
         */
        initialize: function () {
            var self = this,
                hasNewAddress,
                fieldsetName = 'checkout.steps.shipping-step.shippingAddress.shipping-address-fieldset';

            this._super();

            if (!quote.isVirtual()) {
                stepNavigator.registerStep(
                    'shipping',
                    '',
                    $t('Shipping'),
                    this.visible, _.bind(this.navigate, this),
                    this.sortOrder
                );
            }

            if (self.isMigrationOrder()) {
                var dummyAddress = {
                    "firstname": "Migration",
                    "lastname": "Order",
                    "street": {
                        "0": "No delivery",
                        "1": "",
                        "2": ""
                    },
                    "company": "",
                    "city": "Iraq",
                    "country_id": "IQ",
                    "region": "",
                    "telephone": "96512345678",
                    "save_in_address_book": 0
                }
                if (dummyAddress.street && !_.isEmpty(dummyAddress.street[0])) {
                    checkoutData.setShippingAddressFromData(dummyAddress);
                }
            }

            checkoutDataResolver.resolveShippingAddress();

            hasNewAddress = addressList.some(function (address) {
                return address.getType() == 'new-customer-address'; //eslint-disable-line eqeqeq
            });

            this.isNewAddressAdded(hasNewAddress);

            this.isFormPopUpVisible.subscribe(function (value) {
                //var siteurl=window.location.origin+"/customerlogindetails";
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
                            if (mobilenumber.substring(0, 3) == '965' && mobilenumber.length >= 11) {
                                mobilenumber = mobilenumber.substring(3, mobilenumber.length);
                            }
                            mobilenumber = mobilenumber.toString().substring(0, 8);
                            $('#telephone').val(mobilenumber);
                        }
                    }
                });
                if (value) {
                    self.getPopUp().openModal();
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

            this.CheckVal.subscribe(function (newValue) {
                var esim_selection = 0;
                var dummyAddress = {};
                if (newValue) {
                    esim_selection = 1;
                    $('.cc-step .cc-step-2_1').addClass('d-none');
                    $('.radiobutton.add-new-address').addClass('d-none');
                    dummyAddress = {
                        "firstname": $('#firstname1').val(),
                        "lastname": $('#lastname1').val(),
                        "street": {
                            "0": "Instantly delivered via email",
                            "1": "",
                            "2": ""
                        },
                        "company": "",
                        "city": "Iraq",
                        "country_id": "IQ",
                        "region": "",
                        "telephone": $('#telephone1').val(),
                        "save_in_address_book": 0
                    };
                    if (dummyAddress.street && !_.isEmpty(dummyAddress.street[0])) {
                        checkoutData.setShippingAddressFromData(dummyAddress);
                        registry.async('checkoutProvider')(function (checkoutProvider) {
                            var shippingAddressData = checkoutData.getShippingAddressFromData();
                            if (shippingAddressData) {
                                checkoutProvider.set(
                                    'shippingAddress',
                                    $.extend(true, {}, checkoutProvider.get('shippingAddress'), shippingAddressData)
                                );
                            }
                        });
                    }
                } else {
                    $('.cc-step .cc-step-2_1').removeClass('d-none');
                    $('.radiobutton.add-new-address').removeClass('d-none');
                    dummyAddress = {
                        "firstname": $('#firstname1').val(),
                        "lastname": $('#lastname1').val(),
                        "street": {
                            "0": "",
                            "1": "",
                            "2": ""
                        },
                        "company": "",
                        "city": "Iraq",
                        "country_id": "IQ",
                        "region": "",
                        "telephone": $('#telephone1').val(),
                        "save_in_address_book": 0
                    };
                    console.log(checkoutData.getNewCustomerShippingAddress());
                    if (checkoutData.getNewCustomerShippingAddress()
                        && checkoutData.getNewCustomerShippingAddress() !== undefined
                        && checkoutData.getNewCustomerShippingAddress() != null
                    ) {
                        console.log('getNewCustomerShippingAddress');
                        dummyAddress = checkoutData.getNewCustomerShippingAddress();
                    }
                    checkoutData.setShippingAddressFromData(dummyAddress);
                    registry.async('checkoutProvider')(function (checkoutProvider) {
                        var shippingAddressData = checkoutData.getShippingAddressFromData();
                        if (shippingAddressData) {
                            checkoutProvider.set(
                                'shippingAddress',
                                $.extend(true, {}, checkoutProvider.get('shippingAddress'), shippingAddressData)
                            );
                        }
                    });
                }
                var siteurl = url.build('esimselection/index/esimselectionquote');
                $.ajax({
                    type: 'POST',
                    url: siteurl,
                    data: { esim_selection: esim_selection },
                    showLoader: true,
                    cache: false,
                    success: function (data) {
                        if (data.message == 'success') {
                            /*console.log("QuoteId: "+data.current_quote);*/
                        }
                    }
                });
            });

            return this;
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
            this.getPopUp().closeModal();
        },

        /**
         * Show address form popup
         */
        showFormPopUp: function () {
            //this.isFormPopUpVisible(true);
            $("#opc-new-shipping-address").show();
            $("#checkout-step-shipping .addresses").hide();
            $("#checkout-step-shipping .new-address-popup").hide();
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
                this.getPopUp().closeModal();
                this.isNewAddressAdded(true);
                if (typeof clevertap !== 'undefined') {
                    var firstname = addressData.firstname;
                    var lastname = addressData.lastname;
                    var telephone = addressData.telephone;
                    var street = addressData.street[0];
                    var city = addressData.city;
                    var country_id = addressData.country_id;
                    clevertap.event.push("Add address", {
                        "firstname": firstname,
                        "lastname": lastname,
                        "telephone": telephone,
                        "street": street,
                        "city": city,
                        "country_id": country_id,
                    });
                }
            }
        },

        /**
         * Shipping Method View
         */
        rates: shippingService.getShippingRates(),
        isLoading: shippingService.isLoading,
        isSelected: ko.computed(function () {
            return quote.shippingMethod() ?
                quote.shippingMethod()['carrier_code'] + '_' + quote.shippingMethod()['method_code'] :
                null;
        }),

        /**
         * @param {Object} shippingMethod
         * @return {Boolean}
         */
        selectShippingMethod: function (shippingMethod) {
            selectShippingMethodAction(shippingMethod);
            checkoutData.setSelectedShippingRate(shippingMethod['carrier_code'] + '_' + shippingMethod['method_code']);

            return true;
        },

        /**
         * Set shipping information handler
         */
        setShippingInformation: function () {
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
                        if (typeof clevertap !== 'undefined') {
                            clevertap.event.push("Screenview", {
                                "Page title": "Payment selection"
                            });
                        }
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

        isEsimOptAvailable: function () {
            return window.checkoutConfig.display_esimopt;
        },

        isMigrationOrder: function () {
            return window.checkoutConfig.is_migration_order;
        }
    });
});
