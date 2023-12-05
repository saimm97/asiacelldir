<?php

namespace Asiacell\SSOLogin\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

class Checkuseremail extends Action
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
     * @var \Webkul\Marketplace\Helper\Data
     */
    protected $helperData;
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
        \Webkul\Marketplace\Helper\Data $helperData,
       \Magento\Customer\Model\Customer $customer)
    {
 
        $this->_resultPageFactory = $resultPageFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->customerAccountManagement = $customerAccountManagement;
        $this->storeManager = $storeManager;
        $this->customer = $customer;
        $this->helperData = $helperData;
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
        $newEmail=$this->getRequest()->getParam('newemail');
        
        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $websiteId = (int)$this->storeManager->getWebsite()->getId();
            $customer = $this->customer;
            if ($websiteId) {
                $customer->setWebsiteId($websiteId);
            }
            $customer->loadByEmail($newEmail);
            if ($customer->getId()) {
                $result=true;
                $message= __("Customer already registered with email");
                $newCustomer="false";
            }else{
                $result=false;
                $message= __("Customer not registered with email");
                $newCustomer="true";
            }
            $resultJson->setData(['customer' => $result,'message' => $message ,'newcustomer' => $newCustomer]);
        }     

        return $resultJson;
        
    }
    

}
