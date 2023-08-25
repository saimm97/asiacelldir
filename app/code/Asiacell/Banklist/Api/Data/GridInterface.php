<?php

namespace Asiacell\Banklist\Api\Data;

interface GridInterface
{
    const ENTITY_ID = 'entity_id';
    const BANK_NAME = 'Bank_Name';
    const BANK_CODE = 'Bank_Code';
    const CONTACT_PERSON = 'Contact_Person';
    const SORT_ORDER = 'Sort_Order';
    const CREATED_TIME = 'Created_Time';
    const STATUS = 'Status';
    const UPDATE_TIME = 'update_time';
    const CREATED_AT = 'created_at';
    const EMAIL='email';

    public function getEntityId();

    public function setEntityId($entityId);

    public function getBankName();

    public function setBankName($bankName);

    public function getBankCode();

    public function setBankCode($bankCode);

    public function getContactPerson();

    public function setContactPerson($contactPerson);

    public function getSortOrder();

    public function setSortOrder($sortOrder);

    public function getCreatedTime();

    public function setCreatedTime($createdTime);

    public function getStatus();

    public function setStatus($status);

    public function getUpdateTime();

    public function setUpdateTime($updateTime);
    /**
     * Get Email.
     *
     * @return string|null
     */
    public function getEmail();
    public function setEmail($email);

}
