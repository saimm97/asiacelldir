<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

class Generateotp extends Action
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
    protected $_customerRepositoryInterface;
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
        \Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface,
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
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        parent::__construct($context);
    }
 
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        try {
            $countrycode = $this->getRequest()->getPost('countrycode');
            $mobilenumber = $this->getRequest()->getPost('cmobilenumber');
            $param = $this->getRequest()->getPost();
            $resend = isset($param['resend']) ? $param['resend'] : 0;
            $randomOtp=mt_rand(1000,9999); 
            if (!empty($mobilenumber)) {
            $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobilenumber)->load();
            $coll=$collection->getData(); 
            if (!empty($coll)) {  
                //exit();
                    $collection=$coll[0];
                    $websiteId = $this->storeManager->getStore()->getWebsiteId();
                    // load customer info by email
                    $customer = $this->_customerRepositoryInterface->get($collection['email'], $websiteId); 
                    $customer->setCustomAttribute('customer_otp', $randomOtp);
                    $this->_customerRepositoryInterface->save($customer);
                if ($resend == 1) {
                    $message = __("Otp has been sent again. Please Enter the Otp.");
                } else {    
                    $message = __("Enter the OTP received on your mobile number");
                }
                $result = ['status' => 'success', 'status_code' => 200 , 'message' => $message];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
            }else{
                $result = ['status' => 'fail', 'status_code' => 0 , 'message' => 'Mobile number not found'];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();    
            } 
            }          
        } catch (Exception $e) {
             $result = ['status' => 'fail', 'status_code' => 0 , 'message' => $e->getMessage()];
            $this->getResponse()->setBody(json_encode($result))->sendResponse();
        }
        
        

        
    }

}
