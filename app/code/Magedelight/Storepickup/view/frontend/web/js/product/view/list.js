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
    'jquery',
    'Magento_Ui/js/modal/modal'
    ],
    function($, modal) {
        var options = {
            type: 'popup',
            title: $.mage.__('Available Pickup Points'),
            responsive: true,
            innerScroll: true,
            buttons: [{
                text: $.mage.__('Close'),
                class: 'store-information-list-modal',
                click: function () {
                    this.closeModal();
                }
            }],
            opened: function(event) {
                $(".modal-footer").hide();
            }
        };
        var popup = modal(options, $('#store-information-list'));
        $("#store-information-button").on('click',function(){
            $("#store-information-list").modal("openModal");
        });
    }
);