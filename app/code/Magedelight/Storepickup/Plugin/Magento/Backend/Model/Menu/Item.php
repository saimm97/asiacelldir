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

namespace Magedelight\Storepickup\Plugin\Magento\Backend\Model\Menu;

class Item
{
    /**
     * After get url
     *
     * @param mixed $subject
     * @param mixed $result
     * @return string
     */
    public function afterGetUrl($subject, $result)
    {
        $menuId = $subject->getId();

        if ($menuId == 'Magedelight_Storepickup::documentation') {
            $result = 'http://docs.magedelight.com/display/MAG/Store+Pickup+-+Magento+2';
        }

        return $result;
    }
}
