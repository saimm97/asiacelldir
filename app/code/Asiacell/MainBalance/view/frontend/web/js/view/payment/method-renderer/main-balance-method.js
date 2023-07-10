/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
define(
    [
        'jquery',
        'Magento_Checkout/js/view/payment/default',
        'Asiacell_MainBalance/js/action/set-payment-method',
        'Magento_Checkout/js/model/quote',
        'Magento_Catalog/js/price-utils'
    ],
    function($, Component, setPaymentMethod, quote, priceUtils){
    'use strict';
    return Component.extend({
        defaults: {
            redirectAfterPlaceOrder: false,
            'template':'Asiacell_MainBalance/payment/mainbalance'
        },

        afterPlaceOrder: function () {
            setPaymentMethod();    
        },

        /* getGrandTotal: function() {
            var totals = quote.totals();
            return (totals ? totals : quote)['grand_total'];
        },

        getBalance: function () {
            var availableBalanceClassURL = window.checkoutConfig.payment.main_balance.availableBalanceClassURL;
            $.ajax({
                url: availableBalanceClassURL,
                type: 'post',
                context: this,
                data: {isAjax: 1},
                dataType: 'json',
                success: function (response) {
                        if ($.type(response) === 'object' && !$.isEmptyObject(response)) {
                            if(response.error) {
                                return false;
                            } else {
                                //return response.balance_amount;
                                return 50000000;
                            }
                        } else {
                            return false;
                        }
                },
                error: function (response) {
                    return false;
                }
            });
        },

        isMethodAvailable: function () {
            console.log(this.getBalance());
            var available = false;
            if (this.getBalance() > 0) {
                available = true;
            }
            return available;
        },

        getFormatedBalance: function () {
            var formatedBalance = 0;
            if (this.getBalance() > 0) {
                formatedBalance = this.getBalance();
            }
            return priceUtils.formatPriceLocale(formatedBalance, quote.getBasePriceFormat());
        }, */
    });
});
