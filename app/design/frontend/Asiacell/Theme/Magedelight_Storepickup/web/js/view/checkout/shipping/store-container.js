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

define(
    [
        'jquery',
        'underscore',
        'uiRegistry',
        'uiComponent',
        'ko',
        'mage/url',
        'Magento_Checkout/js/model/quote',
        'Magento_Checkout/js/model/step-navigator',
        'Magedelight_Storepickup/js/action/set-store-details',
        'Magedelight_Storepickup/js/action/get-store-information'
    ], function (
        $,
        _,
        registry,
        Component,
        ko,
        url,
        quote,
        stepNavigator,
        setStoreAction,
        getStoreAction
    ) {
        'use strict';
        var self;
        var show_hide_store_containerConfig = window.checkoutConfig.show_hide_store_container;
        var shippingMethodBlock = window.checkoutConfig.isMdOscEnabled ?
            "checkout.steps.shippingMethods" :
            "checkout.steps.shipping-step.shippingAddress";
        return Component.extend({
            defaults: {
                template: 'Magedelight_Storepickup/checkout/shipping/store-container',
                storeOptionValue: ''
            },
            storeInformationObj: ko.observableArray(),
            isVisibleStoreContainer: ko.observable(false),
            changeStoreInfoObj: ko.observableArray(),
            isVisibleStoreInformation: ko.observable(false),
            storeAddress: ko.observableArray(),

            initialize: function () {
                self = this;
                this._super();
                getStoreAction().done(
                    function (response) {
                        self.storeInformationObj(response);
                    }
                );
            },

            canVisibleBlock: function () {
                return show_hide_store_containerConfig === true &&
                    registry.get(shippingMethodBlock).isSelected() !== null &&
                    quote.shippingMethod().method_code === 'storepickup';

            },

            getStoreOption: function() {
                return _.map(self.storeInformationObj(), function(value, key) {
                    return {
                        'value': value.storelocator_id,
                        'label': value.storename
                    }
                });
            },

            changeStore: function(value) {
                self = this;
                if(value){
                    $(".storepickup-selector-error").addClass("d-none");
                    setStoreAction(value).done(
                        function (response) {

                            self.changeStoreInfoObj(response);
                            self.isVisibleStoreContainer(value);
                            var streetaddress = response[0].address;
                            var telephoneno = response[0].telephone;
                            if (telephoneno) {
                                telephoneno = telephoneno.replace(":", ",");
                            }
                            var storeImage = '';
                            if(response[0].storeimage) {
                                storeImage = url.build('pub/media/magedelight/storepickup/storeinfo/image'+response[0].storeimage);
                            } else {
                                storeImage = require.toUrl('Magedelight_Storepickup/images/store-placeholder.png');
                            }
                            var storeMapUrl = '';
                            if(response[0].longitude && response[0].latitude) {
                                storeMapUrl = 'http://maps.google.com/?daddr='+response[0].latitude+','+response[0].longitude;
                            }

                            self.storeAddress({ name: response[0].storename,
                                street: streetaddress,
                                city: response[0].city,
                                state: response[0].statename,
                                zipcode: response[0].zipcode,
                                country: response[0].countryname,
                                telephone: telephoneno,
                                description: response[0].description,
                                email: response[0].storeemail,
                                image: storeImage,
                                websiteUrl : response[0].website_url,
                                facebookUrl : response[0].facebook_url,
                                twitterUrl : response[0].twitter_url,
                                storemapurl: storeMapUrl});
                            self.isVisibleStoreInformation(true);
                        }
                    );
                } else {
                    self.isVisibleStoreInformation(false);
                    self.changeStoreInfoObj(null);
                    self.isVisibleStoreContainer('');
                }
            },
        });
    }
);