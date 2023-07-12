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

namespace Magedelight\Storepickup\Model\ResourceModel;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Stdlib\DateTime as LibDateTime;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\Store;
use Magedelight\Storepickup\Model\Storelocator as StorelocatorModel;
use Magento\Framework\Event\ManagerInterface;

class Storelocator extends AbstractDb
{

    /**
     * @var \Magento\Store\Model\Store
     */
    protected $store = null;

    /**
     * @var \Magento\Framework\Stdlib\DateTime\DateTime
     */
    protected $date;

    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var \Magento\Framework\Stdlib\DateTime
     */
    protected $dateTime;

    /**
     * @var \Magento\Framework\Event\ManagerInterface
     */
    protected $eventManager;

    /**
     * Storelocator constructor.
     * @param Context $context
     * @param DateTime $date
     * @param StoreManagerInterface $storeManager
     * @param LibDateTime $dateTime
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        Context $context,
        DateTime $date,
        StoreManagerInterface $storeManager,
        LibDateTime $dateTime,
        ManagerInterface $eventManager
    ) {
        $this->date             = $date;
        $this->storeManager     = $storeManager;
        $this->dateTime         = $dateTime;
        $this->eventManager     = $eventManager;
        parent::__construct($context);
    }

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magedelight_storelocator', 'storelocator_id');
    }

    /**
     * Process storelocator data before deleting
     *
     * @param \Magento\Framework\Model\AbstractModel $object
     * @return AbstractDb
     */
    protected function _beforeDelete(AbstractModel $object)
    {
        $condition = ['storelocator_id = ?' => (int)$object->getId()];
        $this->getConnection()->delete($this->getTable('magedelight_storelocator_store'), $condition);
        return parent::_beforeDelete($object);
    }

    /**
     * Before save
     *
     * @param AbstractModel $object
     * @return AbstractDb
     * @throws LocalizedException
     */
    protected function _beforeSave(AbstractModel $object)
    {
        if (!$this->isValidStoreUrl($object)) {
            throw new LocalizedException(
                __(
                    "The store URL key can't use capital letters or disallowed symbols. "
                    . "Remove the letters and symbols and try again."
                )
            );
        }

        if ($this->isNumericStoreUrl($object)) {
            throw new LocalizedException(
                __("The store URL key can't use only numbers. Add letters or words and try again.")
            );
        }

        if (!$this->isStoreUrlExist($object)) {
            throw new LocalizedException(
                __("The provide store URL Key already exist. Add another key and try again.")
            );
        }
        return parent::_beforeSave($object);
    }

    /**
     * Assign storelocator to store views
     *
     * @param AbstractModel|\Magedelight\Storepickup\Model\storelocator $object
     * @return AbstractDb
     */
    protected function _afterSave(AbstractModel $object)
    {
        $this->saveStoreRelation($object);
        return parent::_afterSave($object);
    }

    /**
     * After load
     *
     * @param AbstractModel $object
     * @return AbstractDb
     */
    protected function _afterLoad(AbstractModel $object)
    {
        if ($object->getId()) {
            $stores = $this->lookupStoreIds($object->getId());
            $object->setData('store_ids', $stores);
        }

        return parent::_afterLoad($object);
    }

    /**
     * Retrieve select object for load object data
     *
     * @param string $field
     * @param mixed $value
     * @param \Magedelight\Storepickup\Model\Storelocator $object
     * @return \Zend_Db_Select
     * @throws LocalizedException
     */
    protected function _getLoadSelect($field, $value, $object)
    {
        $select = parent::_getLoadSelect($field, $value, $object);
        if ($object->getStoreIds()) {
            $storeIds = [
                Store::DEFAULT_STORE_ID,
                (int)$object->getStoreIds()
            ];
            $select->join(
                [
                    'magedelight_storelocator_store' => $this->getTable('magedelight_storelocator_store')
                ],
                $this->getMainTable() . '.storelocator_id = magedelight_storelocator_store.storelocator_id',
                []
            )
                ->where(
                    'magedelight_storelocator_store.store_ids IN (?)',
                    $storeIds
                )
                ->order('magedelight_storelocator_store.store_ids DESC')
                ->limit(1);
        }
        return $select;
    }

    /**
     * Get store ids to which specified item is assigned
     *
     * @param int $storelocatorId
     * @return array
     */
    public function lookupStoreIds($storelocatorId)
    {
        $adapter = $this->getConnection();
        $select = $adapter->select()->from(
            $this->getTable('magedelight_storelocator_store'),
            'store_ids'
        )->where(
            'storelocator_id = ?',
            (int)$storelocatorId
        );
        return $adapter->fetchCol($select);
    }

    /**
     * Set store model
     *
     * @param Store $store
     * @return $this
     */
    public function setStore(Store $store)
    {
        $this->store = $store;
        return $this;
    }

    /**
     * Get store
     *
     * @return \Magento\Store\Api\Data\StoreInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getStore()
    {
        return $this->storeManager->getStore($this->store);
    }

    /**
     * Save store relation
     *
     * @param StorelocatorModel $storelocator
     * @return $this
     */
    protected function saveStoreRelation(StorelocatorModel $storelocator)
    {
        $oldStores = $this->lookupStoreIds($storelocator->getStorelocatorId());
        $newStores = (array)$storelocator->getStoreIds();

        if (empty($newStores)) {
            $newStores = (array)$storelocator->getStoreIds();
        }
        $table = $this->getTable('magedelight_storelocator_store');
        $insert = array_diff($newStores, $oldStores);
        $delete = array_diff($oldStores, $newStores);
        if ($delete) {
            $where = [
                'storelocator_id = ?' => (int)$storelocator->getId(),
                'store_ids IN (?)' => $delete
            ];
            $this->getConnection()->delete($table, $where);
        }
        if ($insert) {
            $data = [];
            foreach ($insert as $storeId) {
                $data[] = [
                    'storelocator_id' => (int)$storelocator->getId(),
                    'store_ids' => (int)$storeId
                ];
            }
            $this->getConnection()->insertMultiple($table, $data);
        }
        return $this;
    }

    /**
     *  Check whether URL_KEY is numeric
     *
     * @param AbstractModel $object
     * @return bool
     */
    protected function isNumericStoreUrl(AbstractModel $object)
    {
        return preg_match('/^[0-9]+$/', $object->getData('url_key'));
    }

    /**
     *  Check whether URL_KEY is valid
     *
     * @param AbstractModel $object
     * @return bool
     */
    protected function isValidStoreUrl(AbstractModel $object)
    {
        return preg_match('/^[a-z0-9][a-z0-9_\/-]+(\.[a-z0-9_-]+)?$/', $object->getData('url_key'));
    }

    /**
     * Check store url exits
     *
     * @param AbstractModel $object
     * @return bool
     */
    protected function isStoreUrlExist(AbstractModel $object)
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from(
            $this->getTable('magedelight_storelocator'),
            'url_key'
        )->where(
            'url_key = ?',
            $object->getData('url_key')
        );

        if ($object->getData('storelocator_id')) {
            $select->where(
                'storelocator_id != ?',
                $object->getData('storelocator_id')
            );
        }

        if (count($connection->fetchCol($select))) {
            return false;
        }
        return true;
    }
}
