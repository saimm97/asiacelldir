<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Customer\Model\Session;

/**
 * SimPurchaseData class
 */
class SimPurchaseData extends \Magento\Framework\App\Helper\AbstractHelper
{
    const SIM_PURCHASE_CATEGORY_ID = 'discovery_api/general/sim_category_id';

    // Serach Available Numbers Configuration
    const SEARCH_AVAILABLE_NUMBER_API_URL = 'discovery_api/search_available_numbers_settings/api_url';
    const SEARCH_AVAILABLE_NUMBER_ACTION = 'discovery_api/search_available_numbers_settings/action';
    const SEARCH_AVAILABLE_NUMBER_PAGE = 'discovery_api/search_available_numbers_settings/page';
    const SEARCH_AVAILABLE_NUMBER_LIMIT = 'discovery_api/search_available_numbers_settings/limit';
    const SEARCH_AVAILABLE_NUMBER_CHANNEL_ID = 'discovery_api/search_available_numbers_settings/channel_id';

    // Lock-UnLock Configuration
    const NUMBER_LOCK_UNLOCK_API_URL = 'discovery_api/lock_unlock_number_settings/api_url';
    const NUMBER_LOCK_ACTION = 'discovery_api/lock_unlock_number_settings/lock_action';
    const NUMBER_UNLOCK_ACTION = 'discovery_api/lock_unlock_number_settings/unlock_action';
    const NUMBER_LOCK_UNLOCK_CHANNEL_ID = 'discovery_api/lock_unlock_number_settings/channel_id';
    const NUMBER_UNLOCK_TIME_ALLOCATION = 'discovery_api/lock_unlock_number_settings/time_allocation';

    // Number Reservation Configuration
    const NUMBER_RESERVATION_API_URL = 'discovery_api/reserve_number_settings/api_url';
    const NUMBER_RESERVATION_OPERATION_NAME = 'discovery_api/reserve_number_settings/operation_name';
    const NUMBER_RESERVATION_PRODUCT_ID = 'discovery_api/reserve_number_settings/product_id';
    const NUMBER_RESERVATION_CHANNEL_ID = 'discovery_api/reserve_number_settings/channel_id';
    const NUMBER_RESERVATION_ORIGIN_NODE_TYPE = 'discovery_api/reserve_number_settings/origin_node_type';
    const SIM_PURCHASE_RESERVATION_FEE = 'discovery_api/reserve_number_settings/sim_reservation_fee';
  
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
    * @var PriceCurrencyInterface
    */
    private $priceCurrency;

    /**
     * @var Session
     */
    protected $_customerSession;

    /**
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param PriceCurrencyInterface $priceCurrency
     * @param Session $customerSession
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        PriceCurrencyInterface $priceCurrency,
        Session $customerSession,
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->priceCurrency = $priceCurrency;
        $this->_customerSession = $customerSession;
        parent::__construct($context);
    }     
    
    /**
     * Return sim purchase category id
     * 
     * @return null|number
     */
    public function getSPCatId()
    {
        return $this->scopeConfig->getValue(
            self::SIM_PURCHASE_CATEGORY_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return action for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberAction()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_ACTION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return page for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberPage()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_PAGE,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return limit for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberLimit()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_LIMIT,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return channel id for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberChannelId()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number lock api url
     * 
     * @return string
     */
    public function getNumberLockUnlockApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_LOCK_UNLOCK_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return lock action
     * 
     * @return string
     */
    public function getNumberLockAction()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_LOCK_ACTION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return unlock action
     * 
     * @return string
     */
    public function getNumberUnLockAction()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_UNLOCK_ACTION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number lock channel id
     * 
     * @return number
     */
    public function getNumberLockUnlockChannelId()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_LOCK_UNLOCK_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return time to unlock number
     * 
     * @return number
     */
    public function getNumberUnlockTimeAllocation()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_UNLOCK_TIME_ALLOCATION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation api url
     * 
     * @return string
     */
    public function getNumberReservationApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation operation name
     * 
     * @return string
     */
    public function getNumberReservationOperationName()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_OPERATION_NAME,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation product id
     * 
     * @return number
     */
    public function getNumberReservationProductId()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_PRODUCT_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation channel id
     * 
     * @return number
     */
    public function getNumberReservationChannelId()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation origin node type
     * 
     * @return null|string
     */
    public function getNumberReservationOriginNodeType()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_ORIGIN_NODE_TYPE,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return sim purchase reservation fee
     * 
     * @return null|number|int|float
     */
    public function getSimPurchaseReservationFee()
    {
        return $this->scopeConfig->getValue(
            self::SIM_PURCHASE_RESERVATION_FEE,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }
    
    /**
     * Return store base url
     * 
     * @return string
     */
    public function getBaseUrl()
    {
        return $this->storeManager->getStore()->getBaseUrl();
    }

    /**
     * Return current currency symbol
     * 
     * @return string
     */
    public function getBaseCurrencyCode()
    {
        return $this->storeManager->getStore()->getBaseCurrencyCode();
    }
    
    public function getCurrentCurrencyCode()
    {
        return $this->storeManager->getStore()->getCurrentCurrencyCode();
    }
    /**
     * Return formated currency
     * 
     * @return string
     */
    public function getFormatedPrice($amount)
    {
        return $this->priceCurrency->format($amount, true, false);
    }

    /**
     * get URL
     *
     * @return URL
     */
    public function getUrl($route, $params = [])
    {
        return $this->_getUrl($route, $params);
    }

    /**
     * Get customer phone number
     * 
     */
    public function getCustomerNumber()
    {
        $msisdn = '';
        if ($this->_customerSession->isLoggedIn()) {
            $customer = $this->_customerSession->getCustomer();
            $msisdn = $customer->getMobileNumber();
        } else {
            $msisdn = '9647702119995';
        }
        return $msisdn;
    }
}
