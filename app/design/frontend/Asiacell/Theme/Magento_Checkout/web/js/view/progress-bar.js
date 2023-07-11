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
                                }
                            }, 100);
                        } else {
                            $('#checkout-step-shipping .field.addresses').hide();
                            $('#checkout-step-shipping #opc-new-shipping-address').hide();
                            $('#checkout-step-shipping #shipping-new-address-form').hide();
                        }
                    } else {
                        $('#checkout-step-shipping .field.addresses').show();
                    }
                }
                $("#callbackdetail").addClass('d-none');
                $("#shipping .step-title").show();
                //$("#checkout-step-shipping .addresses").show();
                $("#checkout-step-shipping .new-address-popup").show();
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
