<?php
 
namespace Asiacell\User\Model;
use Magento\Checkout\Model\Session; 
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;

class CustomProductDataConfigProvider implements ConfigProviderInterface
{   
    protected $checkoutSession;
    /**
     * @var ItemOptionCollectionFactory
    */
    protected $_itemOptionCollectionFactory;
        /**
     * @var Json
     */
    protected $_json;
    public function __construct(
        Session $checkoutSession,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        Json $json

    ) {
        $this->_checkoutSession = $checkoutSession;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_json = $json;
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
            $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
            $options = $optionCollection->getOptionsByItem($quoteItem);
            $additionalOptions = [];
            foreach ($options as $option) {
                if ($option->getCode() == 'additional_options') {
                    $additionalOptions = $this->_json->unserialize($option->getValue());
                }
            }
            if (!empty($additionalOptions) && isset($additionalOptions['selected_number']) && trim($additionalOptions['selected_number']['value']) != '') {                
                    $customProductData[$quoteItem->getItemId()] = [
                    'producturl' => ''
                ];               
            } else {
                  $customProductData[$quoteItem->getItemId()] = [
                    'producturl' => $baseUrl.'checkout/cart/configure/id/'.$quoteItem->getItemId().'/product_id/'.$product->getId()
                ];  
            }
            
            
        }//$this->saveLog($customProductData);
         return ['customProductData' => $customProductData];


    }
    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        //$writer = new \Zend_Log_Writer_Stream(BP . '/pub/checkouturl.txt');
        //$logger = new \Zend_Log();
        //$logger->addWriter($writer);
        //$logger->info('checkouturl=> ' . print_r($data, true));
    }

}