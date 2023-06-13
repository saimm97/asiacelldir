<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Helper;

use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;

/**
 * SimPurchaseData class
 */
class SimPurchaseData extends \Magento\Framework\App\Helper\AbstractHelper
{
    const SIM_PURCHASE_CATEGORY_ID = 'discovery_api/general/sim_category_id';

    const NUMBER_RESERVATION_API_URL = 'discovery_api/reservenumber_settings/api_url';

    const NUMBER_RESERVATION_OPERATION_NAME = 'discovery_api/reservenumber_settings/operation_name';

    const NUMBER_RESERVATION_PRODUCT_ID = 'discovery_api/reservenumber_settings/product_id';

    const NUMBER_RESERVATION_CHANNEL_ID = 'discovery_api/reservenumber_settings/channel_id';

    const NUMBER_RESERVATION_ORIGIN_NODE_TYPE = 'discovery_api/reservenumber_settings/origin_node_type';

    const SIM_PURCHASE_RESERVATION_FEE = 'discovery_api/reservenumber_settings/sim_reservation_fee';
  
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
     * @param StoreManagerInterface
     * @param ScopeConfigInterface
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->priceCurrency = $priceCurrency;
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
     * Return number reservation api url
     * 
     * @return null|string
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
     * @return null|string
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
     * @return null|number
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
     * @return null|number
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
     * get URL
     *
     * @return URL
     */
    public function getUrl($route, $params = [])
    {
        return $this->_getUrl($route, $params);
    }
}
