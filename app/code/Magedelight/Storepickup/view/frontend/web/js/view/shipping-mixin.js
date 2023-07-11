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
    'Magedelight_Storepickup/js/model/validate-store-pickup',
    'uiRegistry',
], function ($,
             validateStorePickup,
             registry
) {
    'use strict';

    var mixin = {

        initialize: function () {
            this._super();
        },

        selectShippingMethod: function (shippingMethod) {
            var result = this._super();

            var dateBlock = registry.get('checkout.steps.shipping-step.shippingAddress.shippingAdditional.additional_block_date');
            var storeBlock = registry.get('checkout.steps.shipping-step.shippingAddress.shippingAdditional.additional_block');
            var timeBlock = registry.get('checkout.steps.shipping-step.shippingAddress.shippingAdditional.additional_block_date');

            if(shippingMethod.method_code === "storepickup" && storeBlock.isVisibleStoreContainer() !== '' && window.checkoutConfig.IsPickupDateEnabel === true){
                dateBlock.canVisibleDateBlock(true);
                timeBlock.canVisibleTimeBlock(true);

            } else {
                dateBlock.canVisibleDateBlock(false);
                timeBlock.canVisibleTimeBlock(false);
            }
            return result;
        },

        validateShippingInformation: function () {
            var result = this._super();

            if (!validateStorePickup.validate()) {
                return false;
            }
            return result;
        }
    };

    return function (target) {
        return target.extend(mixin);
    };
});