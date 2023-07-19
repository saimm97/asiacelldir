<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;
use Webkul\Otp\Api\OtpRepositoryInterface;

class Changeuseremail extends Action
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
    protected $otpRepositoryInterface;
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
        OtpRepositoryInterface $otpRepositoryInterface,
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
        $this->otpRepositoryInterface = $otpRepositoryInterface;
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
            $customer_id = $this->getRequest()->getPost('customerid');
            $country_code = $this->getRequest()->getPost('country_code');
            $email = $this->getRequest()->getPost('email');
            $is_mobile=$this->getRequest()->getPost('is_mobile');
            $cmobile_number = $country_code . $mobile_number;
            $otpData = $this->otpRepositoryInterface->getByEmail($cmobile_number); 
            if (!empty($otpData->getData()) )  {
                $updated_at = $otpData->getUpdatedAt(); 
                $newTime = date("Y-m-d H:i:s", strtotime(date($updated_at) . " +1 minutes"));
                $today = date("Y-m-d H:i:s");  
                if (strtotime($newTime) >= strtotime($today)) {
                        if ($otpData->getOtp() == $otp) {  
                            try {
                             $customer =$this->_customerRepositoryInterface->getById($customer_id); 
                             $customerData = $this->customer->load($customer_id); 
                             $customerOtp=$customerData->getCustomerOtp(); 
                            if ($customerOtp == $otp) {
                            $customer->setEmail($email); 
                            $this->_customerRepositoryInterface->save($customer);
                            $result = ['error' => false, 'success' => true, 'message' => __('OTP verified. Your Email changed Successfully.')];
                            }else{
                            $result = ['error' => true, 'success' => false, 'message' => __('You have entered a wrong code. Please try again.')];
                            } 
                                $this->getResponse()->setBody(json_encode($result))->sendResponse();
                            } catch (\Exception $e) {
                                $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
                            }
                    } else {  
                    $result = ['error' => true, 'success' => false, 'message' => __('You have entered a wrong code. Please try again.')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();

                    }
                } else { 
                    $this->verifyOtpLocally($mobile_number,$customer_id,$otp,$email,$country_code); 
                    $result = ['error' => true, 'success' => false, 'message' => __('OTP expired.')];
                }
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();

            } else { 
                $this->verifyOtpLocally($mobile_number,$customer_id,$otp,$email,$country_code); 
            }             
        } catch (Exception $e) {
             $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
            $this->getResponse()->setBody(json_encode($result))->sendResponse();
        }
        

        
    }
    public function verifyOtpLocally($mobile_number,$customer_id,$otp,$email,$country_code)
    {
        if ($otp && $email) {  
        $customer =$this->_customerRepositoryInterface->getById($customer_id); 
        $customerData = $this->customer->load($customer_id); 
        $customerOtp=$customerData->getCustomerOtp(); 
        if ($customerOtp == $otp) {
            $customer->setEmail($email); 
         $this->_customerRepositoryInterface->save($customer);
            $result = ['error' => false, 'success' => true, 'message' => __('OTP verified. Your Email changed Successfully.')];
        }else{
            $result = ['error' => true, 'success' => false, 'message' => __('You have entered a wrong code. Please try again.')];
        } 
         $this->getResponse()->setBody(json_encode($result))->sendResponse();
    }

    }

}
