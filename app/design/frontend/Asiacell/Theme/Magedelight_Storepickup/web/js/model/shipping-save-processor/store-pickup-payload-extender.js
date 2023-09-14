/**
 * Magedelight
 * Copyright (C) 2019 Magedelight <info@magedelight.com>
 *
 * @category Magedelight
 * @package Magedelight_Storepickup
 * @copyright Copyright (c) 2019 Mage Delight (http://www.magedelight.com/)
 * @license http://opensource.org/licenses/gpl-3.0.html GNU General Public License,version 3 (GPL-3.0)
 * @author Magedelight <info@magedelight.com>
 */

define([
    'jquery',
    'mage/utils/wrapper',
    'underscore',
    'ko',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/resource-url-manager',
    'mage/storage',
    'Magento_Checkout/js/model/payment-service',
    'Magento_Checkout/js/model/payment/method-converter',
    'Magento_Checkout/js/model/error-processor',
    'Magento_Checkout/js/model/full-screen-loader',
    'Magento_Checkout/js/action/select-billing-address',
    'Magento_Checkout/js/action/create-shipping-address',
    'Magento_Checkout/js/action/select-shipping-address',
    'Magento_Checkout/js/checkout-data',
    'uiRegistry',
    ], function (
        $,
        wrapper,
        _,
        ko,
        quote,
        resourceUrlManager,
        storage,
        paymentService,
        methodConverter,
        errorProcessor,
        fullScreenLoader,
        selectBillingAddressAction,
        createShippingAddress,
        selectShippingAddress,
        checkoutData,
        registry
    ) {
        'use strict';
        return function (payloadExtender) {
            return wrapper.wrap(payloadExtender, function (originalFunction, payload) {
                payload = originalFunction(payload);
                var IsPickupDateEnabel = window.checkoutConfig.IsPickupDateEnabel;
                var isTimeslotenable = window.checkoutConfig.isTimeslotenable;
                var pickupstore = '';
                var pickupdate = '';
                var pickupstoreemail = '';
                var newShippingAddress,
                    addressData;
                var method = quote.shippingMethod().method_code;
                var addtionalBlock = window.checkoutConfig.isMdOscEnabled ?
                    "checkout.steps.shippingMethods.shippingAdditional.additional_block" :
                    "checkout.steps.shipping-step.shippingAddress.shippingAdditional.additional_block";

                if ((method ==='storepickup' || method ==='storepickup_storepickup') && $('[name="pickup_store"]').val()) {
                    addressData = quote.shippingAddress();
                    newShippingAddress = createShippingAddress(addressData);
                    selectShippingAddress(newShippingAddress);
                    checkoutData.setSelectedShippingAddress(newShippingAddress.getKey());
                    checkoutData.setNewCustomerShippingAddress($.extend(true, {}, addressData));
                    var addobj = registry.get(addtionalBlock).changeStoreInfoObj();
                    quote.shippingAddress().customerAddressId = 0;
                    var storeAddress = addobj[0].address;
                    //console.log(addobj);
                    //console.log(quote.shippingAddress());

                    if ($.inArray(0, quote.shippingAddress().street) < 0) {
                        quote.shippingAddress().street = [0];
                        quote.shippingAddress().street = [1];
                        quote.shippingAddress().street[0] = storeAddress;
                        quote.shippingAddress().street[1] = " ";
                    } else {
                        quote.shippingAddress().street[0] = storeAddress;
                        quote.shippingAddress().street[1] = " ";
                    }
                    
                    quote.shippingAddress().city = addobj[0].city;
                    if (addobj[0].region) {
                        quote.shippingAddress().region = addobj[0].statename;
                        quote.shippingAddress().regionId = addobj[0].region_id;
                    }else{
                        if (addobj[0].region_id) {
                            quote.shippingAddress().regionId = addobj[0].region_id;
                            quote.shippingAddress().regionCode = addobj[0].region_code;
                            quote.shippingAddress().region = addobj[0].statename;
                        }
                    }
                    console.log(addobj[0]);
                    var telephoneno = addobj[0].telephone;
                    if (telephoneno) {
                        telephoneno = telephoneno.replace(":", ",");
                    }
                    quote.shippingAddress().countryId = addobj[0].country_id;
                    quote.shippingAddress().postcode = addobj[0].zipcode;
                    quote.shippingAddress().telephone = telephoneno;
                    quote.shippingAddress().firstname = addobj[0].storename;
                    quote.shippingAddress().lastname = addobj[0].storename;
                    pickupstore = $('[name="pickup_store"]').val();
                    pickupstoreemail = addobj[0].storeemail;

                    if (IsPickupDateEnabel) {
                        pickupdate = $('[name="pickup_date"]').val();
                        if (isTimeslotenable) {
                            pickupdate = $('[name="pickup_date"]').val() + $('[name="store_time"]').val();
                        }
                    }                    
                }
                _.extend(payload.addressInformation.extension_attributes, {
                    pickup_store: pickupstore,
                    pickup_date: pickupdate,
                    pickup_store_email: pickupstoreemail,
                });

                return payload;
            });
        };
    }
);