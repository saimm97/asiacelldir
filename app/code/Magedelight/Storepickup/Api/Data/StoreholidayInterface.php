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

interface StoreholidayInterface extends \Magento\Framework\Api\ExtensibleDataInterface
{

    public const HOLIDAY_ID = 'holiday_id';
    public const IS_ACTIVE = 'is_active';
    public const HOLIDAY_NAME = 'holiday_name';
    public const ALL_STORE = 'all_store';
    public const HOLIDAY_APPLIED_STORE = 'holiday_applied_stores';
    public const HOLIDAY_DATE_FROM = 'holiday_date_from';
    public const HOLIDAY_DATE_TO = 'holiday_date_to';
    public const HOLIDAY_COMMENT = 'holiday_comment';
    public const IS_REPETITIVE = 'is_repetitive';

    /**
     * Get holiday_id
     *
     * @return string|null
     */
    public function getHolidayId();

    /**
     * Set holiday_id
     *
     * @param string $holidayId
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayId($holidayId);

    /**
     * Get is_active
     *
     * @return string|null
     */
    public function getIsActive();

    /**
     * Set is_active
     *
     * @param string $isActive
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setIsActive($isActive);

    /**
     * Get holiday_name
     *
     * @return string|null
     */
    public function getHolidayName();

    /**
     * Set holiday_name
     *
     * @param string $holidayname
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayName($holidayname);

    /**
     * Get all_store
     *
     * @return string|null
     */
    public function getAllStore();

    /**
     * Set all_store
     *
     * @param string $allStore
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setAllStore($allStore);

    /**
     * Get holiday_applied_stores
     *
     * @return string[]
     */
    public function getHolidayAppliedStores();

    /**
     * Set holiday_applied_stores
     *
     * @param string[] $holidayAppliedStores
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayAppliedStores($holidayAppliedStores);

    /**
     * Get holiday_date_from
     *
     * @return string|null
     */
    public function getHolidayDateFrom();

    /**
     * Set holiday_date_from
     *
     * @param string $holidayDateFrom
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayDateFrom($holidayDateFrom);

    /**
     * Get holiday_date_to
     *
     * @return string|null
     */
    public function getHolidayDateTo();

    /**
     * Set holiday_date_to
     *
     * @param string $holidayDateTo
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayDateTo($holidayDateTo);

    /**
     * Get holiday_comment
     *
     * @return string|null
     */
    public function getHolidayComment();

    /**
     * Set holiday_comment
     *
     * @param string $holidayComment
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayComment($holidayComment);

    /**
     * Get is_repetitive
     *
     * @return string|null
     */
    public function getIsRepetitive();

    /**
     * Set is_repetitive
     *
     * @param string $isRepetitive
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setIsRepetitive($isRepetitive);
}
