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
                'producturl' => ''
            ];
            } else {
              $customProductData[$quoteItem->getItemId()] = [
                'producturl' => $baseUrl.'checkout/cart/configure/id/'.$quoteItem->getItemId().'/product_id/'.$product->getId()
            ];
            }
            
            
        }$this->saveLog($customProductData);
         return ['customProductData' => $customProductData];


    }
    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/checkouturl.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('checkouturl=> ' . print_r($data, true));
    }

}