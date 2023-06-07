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
    const SIM_PURCHASE_CATEGORY_ID = 'sim_purchase/general/sim_category_id';

    const SIM_PURCHASE_RESERVATION_FEE = 'sim_purchase/general/sim_reservation_fee';
  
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
}
