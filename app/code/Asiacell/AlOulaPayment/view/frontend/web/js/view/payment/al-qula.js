/**
 * @category   Asiacell
 * @package    Asiacell_AlOulaPayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
define([
    'uiComponent',
    'Magento_Checkout/js/model/payment/renderer-list'
],function(Component,renderList){
    'use strict';
    renderList.push({
        type : 'al_qula',
        component : 'Asiacell_AlOulaPayment/js/view/payment/method-renderer/al-qula-method'
    });
    
    return Component.extend({});
})
