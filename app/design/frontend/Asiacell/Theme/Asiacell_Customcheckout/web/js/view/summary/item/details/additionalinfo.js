define([
    'jquery',
    'uiComponent',
    'escaper',
    'Magento_Checkout/js/model/quote',
    'Magento_Catalog/js/price-utils',
    'mage/translate'
], function ($, Component, escaper, quote, priceUtils) {
    'use strict';

    window.checkoutConfig.priceFormat.precision=0;
    window.checkoutConfig.priceFormat.requiredPrecision=0;
    window.LOCALE='en-US'


    quote.getPriceFormat();



    var cartItems = window.checkoutConfig.totalsData.items,
        quoteItemData = window.checkoutConfig.quoteItemData;

    return Component.extend({
        defaults: {
            displayArea: 'after_details',
            template: 'Asiacell_Customcheckout/summary/item/details/additionalinfo',
            allowedTags: ['b', 'strong', 'i', 'em', 'u']
        },

        calculateReservationFee: function () {
            var deliveryFee = quote.totals()['shipping_amount'];
            return priceUtils.formatPrice(parseFloat(deliveryFee), quote.getPriceFormat());
        },

        checkIfVisible: function (quoteItem) {
            var result = false;
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    var itemOptions = JSON.parse(v.options);
                    $.each(itemOptions, function(m, n) {
                        if (n.label == 'Onboarding' || n.label == 'Number') {
                            result = true;
                        }
                    });
                }
            });

            return result;
        },

        getVisibleAttributes: function (quoteItem) {
            var allVisibleAttributes = [];
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    allVisibleAttributes = v.visible_attributes;
                }
            });

            return allVisibleAttributes;
        },
        /*10 jan. 2023 code added*/
        getItemData: function (quoteItem) {
            var itemOptions = JSON.parse(quoteItem.options);
            var data = [];
            $.each(itemOptions, function (index, v) {
                if(v.label == 'Choose Color' || v.label == 'Choose Storage' || v.label == 'Payment Option' || v.label == 'Choose Option' || v.label == 'Plan' || v.label == 'Description'){
                    data.push({
                        label: v.label,
                        value:  v.value,
                        full_view:v.full_view
                    });
                }
                });
            return data;
        },
        /*clease code*/

        getConfirmedNumberText: function (quoteItem) {
            var itemOptions = JSON.parse(quoteItem.options);
            var simType = '';
            var onboardingType = '';
            var messageTxt = $.mage.__('Mobile Number');
            $.each(itemOptions, function(index, v) {
                if (v.label == 'Sim Type') {
                    simType = v.value;
                }
                if (v.label == 'Onboarding') {
                    if (v.value == 'pre2post-migration' || v.value == 'post2pre-migration' || v.value == 'post2post-migration') {
                        onboardingType = 'migration';
                    }
                    if (v.value == 'postpaid-simonly-portin' || v.value == 'prepaid-simonly-portin') {
                        onboardingType = 'portin';
                    }
                }
                if (v.label == 'Number') {
                    messageTxt = $.mage.__('Phone Number');
                }
            });
            /* if (simType == 'esim') {
                messageTxt = $.mage.__('Selected eSIM Number');
            }
            if (onboardingType == 'migration') {
                messageTxt = $.mage.__('Selected Number for Migration');
            } */
            if (onboardingType == 'portin') {
                messageTxt = window.checkoutConfig.portin_text;
            }
            var ntxt = document.createElement('textarea');
            ntxt.innerHTML = messageTxt;

            return escaper.escapeHtml(ntxt.value, this.allowedTags);
        },

        checkIfEditable: function (quoteItem) {
            var result = false;
            var allowNumberSelection = '';
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    allowNumberSelection = v.allow_number_selection;
                }
            });
            if (allowNumberSelection == "1") {
                var itemOptions = JSON.parse(quoteItem.options);
                $.each(itemOptions, function(index, v) {
                    if (v.label == 'Onboarding') {
                        if (v.value == 'postpaid-simonly' || v.value == 'prepaid-simonly') {
                            result = true;
                        }
                    }
                });
            }

            return result;
        },

        openSelectNumberPopup: function () {
            var configProductId = '';
            $.each(quoteItemData, function(index, v) {
                $.each(v.options, function(m, n) {
                    if (n.label == 'Config Product Id') {
                        configProductId = n.value;
                    }
                });
            });
            if (configProductId > 0) {
                window.location.href = window.checkout.baseUrl+'sim-onboarding?id='+configProductId;
            }
        },

        checkIfPortIn: function (quoteItem) {
            var result = false;
            var itemOptions = JSON.parse(quoteItem.options);
            $.each(itemOptions, function(index, v) {
                if (v.label == 'Onboarding') {
                    if (v.value == 'postpaid-simonly-portin' || v.value == 'prepaid-simonly-portin') {
                        result = true;
                    }
                }
            });

            return result;
        },

        getPortInNotes: function () {
            var txt = document.createElement('textarea');
            txt.innerHTML = window.checkoutConfig.portin_notes;

            return escaper.escapeHtml(txt.value, this.allowedTags);
        },

        getConfirmedNumber: function (quoteItem) {
            var itemOptions = JSON.parse(quoteItem.options);
            var confirmedNumber = '';
            $.each(itemOptions, function(index, v) {
                if (v.label == 'Number') {
                    confirmedNumber = v.value;
                }
            });
            var ntxt = document.createElement('textarea');
            ntxt.innerHTML = confirmedNumber;

            return escaper.escapeHtml(ntxt.value, this.allowedTags);
        },

        getProductPrice: function (quoteItem) {
            var price = 0;
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    price = v.product_price;
                }
            });

            return priceUtils.formatPrice(price, quote.getPriceFormat());
        },

        checkIfPostpaidPlan: function(quoteItem) {
            var result = false;
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    if (v.product_line_type == 'Postpaid') {
                        result = true;
                    }
                }
            });

            return result;
        },

        getItemTotalPrice: function (quoteItem) {
            return priceUtils.formatPrice(quoteItem['row_total'], quote.getPriceFormat());
        },

        getItemName: function (quoteItem) {
            var txt = document.createElement('textarea');

            txt.innerHTML = quoteItem.name;

            return escaper.escapeHtml(txt.value, this.allowedTags);
        },

        checkIfPrepaidPlan: function(quoteItem) {
            var result = false;
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    if (v.product_line_type == 'Prepaid') {
                        result = true;
                    }
                }
            });

            return result;
        },

        getSelectedNumberPrice: function (quoteItem) {
            var price = 0;
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    var itemOptions = JSON.parse(v.options);
                    $.each(itemOptions, function(m, n) {
                        if (n.label == 'Number Price' || n.label == 'Reservation Fee') {
                            price = n.value;
                        }
                    });
                }
            });

            return priceUtils.formatPrice(price, quote.getPriceFormat());
        },

        getSelectedNumberPriceTypeLabel: function (quoteItem) {
            var itemOptions = JSON.parse(quoteItem.options);
            var confirmedNumberPriceLabel = '';
            $.each(itemOptions, function(index, v) {
                if (v.label == 'Number Price' || v.label == 'Reservation Fee') {
                    confirmedNumberPriceLabel = $.mage.__(v.label);
                }
            });
            var ntxt = document.createElement('textarea');
            ntxt.innerHTML = confirmedNumberPriceLabel;
            return escaper.escapeHtml(ntxt.value, this.allowedTags);
        },

        checkIfReservationSim: function(quoteItem) {
            var result = false;
            var itemOptions = JSON.parse(quoteItem.options);
            $.each(itemOptions, function(index, v) {
                if (index == 'selected_number_reserve') {
                    result = true;
                }
            });

            return result;
        },

        getSelectedNumberFullPrice: function (quoteItem) {
            var price = 0;
            $.each(cartItems, function(index, v) {
                if (v.item_id == quoteItem.item_id) {
                    var itemOptions = JSON.parse(v.options);
                    $.each(itemOptions, function(m, n) {
                        if (m == 'selected_number_full_price') {
                            price = n.value;
                        }
                    });
                }
            });

            return priceUtils.formatPrice(price, quote.getPriceFormat());
        }
    });
});
