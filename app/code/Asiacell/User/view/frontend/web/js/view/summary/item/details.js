define([], function () {
    "use strict";
    var customProductData = window.checkoutConfig.customProductData;

    return function (SummaryItemDetails) {
        return SummaryItemDetails.extend({
            customProductData: customProductData,
            getProductUrl: function(quoteItem) {
                return this.customProductData[quoteItem.item_id]['producturl'];
            },
        });
    }
});