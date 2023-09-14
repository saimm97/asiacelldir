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
    'Magento_Checkout/js/model/quote',
    'Magento_Ui/js/modal/alert',
    'mage/translate'
], function ($, quote, alertPopup, $t) {
    'use strict';

    return {

        validate: function() {
            var addressValidationResult = true;
            if(quote.shippingMethod() && !window.location.search.includes('simswap=true')){
                if(quote.shippingMethod().method_code === 'storepickup' && window.checkoutConfig.show_hide_store_container === true){
                    if($('[name="billing-address-same-as-shipping"]').is(":checked") === true){
                        addressValidationResult = false;
                        this.showErrorAlertMessage('Please change your billing address. For store pickup, your billing and shipping address should not be same. So, please unchecked the box first and then either enter new address, edit and update or select from saved addresses to proceed further.');
                    }
                }
            }

            return addressValidationResult;
        },

        showErrorAlertMessage: function(message){
            alertPopup({
                content: $t(message),
                autoOpen: true,
                clickableOverlay: true,
                focus: "",
                actions: {
                    always: function(){

                    }
                }
            });
        },
    }
});
