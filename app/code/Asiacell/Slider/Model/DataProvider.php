<?php
namespace Asiacell\Slider\Model;
 
use Asiacell\Slider\Model\ResourceModel\Slider\CollectionFactory;
use Magento\Store\Model\StoreManagerInterface;
 
class DataProvider extends \Magento\Ui\DataProvider\AbstractDataProvider
{
	protected $loadedData;
	protected $collection;
	protected $storeManager;
	
    /**
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $sliderCollectionFactory
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $sliderCollectionFactory,
        StoreManagerInterface $storeManager,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $sliderCollectionFactory->create();
        $this->storeManager = $storeManager;
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }
 
    /**
     * Get data
     *
     * @return array
     */
    public function getData()
    {
    	if (isset($this->loadedData)) {
            return $this->loadedData;
        }
        $items = $this->collection->getItems();
        foreach ($items as $sliderData) {
            $this->loadedData[$sliderData->getId()] = $sliderData->getData();
            
			if($sliderData->getImage() && $sliderData->getMobileImage()) {
                $m['image'][0]['name'] = $sliderData->getImage();
                $m['image'][0]['url'] = $this->getMediaUrl().'slider/images/'.$sliderData->getImage();
                $m['mobile_image'][0]['name'] = $sliderData->getMobileImage();
                $m['mobile_image'][0]['url'] = $this->getMediaUrl().'slider/images/'.$sliderData->getMobileImage();
                $fullData = $this->loadedData;
                $this->loadedData[$sliderData->getId()] = array_merge($fullData[$sliderData->getId()], $m);
            }
            
        }
        return $this->loadedData;
    }
    
    public function getMediaUrl()
    {
        $mediaUrl = $this->storeManager->getStore()
            ->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
        
		return $mediaUrl;
    }
}