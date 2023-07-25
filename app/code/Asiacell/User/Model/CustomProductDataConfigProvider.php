<?php
 
namespace Asiacell\User\Model;
use Magento\Checkout\Model\Session; 
use Magento\Checkout\Model\ConfigProviderInterface;
 
class CustomProductDataConfigProvider implements ConfigProviderInterface
{   
    protected $checkoutSession;

    public function __construct(
        Session $checkoutSession
    ) {
        $this->_checkoutSession = $checkoutSession;
    }
    public function getConfig()
    {   
        $om = \Magento\Framework\App\ObjectManager::getInstance();
        $storeManager = $om->get('\Magento\Store\Model\StoreManagerInterface');
        $baseUrl=$storeManager->getStore()->getBaseUrl();
        $configUrl='checkout/cart/configure';
        $customProductData = [];
        $quoteItems=$this->_checkoutSession->getQuote()->getAllVisibleItems();
        foreach ($quoteItems as $quoteItem) {
            $product = $quoteItem->getProduct();
            if ($product->getTypeId() == 'simple' && str_contains($product->getName(), 'sim')) {
                $customProductData[$quoteItem->getItemId()] = [
                'producturl' => $baseUrl
            ];
            } else {
              $customProductData[$quoteItem->getItemId()] = [
                'producturl' => $baseUrl.'checkout/cart/configure/id/'.$quoteItem->getItemId().'/product_id/'.$product->getId()
            ];
            }
            
            
        }
         return ['customProductData' => $customProductData];


    }

}