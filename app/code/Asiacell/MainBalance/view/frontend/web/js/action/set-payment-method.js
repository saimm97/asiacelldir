/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
define(
    [
        'jquery',
        'Magento_Checkout/js/model/quote',
        'Magento_Customer/js/customer-data',
        'Magento_Customer/js/model/customer',
        'Magento_Checkout/js/model/full-screen-loader',
        'Asiacell_MainBalance/js/form/form-builder',
        'mage/url',
        'Magento_Ui/js/modal/modal'
    ],
    function ($, quote, customerData,customer, fullScreenLoader, formBuilder, urlBuilder, modal) {
        'use strict';
        return function (messageContainer) {
            var serviceUrl, email, form;
            var options = {
                type: 'popup',
                responsive: true,
                innerScroll: true,
                title: 'Error Message',
                modalClass: 'asiacell-checkout-popup',
                buttons: [{
                    text: $.mage.__('Ok'),
                    class: '',
                    click: function () {
                        this.closeModal();
                        var url = urlBuilder.build("checkout/cart/");
                        $.mage.redirect(url);
                    }
                }]
            };
            var popup = modal(options, $('#popup-modal'));

            if (!customer.isLoggedIn()) {
                email = quote.guestEmail;
            } else {
                email = customer.customerData.email;
            }

            serviceUrl = window.checkoutConfig.payment.main_balance.redirectUrl+'?email='+email;
            fullScreenLoader.startLoader();
            
            // Getting the data for main_balance request page via ajax request 
            $.ajax({
                url: serviceUrl,
                type: 'post',
                context: this,
                data: {isAjax: 1},
                dataType: 'json',
                success: function (response) {
                        if ($.type(response) === 'object' && !$.isEmptyObject(response)) {
                            if(response.errormsg) {
                                fullScreenLoader.stopLoader();
                                $('#popup-modal').modal('openModal');
                                $('#popup-modal').append($.mage.__('Sorry, something went wrong. Please try again later. ' + response.errormsg));
                            } else {  
                                $('#main_balance_form').remove();
                                form = formBuilder.build(
                                    {
                                        action: response.fields.return_url,
                                        //fields: response.fields,
                                        fields: {
                                            result: JSON.stringify(response.fields)
                                        }
                                    }
                                );
                                customerData.invalidate(['cart']);
                                form.submit();
                            }
                        } else {
                            fullScreenLoader.stopLoader();                            
                            $('#popup-modal').modal('openModal');
                            $('#popup-modal').append($.mage.__('Sorry, something went wrong. Please try again later.'));
                        }
                },
                error: function () {
                    fullScreenLoader.stopLoader();
                    $('#popup-modal').modal('openModal');
                    $('#popup-modal').append($.mage.__('Sorry, something went wrong. Please try again later.'));
                }
            });
        };
    }
);