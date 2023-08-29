<?php


namespace Asiacell\Banklist\Model;

use Asiacell\Banklist\Api\Data\GridInterface;

class Grid extends \Magento\Framework\Model\AbstractModel implements GridInterface
{
    /**
     * Grid cache tag.
     */
    const CACHE_TAG = 'bank_records';

    /**
     * @var string
     */
    protected $_cacheTag = 'bank_records';

    /**
     * Prefix of model events names.
     *
     * @var string
     */
    protected $_eventPrefix = 'bank_records';

    /**
     * Initialize resource model.
     */
    protected function _construct()
    {
        $this->_init('Asiacell\Banklist\Model\ResourceModel\Grid');

    }

    /**
     * Get EntityId.
     *
     * @return int|null
     */
    public function getEntityId()
    {
        return $this->_getData(self::ENTITY_ID);
    }

    /**
     * Set EntityId.
     */
    public function setEntityId($entityId)
    {
        return $this->setData(self::ENTITY_ID, $entityId);
    }

    /**
     * Get Bank Name.
     *
     * @return string|null
     */
    public function getBankName()
    {
        return $this->_getData(self::BANK_NAME);
    }

    /**
     * Set Bank Name.
     */
    public function setBankName($bankName)
    {
        return $this->setData(self::BANK_NAME, $bankName);
    }

    /**
     * Get Bank Code.
     *
     * @return string|null
     */
    public function getBankCode()
    {
        return $this->_getData(self::BANK_CODE);
    }

    /**
     * Set Bank Code.
     */
    public function setBankCode($bankCode)
    {
        return $this->setData(self::BANK_CODE, $bankCode);
    }

    /**
     * Get Contact Person.
     *
     * @return string|null
     */
    public function getContactPerson()
    {
        return $this->_getData(self::CONTACT_PERSON);
    }

    /**
     * Set Contact Person.
     */
    public function setContactPerson($contactPerson)
    {
        return $this->setData(self::CONTACT_PERSON, $contactPerson);
    }

    /**
     * Get Sort Order.
     *
     * @return int|null
     */
    public function getSortOrder()
    {
        return $this->_getData(self::SORT_ORDER);
    }

    /**
     * Set Sort Order.
     */
    public function setSortOrder($sortOrder)
    {
        return $this->setData(self::SORT_ORDER, $sortOrder);
    }

    /**
     * Get Created Time.
     *
     * @return string|null
     */
    public function getCreatedTime()
    {
        return $this->_getData(self::CREATED_TIME);
    }

    /**
     * Set Created Time.
     */
    public function setCreatedTime($createdTime)
    {
        return $this->setData(self::CREATED_TIME, $createdTime);
    }

    /**
     * Get Status.
     *
     * @return int|null
     */
    public function getStatus()
    {
        return $this->_getData(self::STATUS);
    }

    /**
     * Set Status.
     */
    public function setStatus($status)
    {
        return $this->setData(self::STATUS, $status);
    }

    /**
     * Get Update Time.
     *
     * @return string|null
     */
    public function getUpdateTime()
    {
        return $this->_getData(self::UPDATE_TIME);
    }

    /**
     * Set Update Time.
     */
    public function setUpdateTime($updateTime)
    {
        return $this->setData(self::UPDATE_TIME, $updateTime);
    }

    public function getEmail()
    {
        return $this->getData(self::EMAIL);
    }

    /**
     * Set Email.
     *
     * @param string $email
     * @return $this
     */
    public function setEmail($email)
    {
        return $this->setData(self::EMAIL, $email);
    }
}
