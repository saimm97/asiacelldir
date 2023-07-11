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

namespace Magedelight\Storepickup\Api\Data;

interface StorelocatorSearchResultsInterface extends \Magento\Framework\Api\SearchResultsInterface
{

    /**
     * Get Storelocator list.
     *
     * @return \Magedelight\Storepickup\Api\Data\StorelocatorInterface[]
     */
    public function getItems();

    /**
     * Set storename list.
     *
     * @param \Magedelight\Storepickup\Api\Data\StorelocatorInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
