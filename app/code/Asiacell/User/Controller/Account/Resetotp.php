<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;
use Webkul\Otp\Api\OtpRepositoryInterface;
use Webkul\Otp\Api\Data\OtpInterface;
use Magento\Customer\Model\CustomerFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

class Resetotp extends Action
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
    protected $otpRepositoryInterface;
    protected $otpInterface;
    protected $resourceConnection;
    protected $timezoneInterface;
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
        \Magento\Customer\Model\Session $customerSession,
        CustomerFactory $customerModelFactory,
        ResourceConnection $resourceConnection,
        OtpRepositoryInterface $otpRepositoryInterface,
        TimezoneInterface $timezoneInterface,
        OtpInterface $otpInterface)
    {

        $this->_resultPageFactory = $resultPageFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->customerAccountManagement = $customerAccountManagement;
        $this->storeManager = $storeManager;
        $this->customer = $customer;
        $this->_customerSession = $customerSession;
        $this->customerModelFactory = $customerModelFactory;
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->customerFactory = $customerFactory;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->otpRepositoryInterface = $otpRepositoryInterface;
        $this->otpInterface = $otpInterface;
        $this->resourceConnection = $resourceConnection;
        $this->timezoneInterface = $timezoneInterface;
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
            //$resend = isset($param['resend']) ? $param['resend'] : 0;
            $password = '';
            $mobile_number = $countrycode.$mobilenumber; $this->saveLog($password);
            $om = \Magento\Framework\App\ObjectManager::getInstance();
            $OtpController = $om->get('Webkul\Otp\Controller\Index\Index');
			$this->generateOtpLocally($mobilenumber,$mobile_number,$password);
            /*$results = $OtpController->sendOTPToPhone($mobile_number, $password); 
            if ($results['error'] != 1) {
                if($results['error'] == ''){ 
                    $status_code = 200;
                    $status = 'success';
                    $message = __("OTP has been sent again. Please Enter the OTP.");
                }else{                
                    $message =  $results['error'];
                    $status_code = 0;
                    $status = 'fail';
                }
                $jsonArray = ['status' => $status,'message'=>$message, 'status_code'=>$status_code]; 
                $this->getResponse()->setBody(json_encode($jsonArray))->sendResponse();
            }else{
                $this->generateOtpLocally($mobilenumber,$mobile_number,$password);
            }*/
            
        } catch (Exception $e) {
             $result = ['status' => 'fail', 'status_code' => 0 , 'message' => $e->getMessage()];
            $this->getResponse()->setBody(json_encode($result))->sendResponse();
        }
    }
    public function generateOtpLocally($mobilenumber,$mobile_number,$password)
    {    
        if (!empty($mobilenumber)) {
            $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobilenumber)->load()->getFirstItem(); 
            $coll=$collection->getData(); 
            if (!empty($coll) && count($coll)) {
                    $websiteId = $this->storeManager->getStore()->getWebsiteId();
                    // load customer info by email
                    $updatedCustomer = $this->customerModelFactory->create()->setWebsiteId($websiteId)->loadByEmail($coll['email']);
                    $firstname=$updatedCustomer->getFirstname();
                    $updatedCustomer->setFirstname($firstname); 
                    $customerDataModel = $updatedCustomer->getDataModel(); 
                    $customerDataModel->setCustomAttribute('customer_otp', $password);
                    $customerDataModel->setCustomAttribute('otp_expire', 0);
                    $updatedCustomer->updateData($customerDataModel);
                    $updatedCustomer->save();
                    
                    $message = __("Enter the OTP received on your mobile number");
                $result = ['status' => 'success', 'status_code' => 200 , 'message' => $message];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
            }else{
                $collection = $this->otpRepositoryInterface->getByEmail($mobile_number);
            if (is_array($collection->getData())) {
                $collection->setEmail($mobile_number);
                $collection->setOtp($password);
                $collection->save($collection);
            } else {
                $this->otpInterface->setEmail($mobile_number);
                $this->otpInterface->setOtp($password);
                $this->otpRepositoryInterface->save($this->otpInterface);
            }
                $message = __("Enter the OTP received on your mobile number");
                $result = ['status' => 'success', 'status_code' => 200 , 'message' => $message];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
            }
            }
    }
        public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ResetOtp.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Otp reset => ' . print_r($data, true));
    }


}
