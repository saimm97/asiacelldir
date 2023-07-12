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
    'uiRegistry',
    'Magento_Ui/js/form/element/select'
], function (
    uiRegistry,
    Select
) {
    'use strict';

    return Select.extend({

        initialize: function() {
            this._super();
            return this.setDependentOptions(this.value());
        },

        /**
         *
         * @param value
         * @returns {*}
         */
        onUpdate: function (value) {
            this.setDependentOptions(value);
            return this._super();
        },

        /**
         * Show hide dependent field
         * @param value
         * @returns {exports}
         */
        setDependentOptions: function (value) {
            setTimeout(function(){
                var field1 = uiRegistry.get('index = holiday_applied_stores');

                if(value){
                    if (field1.visibleValue === value) {
                        field1.show();
                    } else {
                        field1.hide();
                    }
                }
            }, 1);
            return this;
        }
    });
});