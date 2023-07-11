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

require([
    'Magento_Ui/js/lib/validation/validator',
    'jquery',
    'uiRegistry',
    'mage/translate'
], function(validator, $, uiRegistry){

    validator.addRule(
        'validate-from-to-date',
        function (value) {
            var fromDate = uiRegistry.get('index = holiday_date_from');

            if(fromDate.value() > value){
                return false;
            }
            return true;
        }
        ,$.mage.__('To date should be greater then From date.')
    );
});