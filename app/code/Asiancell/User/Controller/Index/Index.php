<?php

namespace Asiancell\User\Controller\Index;

class Index extends \Magento\Framework\App\Action\Action
{   
    public $storemanager;
    protected $resultFactory;
    public function __construct(
    \Magento\Framework\App\Action\Context $context,    
    \Magento\Store\Model\StoreManagerInterface $storemanager, 
    \Magento\Framework\Controller\ResultFactory $resultFactory
    )
    {
        $this->_storemanager=$storemanager;
        $this->resultFactory = $resultFactory;
        parent::__construct($context);
    }
    public function execute()
    {
    
    $redirect = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT);
    $baseUrl=$this->_storemanager->getStore()->getBaseUrl();
    $redirect->setUrl($baseUrl);
    return $redirect;
    /*$this->_view->loadLayout();
    $this->_view->getLayout()->initMessages();
    $this->_view->renderLayout();*/

    }
}