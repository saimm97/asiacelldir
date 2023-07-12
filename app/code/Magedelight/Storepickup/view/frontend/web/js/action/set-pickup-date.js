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

define(
    [
        'jquery',
        'Magento_Checkout/js/model/url-builder',
        'mage/storage',
        'Magento_Checkout/js/model/error-processor',
        'Magento_Checkout/js/model/full-screen-loader'
    ],
    function ($,
              urlBuilder,
              storage,
              errorProcessor,
              fullScreenLoader
    ) {
    'use strict';
        return function (value) {
            var url = '/magedelight_storepickup/guest-carts/:storeloctorId/get-store-holiday-information';
            var urlParams = {
                storeloctorId: value
            };
            var serviceUrl = urlBuilder.createUrl(url, urlParams),
                payload = value;

            if(payload) {
                fullScreenLoader.startLoader();

                return storage.post(
                    serviceUrl,
                    JSON.stringify(payload)
                ).done(
                    function (response) {
                        fullScreenLoader.stopLoader();
                    }
                ).fail(
                    function (response) {
                        errorProcessor.process(response, value);
                        fullScreenLoader.stopLoader();
                    }
                );
            }else{
                //jQuery("#show-address").html('');
            }
        }
    }
);