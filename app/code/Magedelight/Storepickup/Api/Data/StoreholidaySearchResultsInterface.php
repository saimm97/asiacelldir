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

interface StoreholidaySearchResultsInterface extends \Magento\Framework\Api\SearchResultsInterface
{

    /**
     * Get Storeholiday list.
     *
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface[]
     */
    public function getItems();

    /**
     * Set holiday_id list.
     *
     * @param \Magedelight\Storepickup\Api\Data\StoreholidayInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
