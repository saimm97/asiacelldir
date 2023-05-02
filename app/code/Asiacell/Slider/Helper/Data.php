<?php

namespace Asiacell\Slider\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\StoreManagerInterface;

class Data extends AbstractHelper{
	
	protected $_scopeConfig;
	protected $_sliderFactory;
	protected $storeManager;
    
	public function __construct(
		Context $context,
		\Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
		\Asiacell\Slider\Model\SliderFactory $SliderFactory,		
		StoreManagerInterface $storeManager
	){
		$this->_scopeConfig = $scopeConfig;
		$this->_sliderFactory = $SliderFactory;		
		$this->storeManager = $storeManager;
		parent::__construct($context);
	}
	
	public function getMediaUrl(){
        $mediaUrl = $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
		return $mediaUrl;
    }
}
