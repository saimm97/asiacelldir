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

interface StoreInformationManagementInterface
{
    /**
     * Get store information
     *
     * @api
     * @param string[]
     * @return \Magedelight\Storepickup\Api\StorelocatorRepositoryInterface[]
     */
    public function getStoreInformation();

    /**
     * Get store information by id
     *
     * @api
     * @param string $storeloctorId
     * @return \Magedelight\Storepickup\Api\StorelocatorRepositoryInterface
     */
    public function getStoreInformationById($storeloctorId);

    /**
     * Get store holiday information
     *
     * @api
     * @param string $storeloctorId
     * @return \Magedelight\Storepickup\Api\StorelocatorRepositoryInterface
     */
    public function getStoreHolidayInformation($storeloctorId);

    /**
     * Get store holiday information
     *
     * @api
     * @param string $dateVal
     * @param string $storeVal
     * @return \Magedelight\Storepickup\Api\StorelocatorRepositoryInterface
     */
    public function getStoreTimeInformation($dateVal, $storeVal);
}
