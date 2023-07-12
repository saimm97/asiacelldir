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

class Days implements OptionSourceInterface
{

    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['label' => __('Monday'), 'value' => 'Monday'],
            ['label' => __('Tuesday'), 'value' => 'Tuesday'],
            ['label' => __('Wednesday'), 'value' => 'Wednesday'],
            ['label' => __('Thursday'), 'value' => 'Thursday'],
            ['label' => __('Friday'), 'value' => 'Friday'],
            ['label' => __('Saturday'), 'value' => 'Saturday'],
            ['label' => __('Sunday'), 'value' => 'Sunday']
        ];
    }
}
