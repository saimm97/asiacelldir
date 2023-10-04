/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'jquery',
    'underscore',
    'ko',
    'uiComponent',
    'Magento_Checkout/js/model/step-navigator',
    'Magento_Checkout/js/view/billing-address',
    'Magento_Checkout/js/model/quote'
], function ($, _, ko, Component, stepNavigator, billingAddress, quote) {
    'use strict';

    var steps = stepNavigator.steps;

    return Component.extend({
        defaults: {
            template: 'Magento_Checkout/progress-bar',
            visible: true
        },
        steps: steps,

        /** @inheritdoc */
        initialize: function () {
            if (window.location.hash === '#payment') {
                $("#shipping-step-title.checkout-shipping-step-title").hide();
            }
            var stepsValue;

            this._super();
            window.addEventListener('hashchange', _.bind(stepNavigator.handleHash, stepNavigator));
            
            if (!window.location.hash) {
                stepsValue = stepNavigator.steps();

                if (stepsValue.length) {
                    stepNavigator.setHash(stepsValue.sort(stepNavigator.sortItems)[0].code);
                }
            }

            stepNavigator.handleHash();
        },

        /**
         * @param {*} itemOne
         * @param {*} itemTwo
         * @return {*|Number}
         */
        sortItems: function (itemOne, itemTwo) {
            return stepNavigator.sortItems(itemOne, itemTwo);
        },

        /**
         * @param {Object} step
         */
        navigateTo: function (step) {
            if (step.code === 'shipping') {
                billingAddress().needCancelBillingAddressChanges();
                if (quote.shippingMethod()) {
                    if (quote.shippingMethod()['method_code'] === 'storepickup') {
                        if (!$('#shipping.checkout-shipping-address').length) {
                            var interval = setInterval(function(){
                                if ($('#shipping.checkout-shipping-address').length) {
                                    clearInterval(interval);
                                    $('#checkout-step-shipping .field.addresses').hide();
                                    $('#checkout-step-shipping #opc-new-shipping-address').hide();
                                    $('#checkout-step-shipping #shipping-new-address-form').hide();
                                    $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
                                    $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
                                }
                            }, 100);
                        } else {
                            $('#checkout-step-shipping .field.addresses').hide();
                            $('#checkout-step-shipping #opc-new-shipping-address').hide();
                            $('#checkout-step-shipping #shipping-new-address-form').hide();
                            $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').hide();
                            $('#checkout-step-shipping_method #onepage-checkout-shipping-method-additional-load').show();
                            $("#checkout-step-shipping .new-address-popup").show();
                        }
                    } else {
                        $('.checkout-shipping-address .home-delivery-location-options, .checkout-shipping-address .select-shop-options').show();
                        var deliveryRadio = $('.select-shop .controls .radio').is(':checked');
                        if (deliveryRadio) {
                            $('.select-shop .controls .radio').prop("checked", true);
                            $('#checkout-step-shipping .field.addresses').hide();
                            $('.select-shop-options .select-shop .controls.select #delivery-shop').show();
                            if ($.localStorage.get('selected-delivery-shop-id')) {
                                $('.select-shop-options .select-shop .controls.select #delivery-district').show();
                            } else {
                                $('.select-shop-options .select-shop .controls.select #delivery-district').hide();
                            }
                        } else {
                            $('.auto-detect-location .controls .radio').prop("checked", true);
                            $('#checkout-step-shipping .field.addresses').show();
                            $("#checkout-step-shipping .new-address-popup").show();
                            $('.select-shop-options .select-shop .controls.select #delivery-shop').hide();
                            $('.select-shop-options .select-shop .controls.select #delivery-district').hide();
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
            stepNavigator.navigateTo(step.code);
        },

        /**
         * @param {Object} item
         * @return {*|Boolean}
         */
        isProcessed: function (item) {
            return stepNavigator.isProcessed(item.code);
        }
    });
});
