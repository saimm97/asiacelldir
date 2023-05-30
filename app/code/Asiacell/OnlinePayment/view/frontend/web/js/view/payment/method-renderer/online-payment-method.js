/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
 define(
    [
        'Magento_Checkout/js/view/payment/default',
        'Asiacell_OnlinePayment/js/action/set-payment-method',
    ],
    function(Component,setPaymentMethod){
    'use strict';
    return Component.extend({
        defaults: {
            redirectAfterPlaceOrder: false,
            'template':'Asiacell_OnlinePayment/payment/onlinepayment'
        },
        afterPlaceOrder: function () {
            setPaymentMethod();    
        }
    });
});
