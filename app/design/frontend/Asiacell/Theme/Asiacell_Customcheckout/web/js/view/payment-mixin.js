define([
    'jquery',
    'ko',
    'Magento_Checkout/js/model/step-navigator',
    'mage/translate'
], function($, ko, stepNavigator, $t) {
    'use strict';

    var mixin = {
        initialize: function() {
            this._super();
            $.each(stepNavigator.steps(), function(index, step) {
                if (step.code === 'payment') {
                    step.title = $t('Payment');
                }
            });
        }
    };

    return function(target) {
        return target.extend(mixin);
    }
});
