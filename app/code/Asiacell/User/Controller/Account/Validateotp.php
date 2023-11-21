<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;
use Webkul\Otp\Api\OtpRepositoryInterface;
use Magento\Customer\Model\CustomerFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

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
    protected $otpRepositoryInterface;
    /**
     * @var \Webkul\Marketplace\Helper\Data
     */
    protected $helperData;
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
        \Magento\Customer\Model\Customer $customer,
        OtpRepositoryInterface $otpRepositoryInterface,
        \Webkul\Marketplace\Helper\Data $helperData,
        CustomerFactory $customerModelFactory,
        ResourceConnection $resourceConnection,
        TimezoneInterface $timezoneInterface,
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
        $this->helperData = $helperData;
        $this->otpRepositoryInterface = $otpRepositoryInterface;
        $this->customerModelFactory = $customerModelFactory;
        $this->resourceConnection = $resourceConnection;
        $this->timezoneInterface = $timezoneInterface;
        parent::__construct($context);
    }
 
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
         $otp = $this->getRequest()->getPost('user_otp'); 
         $mobile_number = $this->getRequest()->getPost('mobile_number');
         $country_code = $this->getRequest()->getPost('country_code'); 
         $is_vendor= $this->getRequest()->getPost('vendor'); 
         $cmobile_number =  $mobile_number;
         $websiteId = (int)$this->storeManager->getWebsite()->getId();
         $checksmslimit = $this->checkotplimit($mobile_number, $otp);
         $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobile_number)->load()->getFirstItem(); 
         $coll=$collection->getData(); 
         if($checksmslimit['error'] == ''){
         $otpData = $this->otpRepositoryInterface->getByEmail($cmobile_number); //echo "<pre>"; print_r($otpData->getData()); exit();
                if (is_array($otpData->getData() && count($otpData->getData()))) {
                    $updated_at = $otpData->getUpdatedAt(); 
                    $newTime = date("Y-m-d H:i:s", strtotime(date($updated_at) . " +1 minutes"));
                    $today = date("Y-m-d H:i:s");  
                    if ($otpData->getOtp() == $otp) {  
                        if (strtotime($newTime) >= strtotime($today)) {
                            try {
                            if ($coll) {
                                $customer = $this->customer; 
                                    if ($websiteId) {
                                        $customer->setWebsiteId($websiteId);
                                    }
                                    $customer->loadByEmail($coll['email']);
                                    $this->otpExpire($customer); 
                                    $Unblock = $this->UnBlockCustomerLogin($mobile_number);
                                }
                                $result = ['error' => false, 'success' => true, 'message' => __('OTP verified.')];
                            } catch (\Exception $e) {
                                $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
                            }
                        } else {
                            $result = ['error' => true, 'success' => false, 'message' => __('OTP expired.')];
                        }
                        $this->getResponse()->setBody(json_encode($result))->sendResponse();
                    } else {
                        $this->verifyOtpLocally($mobile_number,$otp,$is_vendor);
                        $result = ['error' => true, 'success' => false, 'message' => __('You have entered a wrong code. Please try again.')];
                        $this->getResponse()->setBody(json_encode($result))->sendResponse();

                    }
                } else {
                    if (is_array($coll) && !empty($coll)) { 
                         $this->verifyOtpLocally($mobile_number,$otp,$is_vendor);
                    }else{
                        $newCustomerMob=$country_code.$mobile_number;
                        $this->newCustomer($newCustomerMob,$otp);  
                    }
                }
            }else{
                if ($coll) {
                        $customer = $this->customer; 
                    if ($websiteId) {
                        $customer->setWebsiteId($websiteId);
                    }
                    $customer->loadByEmail($coll['email']);
                    $this->otpExpire($customer); 
                }
                $result = ['error' => true, 'success' => false, 'message' => $checksmslimit['error']];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
            }

    }    
    public function verifyOtpLocally($mobile_number, $otp, $is_vendor)
    {   
            if ($mobile_number && $otp) { 
                /** @var \Magento\Framework\Controller\Result\Json $result */
                $websiteId = (int)$this->storeManager->getWebsite()->getId();
                $collection=$this->customerFactory->create()->addAttributeToSelect("*")
                ->addAttributeToFilter("mobile_number", $mobile_number)->load()->getFirstItem(); 
                $coll=$collection->getData();  
                    if ($coll) {
                        $customer = $this->customer; 
                        if ($websiteId) {
                            $customer->setWebsiteId($websiteId);
                        }
                         $customer->loadByEmail($coll['email']);
                         $customerOtp=$customer->getCustomerOtp();
                         if ($is_vendor == 1) {
                            $_customerid=$coll['entity_id'];
                            $checkVendor=$this->helperData->getSellerStatus($_customerid);
                            if ($checkVendor) {
                                 $result=$this->checkOtp($customer, $customerOtp, $otp);
                            } 
                         } else {
                             $result=$this->checkOtp($customer, $customerOtp, $otp);
                         }
                         $this->getResponse()->setBody(json_encode($result))->sendResponse();
                            
                    }else{
                        $result = ['error' => true, 'success' => false, 'message' => __('Enter a Valid registered mobile number')];
                        $this->getResponse()->setBody(json_encode($result))->sendResponse();
                       
                    }
                }
    }
    public function checkOtp($customer, $customerOtp, $otp)
    {   
        if ($customerOtp == $otp && $customer->getOtpExpire() != 1) {
            $this->otpExpire($customer); 
            $this->_customerSession->setCustomerAsLoggedIn($customer);
            $result = ['error' => false,'newcustomer'=>'false', 'success' => true, 'cname' => $customer->getFirstname(),'message' => __('Login Successfull')];
       }else{
            $result = ['error' => true, 'success' => false, 'message' => __('Verification Failed! Incorrect PIN')];
       }  
       return $result;
    }
    public function newCustomer($newCustomerMob,$otp)
    {
        if ($newCustomerMob && $otp) { 
            $otpData = $this->otpRepositoryInterface->getByEmail($newCustomerMob); //echo "<pre>"; print_r($otpData->getData()); exit();
            if (is_array($otpData->getData())) { 
                $updated_at = $otpData->getUpdatedAt(); 
                $newTime = date("Y-m-d H:i:s", strtotime(date($updated_at) . " +1 minutes"));
                $today = date("Y-m-d H:i:s"); 
                if ($otpData->getOtp() == $otp) {   
                    if (strtotime($newTime) >= strtotime($today)) {
                        try {
                            $result = ['error' => false,'newcustomer'=>'true', 'verified'=>'true', 'success' => true, 'message' => __('OTP verified.')];
                        } catch (\Exception $e) {
                            $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
                        }
                    } else {
                        $result = ['error' => true, 'success' => false, 'message' => __('OTP expired.')];
                    }
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                } else {
                    $result = ['error' => true,'newcustomer'=>'true', 'success' => false, 'message' => __('You have entered a wrong code. Please try again.')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();

                }
            }
        }
    }
    public function otpExpire($customer)
    {
            $websiteId = $this->storeManager->getStore()->getWebsiteId();
            // load customer info by email
            $updatedCustomer = $this->customerModelFactory->create()->setWebsiteId($websiteId)->loadByEmail($customer->getEmail());
            $firstname=$updatedCustomer->getFirstname();
            $updatedCustomer->setFirstname($firstname); 
            $customerDataModel = $updatedCustomer->getDataModel();
            $customerDataModel->setCustomAttribute('otp_expire', 1);
            $updatedCustomer->updateData($customerDataModel);
            $updatedCustomer->save();

    }
	
	public function UnBlockCustomerLogin($mobilenumber){
		$connection = $this->resourceConnection->getConnection();
       if($mobilenumber != ''){
				$tableName = $connection->getTableName('check_otp');
				$sql = "delete from " . $tableName . " where mobile_numer like '%".$mobilenumber."%' ";
				$connection->query($sql);
		}
        return 1;
	}
	
    public function checkotplimit($mobilenumber, $password)
    { 
        $connection = $this->resourceConnection->getConnection();
        // $table is table name
        $tableName = $connection->getTableName('check_otp');
        $ipaddress = $_SERVER['REMOTE_ADDR'];  
        
        /*$query = "Select check_otp_id, TIMESTAMPDIFF(MINUTE, created_at,updated_at ) AS difference FROM `" . $tableName . "` WHERE address_ip = '" . $ipaddress ."' ORDER BY `check_otp_id` DESC";
        $result = $connection->fetchAll($query);
        $firstLimit = isset($result[0]['difference']) ? $result[0]['difference'] : 0;
        if(count($result) > 2 && $firstLimit < 2){
            $message = __("Exceeded otp sent limit");
            return $jsonArray = ['error' => $message];
        }*/
		
        $query = "Select *, check_otp_id, TIMESTAMPDIFF(MINUTE, now(), updated_at ) AS difference FROM `" . $tableName . "` WHERE mobile_numer like '%" . $mobilenumber ."%' and otp = '" . $password ."'  ORDER BY `check_otp_id` DESC";
        $result = $connection->fetchAll($query); 
         $timeLimit = isset($result[0]['difference']) ? $result[0]['difference'] : 0;
        if(count($result) > 0 && $timeLimit >= 1){
             $message = __("OTP expried, Please try again.");
            return $jsonArray = ['error' => $message];
        }
        
        $timeLimit = isset($result[0]['difference']) ? $result[0]['difference'] : 0;
        if(count($result) > 0 && $timeLimit >= 1){
			
			$sql = "update `wk_otp` set otp = '' where email like '%" . $mobilenumber ."%' and otp = '" . $password ."'";
			$connection->query($sql);
			$message = __("OTP expried, Please try again.");
            return $jsonArray = ['error' => $message];
        }
        
        $query = "Select check_otp_id, TIMESTAMPDIFF(MINUTE, updated_at, now()) AS difference FROM `" . $tableName . "` WHERE mobile_numer like '%" . $mobilenumber ."%' and otp_type = 'verify' ORDER BY `check_otp_id` DESC";
        $result = $connection->fetchAll($query);
        $firstLimit = isset($result[0]['difference']) ? $result[0]['difference'] : 0;
        if(count($result) > 10 && $firstLimit < 60){
            $message = __("Exceeded otp sent limit");
            return $jsonArray = ['error' => $message];
        }

        $ipaddress = $_SERVER['REMOTE_ADDR'];
        $date = $this->timezoneInterface->date()->format('Y-m-d H:i:s');
        $sql = "Insert Into " . $tableName . " (mobile_numer, otp, limit_sent, sent_sms, address_ip, created_at, updated_at, otp_type)
        Values ($mobilenumber,$password,1,1, '". $ipaddress. "', now(), now(), 'verify')";
        $connection->query($sql);
        return $jsonArray = ['error' => ''];

    }
    

}
