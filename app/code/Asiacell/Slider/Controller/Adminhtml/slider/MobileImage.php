<?php
namespace Asiacell\Slider\Controller\Adminhtml\slider;

use Magento\Framework\Controller\ResultFactory;

class MobileImage extends \Magento\Backend\App\Action
{
    public $mobileImageUploader;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Asiacell\Slider\Model\MobileImageUploader $mobileImageUploader
    ) {
        parent::__construct($context);
        $this->mobileImageUploader = $mobileImageUploader;
    }

    
    public function execute()
    {
        try {
            $result = $this->mobileImageUploader->saveFileToTmpDir('mobile_image');
            $result['cookie'] = [
                'name' => $this->_getSession()->getName(),
                'value' => $this->_getSession()->getSessionId(),
                'lifetime' => $this->_getSession()->getCookieLifetime(),
                'path' => $this->_getSession()->getCookiePath(),
                'domain' => $this->_getSession()->getCookieDomain(),
            ];
        } catch (\Exception $e) {
            $result = ['error' => $e->getMessage(), 'errorcode' => $e->getCode()];
        }
        return $this->resultFactory->create(ResultFactory::TYPE_JSON)->setData($result);
    }
}