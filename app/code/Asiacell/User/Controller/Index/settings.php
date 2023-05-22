<?php

namespace Asiacell\User\Controller\Index;

class Settings extends \Magento\Framework\App\Action\Action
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
    
    $this->_view->loadLayout();
    $this->_view->renderLayout();

    }
}