<?php
namespace Asiacell\SimPurchase\Helper;

use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

class SimPurchaseData extends \Magento\Framework\App\Helper\AbstractHelper
{   
    const SIM_PURCHASE_CATEGORY_ID = 'sim_purchase/general/sim_category_id';
  
    protected $storeManager;

    protected $scopeConfig;

    public function __construct(
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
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
}
