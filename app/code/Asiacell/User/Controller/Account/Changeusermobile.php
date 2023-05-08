<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

class Changeusermobile extends Action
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
            $otp = $this->getRequest()->getPost('user_otp');
            $mobile_number = $this->getRequest()->getPost('mobile_number');
            $country_code = $this->getRequest()->getPost('country_code');
            $email = $this->getRequest()->getPost('email');
            $cmobile_number = $country_code . $mobile_number;
            if ($otp) {
                $websiteId = $this->storeManager->getStore()->getWebsiteId();
                // load customer info by email
                $customer = $this->_customerRepositoryInterface->get($email, $websiteId); 
                $customerModal = $this->customer;
                if ($websiteId) {
                    $customerModal->setWebsiteId($websiteId);
                }
                $customerModal->loadByEmail($email);
                $customerOtp=$customerModal->getCustomerOtp(); 
                if ($customerOtp == $otp) {
                    $customer->setCustomAttribute('mobile_number', $mobile_number);
                    $customer->setCustomAttribute('country_code', $country_code);
                    $this->_customerRepositoryInterface->save($customer);
                    $result = ['error' => false, 'success' => true, 'message' => __('OTP verified. Your Phone number changed Successfully.')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }else{
                    $result = ['error' => true, 'success' => false, 'message' => __('You have entered a wrong code. Please try again.')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                } 
            }             
        } catch (Exception $e) {
             $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
            $this->getResponse()->setBody(json_encode($result))->sendResponse();
        }
        

        
    }

}
