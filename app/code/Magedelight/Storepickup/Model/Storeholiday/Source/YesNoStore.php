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

namespace Magedelight\Storepickup\Model\Storeholiday\Source;

use Magento\Framework\Data\OptionSourceInterface;

class YesNoStore implements OptionSourceInterface
{
    public const STATUS_YES = 1;
    public const STATUS_NO = 0;

    /**
     * Get options as key value pair
     *
     * @return array
     */
    public function toOptionArray()
    {
        $options[] = ['label' => '-- Please Select --', 'value' => ''];
        $availableOptions = $this->isSelectMultimpleStore();
        foreach ($availableOptions as $key => $value) {
            $options[] = [
                'label' => $value,
                'value' => $key,
            ];
        }
        return $options;
    }

    /**
     * Check stores
     *
     * @return array
     */
    public function isSelectMultimpleStore()
    {
        return [
            self::STATUS_YES => __('Yes'),
            self::STATUS_NO => __('No')
        ];
    }
}
