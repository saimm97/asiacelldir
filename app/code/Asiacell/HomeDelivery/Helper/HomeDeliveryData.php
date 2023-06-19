<?php
/**
 * @category   Asiacell
 * @package    Asiacell_HomeDelivery
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\HomeDelivery\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Locale\Resolver;

/**
 * HomeDeliveryData class
 */
class HomeDeliveryData extends \Magento\Framework\App\Helper\AbstractHelper
{
    // Home Develivery Configuration
    const HOME_DELIVERY_API_URL = 'carriers/home_delivery/api_url';
    const HOME_DELIVERY_CHANNEL_ID = 'carriers/home_delivery/channel_id';
  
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
    protected $priceCurrency;

    /**
     * @var Session
     */
    protected $_customerSession;

    /**
     * @var Resolver
     */
    protected $_localeResolver;

    /**
     * @param StoreManagerInterface
     * @param ScopeConfigInterface
     * @param PriceCurrencyInterface
     * @param Session
     * @param Resolver
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        PriceCurrencyInterface $priceCurrency,
        Session $customerSession,
        Resolver $localeResolver
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->priceCurrency = $priceCurrency;
        $this->_customerSession = $customerSession;
        $this->_localeResolver = $localeResolver;
        parent::__construct($context);
    }

    /**
     * Return home delivery api url
     * 
     * @return string
     */
    public function getHomeDeliveryApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::HOME_DELIVERY_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return channel id for home delivery api url
     * 
     * @return string
     */
    public function getHomeDeliveryChannelId()
    {
        return $this->scopeConfig->getValue(
            self::HOME_DELIVERY_CHANNEL_ID,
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
     * Get URL
     *
     * @return URL
     */
    public function getUrl($route, $params = [])
    {
        return $this->_getUrl($route, $params);
    }

    /**
     * Get current store language
     *
     * @return string
     */
    public function getCurrentStoreLanguage()
    {
        $currentLocaleCode = $this->_localeResolver->getLocale(); // en_US, fr_CA
        $languageCode = strstr($currentLocaleCode, '_', true);
        return $languageCode;
    }
}
