/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

define([
    'jquery',
    'uiComponent',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/step-navigator',
    'Magento_Checkout/js/model/sidebar'
], function ($, Component, quote, stepNavigator, sidebarModel) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Magento_Checkout/shipping-information'
        },

        /**
         * @return {Boolean}
         */
        isVisible: function () {
            return !quote.isVirtual() && stepNavigator.isProcessed('shipping');
        },

        /**
         * @return {String}
         */
        getShippingMethodTitle: function () {
            var shippingMethod = quote.shippingMethod(),
                shippingMethodTitle = '';

            if (!shippingMethod) {
                return '';
            }

            shippingMethodTitle = shippingMethod['carrier_title'];

            if (typeof shippingMethod['method_title'] !== 'undefined') {
                //shippingMethodTitle += ' - ' + shippingMethod['method_title'];
				shippingMethodTitle = shippingMethod['method_title'];
            }

            return shippingMethodTitle;
        },

        /**
         * Back step.
         */
        back: function () {
            sidebarModel.hide();
            stepNavigator.navigateTo('shipping');
        },

        /**
         * Back to shipping method.
         */
        backToShippingMethod: function () {
            sidebarModel.hide();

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

            stepNavigator.navigateTo('shipping', 'opc-shipping_method');
        }
    });
});
