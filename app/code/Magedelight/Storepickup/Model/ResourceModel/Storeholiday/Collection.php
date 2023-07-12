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

namespace Magedelight\Storepickup\Model\ResourceModel\Storeholiday;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'holiday_id';

    /**
     * @var string
     */
    protected $_eventPrefix = 'magedelight_store_holiday_collection';

    /**
     * @var string
     */
    protected $_eventObject = 'store_holiday_collection';

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(
            \Magedelight\Storepickup\Model\Storeholiday::class,
            \Magedelight\Storepickup\Model\ResourceModel\Storeholiday::class
        );
    }
}
