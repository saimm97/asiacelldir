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

namespace Magedelight\Storepickup\Api;

use Magento\Framework\Api\SearchCriteriaInterface;

interface StoreholidayRepositoryInterface
{

    /**
     * Save Storeholiday
     *
     * @param \Magedelight\Storepickup\Api\Data\StoreholidayInterface $storeholiday
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(
        \Magedelight\Storepickup\Api\Data\StoreholidayInterface $storeholiday
    );

    /**
     * Retrieve Storeholiday
     *
     * @param string $storeholidayId
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getById($storeholidayId);

    /**
     * Retrieve Storeholiday matching the specified criteria.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Magedelight\Storepickup\Api\Data\StoreholidaySearchResultsInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getList(
        \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
    );

    /**
     * Delete Storeholiday
     *
     * @param \Magedelight\Storepickup\Api\Data\StoreholidayInterface $storeholiday
     * @return bool true on success
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function delete(
        \Magedelight\Storepickup\Api\Data\StoreholidayInterface $storeholiday
    );

    /**
     * Delete Storeholiday by ID
     *
     * @param string $storeholidayId
     * @return bool true on success
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function deleteById($storeholidayId);
}
