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
        OtpRepositoryInterface $otpRepositoryInterface,
        ResourceConnection $resourceConnection,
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
        $formKeyValidator = \Magento\Framework\App\ObjectManager::getInstance()->get('Magento\Framework\Data\Form\FormKey\Validator');
        $params = $this->getRequest()->getParams('form_key');
        $form_key = isset($params['form_key'])?$params['form_key']:"";        
        if ( (!$formKeyValidator->validate($this->getRequest()) )  || ($form_key == "") ) {
            $result = ['status' => 'fail', 'status_code' => 0 , 'message' => "Invalid Request"];
            $this->getResponse()->setBody(json_encode($result))->sendResponse();
            exit;
        }
        try {
            $countrycode = $this->getRequest()->getPost('countrycode');
            $mobilenumber = $this->getRequest()->getPost('cmobilenumber');
            $param = $this->getRequest()->getPost();
            $resend = isset($param['resend']) ? $param['resend'] : 0;
            $password = rand(1000, 9999);
            $mobile_number = $countrycode.$mobilenumber;
            $checksmslimit = $this->checkotplimit($mobilenumber, $password);
            if($checksmslimit['error'] == ''){
                $om = \Magento\Framework\App\ObjectManager::getInstance();
                $OtpController = $om->get('Webkul\Otp\Controller\Index\Index');
                $results = $OtpController->sendOTPToPhone($mobile_number, $password);

                if($results['error'] == ''){
                    $status_code = 200;
                    $status = 'success';
                    if ($resend == 1) {
                        $message = __("OTP has been sent again. Please Enter the OTP.");
                    } else {
                        $message = __("Enter the OTP received on your mobile number");
                    }
                }else{
                    $message =  $results['error'];
                    $status_code = 0;
                    $status = 'fail';
                }
                $this->generateOtpLocally($mobilenumber, $resend,$mobile_number,$password);

                $jsonArray = ['status' => $status,'message'=>$message, 'status_code'=>$status_code];
                $this->getResponse()->setBody(json_encode($jsonArray))->sendResponse();
            }else{
                $result = ['status' => 'fail', 'status_code' => 0 , 'message' => $checksmslimit['error']];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
            }

        } catch (Exception $e) {
             $result = ['status' => 'fail', 'status_code' => 0 , 'message' => $e->getMessage()];
            $this->getResponse()->setBody(json_encode($result))->sendResponse();
        }
    }
    public function generateOtpLocally($mobilenumber, $resend,$mobile_number,$password)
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
                if ($resend == 1) {
                    $message = __("OTP has been sent again. Please Enter the OTP.");
                } else {
                    $message = __("Enter the OTP received on your mobile number");
                }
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
                if ($resend == 1) {
                    $message = __("OTP has been sent again. Please Enter the OTP.");
                } else {
                    $message = __("Enter the OTP received on your mobile number");
                }
                $result = ['status' => 'success', 'status_code' => 200 , 'message' => $message];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
            }
            }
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
        if(count($result) > 5 && $firstLimit <=2){
            $message = __("Exceeded otp sent limit");
            return $jsonArray = ['error' => $message];
        }*/
        
        $query = "Select check_otp_id, TIMESTAMPDIFF(MINUTE, updated_at,now() ) AS difference FROM `" . $tableName . "` WHERE mobile_numer like '%" . $mobilenumber ."%' and otp_type = 'new' ORDER BY `check_otp_id` DESC";
        $result = $connection->fetchAll($query);
        $firstLimit = isset($result[0]['difference']) ? $result[0]['difference'] : 0;
        if(count($result) > 3 && $firstLimit <=60){
            $message = __("Exceeded otp sent limit");
            return $jsonArray = ['error' => $message];
        }

        $ipaddress = $_SERVER['REMOTE_ADDR'];
        $date = $this->timezoneInterface->date()->format('Y-m-d H:i:s');
        $sql = "Insert Into " . $tableName . " (mobile_numer, otp, limit_sent, sent_sms, address_ip, created_at, updated_at, otp_type)
        Values ($mobilenumber,$password,1,1, '". $ipaddress. "', '". $date. "', '".$date."', 'new')";
        $connection->query($sql);
        return $jsonArray = ['error' => ''];
        
        
        /*
        $query = "Select * FROM `" . $tableName . "` WHERE mobile_numer=" . $mobilenumber ."";
        $result = $connection->fetchAll($query);

        if(count($result)>0){
             foreach ($result as $data){
                $ipaddress = $_SERVER['REMOTE_ADDR'];
                $sql1 = "SELECT check_otp_id, created_at, updated_at,TIMESTAMPDIFF(MINUTE, created_at,updated_at ) AS difference FROM check_otp WHERE mobile_numer=" . $mobilenumber ."";
                $difftime = $connection->fetchAll($sql1);
                echo 'dd'.$limit = $data['limit_sent'];
                echo '<br>';
                echo $minute = $difftime[0]['difference']; 
                echo '<br>';
                echo $day = FLOOR($minute/1440); exit;
                if($limit < 5 && $minute<=60 ){
                    $limit = $data['limit_sent']+1;
                    $date = $this->timezoneInterface->date()->format('Y-m-d H:i:s');
                    $sql = "Update " . $tableName . " Set limit_sent = ".$limit.", updated_at = '".$date."' 
                         where mobile_numer = ".$mobilenumber."";
                    $connection->query($sql);
                    return $jsonArray = ['error' => ''];
                }else{
                    $message = __("Exceeded otp sent limit");
                    return $jsonArray = ['error' => $message];
                }
                if($limit < 15 && $day< 1 ){
                    $limit = $data['limit_sent']+1;
                    $date = $this->timezoneInterface->date()->format('Y-m-d H:i:s');
                    $sql = "Update " . $tableName . " Set limit_sent = ".$limit.", updated_at = '".$date."' 
                         where mobile_numer = ".$mobilenumber."";
                    $connection->query($sql);
                    return $jsonArray = ['error' => ''];
                }else{
                    $message = __("Exceeded otp sent limit");
                    return $jsonArray = ['error' => $message];
                }
            } 
        }else{
            $ipaddress = $_SERVER['REMOTE_ADDR'];
            $date = $this->timezoneInterface->date()->format('Y-m-d H:i:s');
            $sql = "Insert Into " . $tableName . " (mobile_numer, otp, limit_sent, sent_sms, address_ip, created_at, updated_at)
            Values ($mobilenumber,$password,1,1, '". $ipaddress. "', '". $date. "', '".$date."')";
            $connection->query($sql);
            return $jsonArray = ['error' => ''];
        }*/

    }

}