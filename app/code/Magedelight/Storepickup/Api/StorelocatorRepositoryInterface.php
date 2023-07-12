<?php
/**
 * Magedelight
 * Copyright (C) 2023 Magedelight <info@magedelight.com>
 *
 * @category Magedelight
 * @package Magedelight_Storepickup
 * @copyright Copyright (c) 2023 Mage Delight (http://www.magedelight.com/)
 * @license http://opensource.org/licenses/gpl-3.0.html GNU General Public License,version 3 (GPL-3.0)
 * @author Magedelight <info@magedelight.com>
 */

namespace Magedelight\Storepickup\Api;

use Magento\Framework\Api\SearchCriteriaInterface;

interface StorelocatorRepositoryInterface
{

    /**
     * Save Storelocator
     *
     * @param \Magedelight\Storepickup\Api\Data\StorelocatorInterface $storelocator
     * @return \Magedelight\Storepickup\Api\Data\StorelocatorInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(
        \Magedelight\Storepickup\Api\Data\StorelocatorInterface $storelocator
    );

    /**
     * Retrieve Storelocator
     *
     * @param string $storelocatorId
     * @return \Magedelight\Storepickup\Api\Data\StorelocatorInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getById($storelocatorId);

    /**
     * Retrieve Storelocator matching the specified criteria.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Magedelight\Storepickup\Api\Data\StorelocatorSearchResultsInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getList(
        \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
    );

    /**
     * Delete Storelocator
     *
     * @param mixed $storelocator
     * @return bool true on success
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function delete(
        $storelocator
    );

    /**
     * Delete Storelocator by ID
     *
     * @param string $storelocatorId
     * @return bool true on success
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function deleteById($storelocatorId);
}
