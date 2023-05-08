<?php
namespace Asiacell\Slider\Block\Index;

use Asiacell\Slider\Model\ResourceModel\Slider\CollectionFactory;

class Index extends \Magento\Framework\View\Element\Template {

   protected $sliderCollection;
   protected $storeManager;

   public function __construct(
      \Magento\Catalog\Block\Product\Context $context,
      CollectionFactory $sliderCollectionFactory,
      \Magento\Store\Model\StoreManagerInterface $storeManager,
      array $data = []
   ) {
        $this->sliderCollection = $sliderCollectionFactory->create();
        $this->storeManager = $storeManager;
        parent::__construct($context, $data);

    }    

    public function getSlider()
    {
       $currentStore = $this->storeManager->getStore()->getId();
       $result = $this->sliderCollection
                ->addFieldToFilter('status', array('eq' => 1))
                ->addFieldToFilter('store_id', array(array('finset' => $currentStore),array('finset' => 0)))
                ->setOrder('sort_order', 'ASC');
       return $result; 
    }  
    
    public function getMediaUrl()
    {
        return $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA).'slider/images/';
    }
}