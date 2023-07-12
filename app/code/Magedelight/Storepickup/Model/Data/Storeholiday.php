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

namespace Magedelight\Storepickup\Model\Data;

use Magedelight\Storepickup\Api\Data\StoreholidayInterface;

class Storeholiday extends \Magento\Framework\Api\AbstractExtensibleObject implements StoreholidayInterface
{
    /**
     * Get holiday_id
     *
     * @return string|null
     */
    public function getHolidayId()
    {
        return $this->_get(self::HOLIDAY_ID);
    }

    /**
     * Set holiday_id
     *
     * @param string $holidayId
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayId($holidayId)
    {
        return $this->setData(self::HOLIDAY_ID, $holidayId);
    }

    /**
     * Get holiday_name
     *
     * @return string|null
     */
    public function getHolidayName()
    {
        return $this->_get(self::HOLIDAY_NAME);
    }

    /**
     * Set holiday_name
     *
     * @param string $holidayName
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayName($holidayName)
    {
        return $this->setData(self::HOLIDAY_NAME, $holidayName);
    }

    /**
     * Get is_active
     *
     * @return string|null
     */
    public function getIsActive()
    {
        return $this->_get(self::IS_ACTIVE);
    }

    /**
     * Set is_active
     *
     * @param string $isActive
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setIsActive($isActive)
    {
        return $this->setData(self::IS_ACTIVE, $isActive);
    }

    /**
     * Get all_store
     *
     * @return string|null
     */
    public function getAllStore()
    {
        return $this->_get(self::ALL_STORE);
    }

    /**
     * Set all_store
     *
     * @param string $allStore
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setAllStore($allStore)
    {
        return $this->setData(self::ALL_STORE, $allStore);
    }

    /**
     * Get holiday_applied_stores
     *
     * @return string[]
     */
    public function getHolidayAppliedStores()
    {
        return $this->_get(self::HOLIDAY_APPLIED_STORE);
    }

    /**
     * Set holiday_applied_stores
     *
     * @param string[] $holidayAppliedStores
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayAppliedStores($holidayAppliedStores)
    {
        return $this->setData(self::HOLIDAY_APPLIED_STORE, $holidayAppliedStores);
    }

    /**
     * Get holiday_date_from
     *
     * @return string|null
     */
    public function getHolidayDateFrom()
    {
        return $this->_get(self::HOLIDAY_DATE_FROM);
    }

    /**
     * Set holiday_date_from
     *
     * @param string $holidayDateFrom
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayDateFrom($holidayDateFrom)
    {
        return $this->setData(self::HOLIDAY_DATE_FROM, $holidayDateFrom);
    }

    /**
     * Get holiday_date_to
     *
     * @return string|null
     */
    public function getHolidayDateTo()
    {
        return $this->_get(self::HOLIDAY_DATE_TO);
    }

    /**
     * Set holiday_date_to
     *
     * @param string $holidayDateTo
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayDateTo($holidayDateTo)
    {
        return $this->setData(self::HOLIDAY_DATE_TO, $holidayDateTo);
    }

    /**
     * Get holiday_comment
     *
     * @return string|null
     */
    public function getHolidayComment()
    {
        return $this->_get(self::HOLIDAY_COMMENT);
    }

    /**
     * Set holiday_comment
     *
     * @param string $holidayComment
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setHolidayComment($holidayComment)
    {
        return $this->setData(self::HOLIDAY_COMMENT, $holidayComment);
    }

    /**
     * Get is_repetitive
     *
     * @return string|null
     */
    public function getIsRepetitive()
    {
        return $this->_get(self::IS_REPETITIVE);
    }

    /**
     * Set is_repetitive
     *
     * @param string $isRepetitive
     * @return \Magedelight\Storepickup\Api\Data\StoreholidayInterface
     */
    public function setIsRepetitive($isRepetitive)
    {
        return $this->setData(self::IS_REPETITIVE, $isRepetitive);
    }
}
