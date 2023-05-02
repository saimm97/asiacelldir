<?php
namespace Asiacell\Slider\Block\Adminhtml\Slider\Grid\Renderer;

class MobileImage extends \Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer
{
    protected $_storeManager;
    protected $request;

    public function __construct(
        \Magento\Backend\Block\Context $context,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\App\Request\Http $request,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->_storeManager = $storeManager;        
        $this->request = $request;        
    }


    public function render(\Magento\Framework\DataObject $row)
    {
    	$mediaDirectory = $this->_storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA).'slider/images//';
    	$action = $this->request->getFullActionName();
 		$img = 'No Image';
	    if($row->getMobileImage() != ''){
	        $iconUrl = $mediaDirectory.$row->getMobileImage();
	        $img = '<img src="'.$iconUrl.'" width="50" height="50"/>';
	    }
	    return $img;
        
    }
}