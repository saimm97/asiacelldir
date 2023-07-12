<?php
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

namespace Magedelight\Storepickup\Block\Adminhtml\Export;

class ImportStore extends \Magento\Framework\Data\Form\Element\AbstractElement
{

    /**
     * Import Store construct
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setType('file');
    }

    // phpcs:disable
    /**
     * Enter description here...
     *
     * @return string
     */
    public function getElementHtml()
    {
        $html = '';

        $html .= '<input id="time_condition" type="hidden" name="'.$this->getName().'" value="'.time().'" />';
        $html .= '<input id="store_sample_import" name="storeimport" data-ui-id="file-groups-sample-fields-import-value" value="" class="" type="file" />';
        return $html;
    }
}
