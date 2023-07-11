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

namespace Magedelight\Storepickup\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class DisplayDeliveryPin implements OptionSourceInterface
{

    /**
     * To option array
     *
     * @param bool $isActiveOnlyFlag
     * @return array
     */
    public function toOptionArray($isActiveOnlyFlag = false)
    {
        $methods = [
            ['value' => 'email', 'label' => __('Email')],
            ['value' => 'account', 'label' => __('My Account')],
            ['value' => 'both', 'label' => __('Both')],
        ];
        return $methods;
    }
}
