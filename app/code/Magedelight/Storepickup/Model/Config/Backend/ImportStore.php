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

namespace Magedelight\Storepickup\Model\Config\Backend;

use Magedelight\Storepickup\Model\Storelocator\ImportStoreHandler;

class ImportStore extends \Magento\Framework\App\Config\Value
{

    /**
     * @var ImportStoreHandler
     */
    protected $importStore;

    /**
     * ImportStore constructor.
     * @param \Magento\Framework\Model\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $config
     * @param \Magento\Framework\App\Cache\TypeListInterface $cacheTypeList
     * @param ImportStoreHandler $importStore
     * @param \Magento\Framework\Model\ResourceModel\AbstractResource|null $resource
     * @param \Magento\Framework\Data\Collection\AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\App\Config\ScopeConfigInterface $config,
        \Magento\Framework\App\Cache\TypeListInterface $cacheTypeList,
        ImportStoreHandler $importStore,
        \Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        \Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->importStore = $importStore;
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * After save
     *
     * @return \Magento\Framework\App\Config\Value
     */
    public function afterSave()
    {
        /** @var $importHandler Magedelight\Storepickup\Model\Storelocator\ImportStoreHandler */
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $importHandler = $objectManager->create(ImportStoreHandler::class);
        $importHandler->uploadAndImport($this);

        return parent::afterSave();
    }
}
