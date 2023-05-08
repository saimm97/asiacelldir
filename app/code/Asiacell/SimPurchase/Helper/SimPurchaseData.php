<?php
namespace Asiacell\SimPurchase\Helper;

use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;

class SimPurchaseData extends \Magento\Framework\App\Helper\AbstractHelper
{   
    const SIM_PURCHASE_CATEGORY_ID = 'sim_purchase/general/sim_category_id';
  
    protected $storeManager;

    protected $scopeConfig;
    
    protected $_priceCurrency;

    public function __construct(
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->priceCurrency = $priceCurrency;
    }     
    
    public function getSPCatId()
    {
        return $this->scopeConfig->getValue(
            self::SIM_PURCHASE_CATEGORY_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }
    
    public function getBaseUrl()
    {
        return $this->storeManager->getStore()->getBaseUrl();
    }
    
    public function getCurrentCurrency()
    {
        return $this->priceCurrency->getCurrency()->getCurrencySymbol();
    }
}
