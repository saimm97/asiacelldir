/**
 * @category   Asiacell
 * @package    Asiacell_DeliveryFee
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

define([
    'uiComponent',
    'Magento_Checkout/js/model/shipping-rates-validator',
    'Magento_Checkout/js/model/shipping-rates-validation-rules',
    'Asiacell_DeliveryFee/js/model/shipping-rates-validator',
    'Asiacell_DeliveryFee/js/model/shipping-rates-validation-rules'
], function (
    Component,
    defaultShippingRatesValidator,
    defaultShippingRatesValidationRules,
    asiacellShippingRatesValidator,
    asiacellShippingRatesValidationRules
) {
    'use strict';

    defaultShippingRatesValidator.registerValidator('asiacellflatrate', asiacellShippingRatesValidator);
    defaultShippingRatesValidationRules.registerRules('asiacellflatrate', asiacellShippingRatesValidationRules);

    return Component;
});
