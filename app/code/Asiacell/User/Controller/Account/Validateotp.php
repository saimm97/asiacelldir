<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

class Validateotp extends Action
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
    protected $_customerSession;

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
        \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        \Magento\Customer\Model\Customer $customer,
        \Magento\Customer\Model\Session $customerSession)
    {
 
        $this->_resultPageFactory = $resultPageFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->customerAccountManagement = $customerAccountManagement;
        $this->storeManager = $storeManager;
        $this->customer = $customer;
        $this->_customerSession = $customerSession; 
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->customerFactory = $customerFactory;
        parent::__construct($context);
    }
 
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $websiteId = (int)$this->storeManager->getWebsite()->getId();
        //echo "otpcontroller"; exit();
         $otp = $this->getRequest()->getPost('user_otp'); 
         $mobile_number = $this->getRequest()->getPost('mobile_number');
         $country_code = $this->getRequest()->getPost('country_code'); 
         
        if ($mobile_number && $otp) { 
        $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobile_number)->load();
        $coll=$collection->getData(); 
            if ($coll) {
                $collection=$coll[0];
                $customer = $this->customer;
                if ($websiteId) {
                    $customer->setWebsiteId($websiteId);
                }
                 $customer->loadByEmail($collection['email']);
                 $customerOtp=$customer->getCustomerOtp();
                   if ($customerOtp == $otp) {
                    $this->_customerSession->setCustomerAsLoggedIn($customer);
                    $result = ['error' => false, 'success' => true, 'message' => __('OTP verified. Your Phone number changed Successfully.')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                   }else{
                    $result = ['error' => true, 'success' => true, 'message' => __('Verification Failed! Incorrect PIN')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                   }    
            }else{
                    $result = ['error' => true, 'success' => false, 'message' => __('Enter a Valid registered mobile number')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
               
            }
        }
        
        

        
    }

}
