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

namespace Magedelight\Storepickup\Model\Storelocator\Source;

use Magento\Framework\Data\OptionSourceInterface;

class TimeOptions implements OptionSourceInterface
{
    /**
     * To option array
     *
     * @return array
     */
    public function toOptionArray()
    {
        $time = [];
        $hoursArray = range(0, 23);

        foreach ($hoursArray as $hour) {
            $time[] = [
                'value' => $hour,
                'label' => __($hour)
            ];
        }
        return $time;
    }
}
