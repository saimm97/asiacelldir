<?php

namespace Asiacell\User\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

class Check extends Action
{   
    /**
     * @var AccountManagementInterface
     */
    private $customerAccountManagement;
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;
    /**
     * Data constructor.
     *
     * @param AccountManagementInterface $customerAccountManagement
     * @param StoreManagerInterface $storeManager
     */
    /**
     * @var PageFactory
     */
    protected $_resultPageFactory;
 
    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;
 
     /**
     * @var \Magento\Customer\Model\Customer
     */
    private $customer;

    /**
     * View constructor.
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, 
        PageFactory $resultPageFactory, 
        JsonFactory $resultJsonFactory,  
        AccountManagementInterface $customerAccountManagement,
        StoreManagerInterface $storeManager,
        \Magento\Customer\Model\ResourceModel\Customer\CollectionFactory $customerFactory,
       \Magento\Customer\Model\Customer $customer)
    {
 
        $this->_resultPageFactory = $resultPageFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->customerAccountManagement = $customerAccountManagement;
        $this->storeManager = $storeManager;
        $this->customer = $customer;
        $this->customerFactory = $customerFactory; 
        parent::__construct($context);
    }
 
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();

        $email=$this->getRequest()->getParam('emailId');
        $mobile=$this->getRequest()->getParam('mobile');

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $websiteId = (int)$this->storeManager->getWebsite()->getId();
            $customer = $this->customer;
                if ($websiteId) {
                    $customer->setWebsiteId($websiteId);
                }
            $customer->loadByEmail($email);
                if ($customer->getId()) {
                     $result=true;
                     $message= "";
                }else{
                    $result=false;
                    $message= "The account sign-in was incorrect for your account.Please review the credentails";
                }
        
        }
        if (!empty($mobile) ) {
            $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobile)->load();
            $coll=$collection->getData(); 
            if (!empty($coll)) { 
               $result=true; 
               $message= "";
             }else{
               $result=false;
               $message= "The account sign-in was incorrect for your account.Please review the credentails";
            } 
        }
        $resultJson->setData(['customer' => $result,'message' => $message ]);
        return $resultJson;
        
    }

}
