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
    'jquery'
], function ($) {
    'use strict';

    return {
        /**
         * Validate store pickup method
         *
         * @returns {boolean}
         */
        validate: function() {
            return $("#co-shipping-method-form").validation() && $("#co-shipping-method-form").validation('isValid');
        }
    }
});
