/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'jquery',
    'underscore',
    'uiComponent',
    'ko',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/step-navigator',
    'Magento_Checkout/js/model/payment-service',
    'Magento_Checkout/js/model/payment/method-converter',
    'Magento_Checkout/js/action/get-payment-information',
    'Magento_Checkout/js/model/checkout-data-resolver',
    'Magento_Customer/js/model/customer',
    'mage/translate'
], function (
    $,
    _,
    Component,
    ko,
    quote,
    stepNavigator,
    paymentService,
    methodConverter,
    getPaymentInformation,
    checkoutDataResolver,
    customer,
    $t
) {
    'use strict';
    var quoteItemData = window.checkoutConfig.quoteItemData;

    /** Set payment methods to collection */
    paymentService.setPaymentMethods(methodConverter(window.checkoutConfig.paymentMethods));

    return Component.extend({
        defaults: {
            template: 'Magento_Checkout/payment',
            activeMethod: ''
        },
        isVisible: ko.observable(quote.isVirtual()),
        quoteIsVirtual: quote.isVirtual(),
        isPaymentMethodsAvailable: ko.computed(function () {
            if (paymentService.getAvailablePaymentMethods().length > 0){
                paymentService.getAvailablePaymentMethods().forEach(function (paymentMethod) {
                    var isReservation = false, isCash = false;
                    $.each(quoteItemData, function(index, v) {
                        $.each(v.options, function(m, n) {
                            if (m == 'selected_number_reserve') {
                                isReservation = true;
                            }
                            if (m == 'sim_payment_type') {
                                if (n.value == 'Pay From Balance') {
                                    isCash = true;
                                }
                            }
                        });
                    });

                    if (isReservation && isCash) {
                        if (paymentMethod.method === 'cashondelivery') {
                            paymentMethod.title = $.mage.__('Pay From Balance');
                        }
                    }

                    // var shippingMethod = window.checkoutConfig.selectedShippingMethod;
                    // if(shippingMethod != null){
                    //     if (shippingMethod.method_code == 'storepickup'){
                    //         if (paymentMethod.method === 'cashondelivery') {
                    //             paymentMethod.title = $.mage.__('Store Delivery');
                    //         }
                    //     }else{
                    //         if (paymentMethod.method === 'cashondelivery') {
                    //             paymentMethod.title = $.mage.__('Cash On Delivery');
                    //         }
                    //     }
                    // }
                });
            }
            return paymentService.getAvailablePaymentMethods().length > 0;
        }),
        triggerDeliveryMethod: ko.computed(function () {
            $('#cashondelivery').trigger('click');
        }),
        isCustomerLoggedIn: customer.isLoggedIn,

        /** @inheritdoc */
        initialize: function () {
            this._super();
            checkoutDataResolver.resolvePaymentMethod();
            stepNavigator.registerStep(
                'payment',
                null,
                $t('Review & Payments'),
                this.isVisible,
                _.bind(this.navigate, this),
                this.sortOrder
            );

            return this;
        },

        /**
         * Navigate method.
         */
        navigate: function () {
            var self = this;

            if (!self.hasShippingMethod()) {
                this.isVisible(false);
                stepNavigator.setHash('shipping');
            } else {
                if(window.location.search.includes('simswap=true')){
                    let simswapShippingMethod = '';
                    // if (window.location.search.includes('storepickup=true')){
                    //     simswapShippingMethod = 'storepickup_storepickup';
                    // }else{
                        simswapShippingMethod = 'delivery_fee_delivery_fee';
                    // }

                    quote.paymentMethod('cashondelivery');
                    quote.shippingMethod(simswapShippingMethod);
                }

                getPaymentInformation().done(function () {
                    self.isVisible(true);
                });
            }
        },

        /**
         * @return {Boolean}
         */
        hasShippingMethod: function () {
            return window.checkoutConfig.selectedShippingMethod !== null;
        },

        /**
         * @return {*}
         */
        getFormKey: function () {
            return window.checkoutConfig.formKey;
        },


    });
});
