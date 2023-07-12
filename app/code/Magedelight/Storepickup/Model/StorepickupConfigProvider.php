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

namespace Magedelight\Storepickup\Model;

use Magedelight\Storepickup\Helper\Storelocator as storeHelper;
use Magedelight\Storepickup\Model\ResourceModel\Storelocator\CollectionFactory;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;

class StorepickupConfigProvider implements ConfigProviderInterface
{
    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfiguration;

    /**
     * @var $collectionFactory
     */
    protected $collectionFactory;

    /**
     * @var storeHelper
     */
    protected $storeHelper;

    /**
     * @var ModuleManager
     */
    protected $moduleManager;

    /**
     * StorepickupConfigProvider constructor.
     * @param ScopeConfigInterface $scopeConfiguration
     * @param CollectionFactory $collectionFactory
     * @param storeHelper $storeHelper
     * @param ModuleManager $moduleManager
     */
    public function __construct(
        ScopeConfigInterface $scopeConfiguration,
        CollectionFactory $collectionFactory,
        storeHelper $storeHelper,
        ModuleManager $moduleManager
    ) {
        $this->scopeConfiguration = $scopeConfiguration;
        $this->collectionFactory = $collectionFactory;
        $this->storeHelper = $storeHelper;
        $this->moduleManager = $moduleManager;
    }

    /**
     * @inheritdoc
     */
    public function getConfig()
    {
        $config = [
            'show_hide_store_container' => $this->storeHelper->isStorePickupMethodActive(),
            'IsPickupDateEnabel' => $this->storeHelper->isStoreDateEnable(),
            'isTimeslotenable' => $this->storeHelper->isStoreTimeEnable(),
            'isMdOscEnabled' => $this->moduleManager->isEnabled('Magedelight_OneStepCheckout')
        ];

        return $config;
    }
}
