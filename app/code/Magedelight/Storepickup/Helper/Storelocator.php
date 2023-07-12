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

namespace Magedelight\Storepickup\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
use Magento\Customer\Model\AccountManagement;
use Magento\Store\Model\StoreManagerInterface;

class Storelocator extends AbstractHelper
{
    public const XML_PATH_MODULE_ACTIVE = 'magedelight_storepickup/general/enable';

    public const XML_PATH_SHOW_STORES = 'magedelight_storepickup/general/show_product_availability';

    public const XML_PATH_CARRIERS_STOREPICKUP_OFFDAYS = 'carriers/storepickup/offdays';

    public const XML_PATH_CARRIERS_STOREPICKUP_ACTIVE = 'carriers/storepickup/active';

    public const XML_PATH_STORE_DATE_ENABLE = 'magedelight_storepickup/timesloat/enable_pickup_date';

    public const XML_PATH_STORE_TIME_ENABLE = 'magedelight_storepickup/timesloat/timesloatenable';

    public const XML_PATH_STORE_TIME_INTERVAL = 'magedelight_storepickup/timesloat/timeratio';

    public const XML_PATH_IS_ALLOW_GEST_CUSTOMER = 'magedelight_storepickup/general/allowguestcustomer';

    public const XML_PATH_IS_ALLOW_PRODUCT_ALL_STORE = 'magedelight_storepickup/general/allowproductallstore';

    /**
     * @var \Magento\Framework\App\Config\ScopeConfigInterface
     */
    protected $storeConfig;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * Storelocator public constructor.
     *
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager
    ) {
        $this->storeConfig = $context->getScopeConfig();
        $this->storeManager = $storeManager;
        parent::__construct($context);
    }

    /**
     * Store Pickup Module is Enabled or Not
     *
     * @return boolean
     */
    public function isModuleEnable()
    {
        return (bool)$this->storeConfig->getValue(
            self::XML_PATH_MODULE_ACTIVE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Store Availability Show On Product Page
     *
     * @return boolean
     */
    public function isStoreAvailabilityEnabled()
    {
        return (bool)$this->storeConfig->getValue(
            self::XML_PATH_SHOW_STORES,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Allow gust customer
     *
     * @return boolean
     */
    public function isAllowGustCustomerEnable()
    {
        return (bool)$this->storeConfig->getValue(
            self::XML_PATH_IS_ALLOW_GEST_CUSTOMER,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Check storepickup shipping method enable
     *
     * @return bool
     */
    public function isStorePickupMethodActive()
    {
        return (bool)$this->storeConfig->getValue(
            self::XML_PATH_CARRIERS_STOREPICKUP_ACTIVE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Get pickup shipping method off day
     *
     * @return mixed
     */
    public function getPickupOffDays()
    {
        return $this->storeConfig->getValue(
            self::XML_PATH_CARRIERS_STOREPICKUP_OFFDAYS,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Is pickup date enable
     *
     * @return bool
     */
    public function isStoreDateEnable()
    {
        return (bool)$this->storeConfig->getValue(
            self::XML_PATH_STORE_DATE_ENABLE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Store time enable
     *
     * @return bool
     */
    public function isStoreTimeEnable()
    {
        return (bool)$this->storeConfig->getValue(
            self::XML_PATH_STORE_TIME_ENABLE,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Time Interval
     *
     * @return mixed
     */
    public function isTimeInterval()
    {
        return $this->storeConfig->getValue(
            self::XML_PATH_STORE_TIME_INTERVAL,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * Check product on checkout page
     *
     * @return mixed
     */
    public function isCheckProductOnCheckout()
    {
        return $this->storeConfig->getValue(
            self::XML_PATH_IS_ALLOW_PRODUCT_ALL_STORE,
            ScopeInterface::SCOPE_STORE
        );
    }
}
