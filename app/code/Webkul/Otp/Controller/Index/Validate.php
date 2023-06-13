<?php
/**
 * Webkul Software
 *
 * @category  Webkul
 * @package   Webkul_Otp
 * @author    Webkul
 * @copyright Copyright (c) Webkul Software Private Limited (https://webkul.com)
 * @license   https://store.webkul.com/license.html
 */

namespace Webkul\Otp\Controller\Index;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Helper\Address;
use Magento\Customer\Model\Account\Redirect;
use Magento\Customer\Model\CustomerFactory;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\Cookie\PhpCookieManager;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Webkul\Otp\Api\OtpRepositoryInterface;

class Validate extends Action
{
    /**
     * \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     */
    private $formKeyValidator;

    /**
     * \Webkul\Otp\Model\OtpFactory
     */
    private $otpFactory;

    /**
     * \Magento\Framework\Controller\Result\JsonFactory
     */
    private $resultJson;

    /**
     * OtpRepositoryInterface
     */
    private $otpRepositoryInterface;

    private $curlClient;

    private $scopeConfig;

    private $searchCriteriaBuilder;

    private $cookieMetadataManager;

    private $cookieMetadataFactory;

    private $accountRedirect;

    private $customerRepository;

    private $customerModelFactory;

    private $storeManager;

    private $logger;

    /**
     * @var \Magento\Customer\Model\ResourceModel\Customer\CollectionFactory
     */
    private $customerCollectionFactory;

    /**
     * @var Session
     */
    protected $session;

    /**
     * @param \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     * @param \Magento\Framework\Controller\Result\JsonFactory $resultJson
     * @param Curl $curl
     * @param OtpRepositoryInterface $otpRepositoryInterface
     * @param ScopeConfigInterface $scopeConfig
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param PhpCookieManager $cookieMetadataManager
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param Redirect $accountRedirect
     * @param CustomerRepositoryInterface $customerRepository
     * @param CustomerFactory $customerModelFactory
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     * @param \Webkul\Otp\Model\OtpFactory $otpFactory
     * @param \Magento\Customer\Model\ResourceModel\Customer\CollectionFactory $customerCollectionFactory
     * @param Session $customerSession
     * @param Context $context
     */
    public function __construct(
        \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        \Magento\Framework\Controller\Result\JsonFactory $resultJson,
        Curl $curl,
        OtpRepositoryInterface $otpRepositoryInterface,
        ScopeConfigInterface $scopeConfig,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        PhpCookieManager $cookieMetadataManager,
        CookieMetadataFactory $cookieMetadataFactory,
        Redirect $accountRedirect,
        CustomerRepositoryInterface $customerRepository,
        CustomerFactory $customerModelFactory,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger,
        \Webkul\Otp\Model\OtpFactory $otpFactory,
        CollectionFactory $customerCollectionFactory,
        Session $customerSession,
        Context $context
    ) {
        $this->formKeyValidator = $formKeyValidator;
        $this->resultJson = $resultJson;
        $this->curlClient = $curl;
        $this->otpRepositoryInterface = $otpRepositoryInterface;
        $this->scopeConfig  = $scopeConfig;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->cookieMetadataManager = $cookieMetadataManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->accountRedirect = $accountRedirect;
        $this->customerRepository = $customerRepository;
        $this->customerModelFactory = $customerModelFactory;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
        $this->otpFactory = $otpFactory;
        $this->customerCollectionFactory = $customerCollectionFactory;
        $this->session                   = $customerSession;
        parent::__construct($context);
    }

    /**
     * Execute function for validate the Otp from Customers
     *
     * @param none
     * @return mixed
     */
    public function execute()
    {
        $customerEmail = $this->getRequest()->getParam('customerEmail');
        $resultRedirect = $this->resultRedirectFactory->create();
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $storeManager = $objectManager->get('Magento\Store\Model\StoreManagerInterface');
        $baseurl =  $storeManager->getStore(0)->getBaseUrl();

        return $this->verifyOTPLocally();

//        dd($baseurl);
//        if (isset($customerEmail)) {
//            $customerModel = $this->_objectManager->create('Magento\Customer\Model\Customer');
//            $customerModel->setWebsiteId(1); //Here 1 means Store ID**
//            $currentCustomer = $customerModel->loadByEmail($customerEmail);
//            dd($currentCustomer->getData()['customer_otp'] == $this->getRequest()->getParam('otp_verify'));

//            if ($currentCustomer->getData()['customer_otp'] == $this->getRequest()->getParam('otp_verify')) {
        ////                $this->session->setCustomerDataAsLoggedIn($currentCustomer);
        ////                $this->messageManager->addMessage($this->getMessageManagerSuccessMessage());
        ////                $requestedRedirect = $this->accountRedirect->getRedirectCookie();
//
        ////                if (!$this->scopeConfig->getValue('customer/startup/redirect_dashboard') && $requestedRedirect) {
        ////                    $resultRedirect->setUrl($this->_redirect->success($requestedRedirect));
        ////                    $this->accountRedirect->clearRedirectCookie();
        ////                    return $resultRedirect;
        ////                }
//                $resultRedirect->setUrl($this->_redirect->success($baseurl . 'customer/account/login'));
//                return $resultRedirect;
//            } else {
//                $url = $baseurl . 'otp_form?email=' . $currentCustomer->getEmail();
//                $resultRedirect->setUrl($this->_redirect->success($url));
//                return $resultRedirect;
//            }

//            if (isset($currentCustomer)) {
//                $currentCustomer->setCustomerOtp($password);
//                $customerModel->save($currentCustomer);
//            } else {
//                $message = __("Customer hasn't registered. Please Register first");
//            }
//        }

//        if ($this->formKeyValidator->validate($this->getRequest())) {
//            $mobile = $this->getRequest()->getParam('email');
//            $country_code = $this->getRequest()->getParam('country_code');
//            $email = $country_code . $mobile;
//
//            $otp = $this->getRequest()->getParam('user_otp');
//            $login_with = $this->getRequest()->getParam('login_with');
//            $type = $this->getRequest()->getParam('type');
//            $useSsoApi = $this->scopeConfig->getValue('ooredoo_sso_app_settings/app_security/use_sso_api');
//            $otpData = $this->otpRepositoryInterface->getByEmail($email);
//            if (is_array($otpData->getData())) {
//                $updated_at = $otpData->getUpdatedAt();
//                $newTime = date("Y-m-d H:i:s", strtotime(date($updated_at) . " +1 minutes"));
//                $today = date("Y-m-d H:i:s");
//                if ($otpData->getOtp() == $otp) {
//                    if (strtotime($newTime) >= strtotime($today)) {
//                        // $this->otpRepositoryInterface->deleteByEmail($email);
//                        if ($type == 'login') {
//                            if ($useSsoApi) {
//                                $userMobileNumber = $country_code . $mobile;
//                                $validateInSso = $this->validateUserInSso($userMobileNumber);
//                                if (is_array($validateInSso) && isset($validateInSso['code']) && $validateInSso['code'] == 32700) {
//                                    $newCustomer = $this->getCustomerByMobileNumber($mobile);
//                                    if ($newCustomer && $newCustomer->getId()) {
//                                        $this->logger->info('if newCustomerByMobileNumber');
//                                        $this->session->setCustomerDataAsLoggedIn($newCustomer);
//                                        if ($this->cookieMetadataManager->getCookie('mage-cache-sessid')) {
//                                            $metadata = $this->cookieMetadataFactory->createCookieMetadata();
//                                            $metadata->setPath('/');
//                                            $this->cookieMetadataManager->deleteCookie('mage-cache-sessid', $metadata);
//                                        }
//                                        return $this->accountRedirect->getRedirect();
//                                    } else {
//                                        $newCustomer = $this->getCustomerBySecondaryMobileNumber($mobile);
//                                        if ($newCustomer && $newCustomer->getId()) {
//                                            $this->logger->info('if newCustomerBySecondaryMobileNumber');
//                                            $this->session->setCustomerDataAsLoggedIn($newCustomer);
//                                            if ($this->cookieMetadataManager->getCookie('mage-cache-sessid')) {
//                                                $metadata = $this->cookieMetadataFactory->createCookieMetadata();
//                                                $metadata->setPath('/');
//                                                $this->cookieMetadataManager->deleteCookie('mage-cache-sessid', $metadata);
//                                            }
//                                            return $this->accountRedirect->getRedirect();
//                                        } else {
//                                            $newCustomer = $this->createNewCustomer($userMobileNumber, $country_code);
//                                            if ($newCustomer && $newCustomer->getId()) {
//                                                $this->logger->info('newCustomer == ' . $newCustomer->getId());
//                                                $this->session->setCustomerDataAsLoggedIn($newCustomer);
//                                                if ($this->cookieMetadataManager->getCookie('mage-cache-sessid')) {
//                                                    $metadata = $this->cookieMetadataFactory->createCookieMetadata();
//                                                    $metadata->setPath('/');
//                                                    $this->cookieMetadataManager->deleteCookie('mage-cache-sessid', $metadata);
//                                                }
//                                                return $this->accountRedirect->getRedirect();
//                                            }
//                                        }
//                                    }
//                                }
//                            }
//                            $customer = $this->customerCollectionFactory->create();
//                            $collection = $customer->addAttributeToSelect('*')
//                                 ->addAttributeToFilter('mobile_number', $mobile)
//                                ->getFirstItem();
//                            $data = $collection->getData();
//
//                            if (!$data) {
//                                $customer = $this->customerCollectionFactory->create();
//                                $collection = $customer->addAttributeToSelect('*')
//                                    ->addAttributeToFilter('secondary_mobile_number', $mobile)
//                                    ->getFirstItem();
//                                $data = $collection->getData();
//                            }
//
//                            if ($data) {
//                                $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
//                                $storeManager = $objectManager->get('Magento\Store\Model\StoreManagerInterface');
//                                $baseurl =  $storeManager->getStore(0)->getBaseUrl();
//                                $url = $baseurl . 'customer/account/';
//                                $email = $data['email'];
//                                $websiteId =$storeManager->getStore()->getWebsiteId();
//                                $customer = $objectManager->create('Magento\Customer\Model\Customer')->setWebsiteId($websiteId)->loadByEmail($email);
//                                $this->session->setCustomerAsLoggedIn($customer);
//
//                                $customer_datas = $customer->getDataModel();
//                                $customer_datas->setCustomAttribute('is_verify', 1);
//                                $customer->updateData($customer_datas);
//                                $customerFactory = $objectManager->get("Magento\Customer\Model\ResourceModel\CustomerFactory");
//                                $customerResource = $customerFactory->create();
//                                $customerResource->saveAttribute($customer, 'is_verify');
//
//                                $result = ['error' => false, 'url' => $url ,'success' => true,'message'=>__('OTP verified. Login Successfully.')];
//                            } else {
//                                $result = ['error' => true,'success' => false,'message'=>__('Something Went Wrong.')];
//                            }
//                        } else {
//                            if ($login_with == 'email') {
//                                $result = ['error' => false,'success' => true,'message'=>__('Thank you for registering with us. You must confirm your account. Please check your email for the confirmation link.')];
//                            } else {
//                                $result = ['error' => false,'success' => true,'message'=>__('OTP verified.')];
//                            }
//                        }
//                    } else {
//                        $result = ['error' => true,'success' => false,'message'=>__('OTP expired.')];
//                    }
//                    return $this->resultJson->create()->setData($result);
//                } else {
//                    $result = ['error' => true,'success' => false, 'message'=> __('You have entered a wrong code. Please try again.')];
//                    return $this->resultJson->create()->setData($result);
//                }
//            }
//            $result = ['error' => true,'success' => false,'message'=>__('Something Went Wrong.')];
//            return $this->resultJson->create()->setData($result);
//        } else {
//            $result = ['error' => true,'success' => false,'message'=>'Something Went Wrong.'];
//            return $this->resultJson->create()->setData($result);
//        }
    }

    public function verifyOTPLocally()
    {
        $customerEmail = $this->getRequest()->getParam('customerEmail');
        $resultRedirect = $this->resultRedirectFactory->create();
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $storeManager = $objectManager->get('Magento\Store\Model\StoreManagerInterface');
        $baseurl =  $storeManager->getStore(0)->getBaseUrl();
        $result = '';

        if (isset($customerEmail)) {
            $customerModel = $this->_objectManager->create('Magento\Customer\Model\Customer');
            $customerModel->setWebsiteId(1); //Here 1 means Store ID**
            $currentCustomer = $customerModel->loadByEmail($customerEmail);

            if ($currentCustomer->getData()['customer_otp'] == $this->getRequest()->getParam('otp_verify')) {
                $resultRedirect->setUrl($this->_redirect->success($baseurl . 'customer/account/login'));
                $result = ['success'=> true , 'url' =>$baseurl . 'customer/account/' , 'message'=>__('OTP verified. Thankyou for registering with us') ];
                $this->session->setCustomerDataAsLoggedIn($this->getCustomerByEmail($customerEmail));

                return $this->resultJson->create()->setData($result);
            } else {
                $url = $baseurl . 'otp_form?email=' . $currentCustomer->getEmail();
                $resultRedirect->setUrl($this->_redirect->success($url));
                $result = ['success'=> false , 'error'=> true , 'url' =>$url , 'message'=>__('OTP not verified. Please check OTP sent on your mobile phone again') ];
                return $this->resultJson->create()->setData($result);
            }
        } else {
            return $this->resultJson->create()->setData(['error' => true , 'message'=> 'customer email not found']);
        }
    }

    public function validateUserInSso($email)
    {
        $writer = new \Zend\Log\Writer\Stream(BP . '/var/log/ssotest.log');
        $logger = new \Zend\Log\Logger();
        $logger->addWriter($writer);
        $logger->info("Validate::validateInSso");

        $response = [];
        $loginid = '';
        $loginmode = '';
        if ($email) {
            $loginid = $email;
            $loginmode = 'msisdn';
        }
        $logger->info("Call SSO isRegistered API");
        if ($loginid != '' && $loginmode != '') {
            $servicekey = $this->scopeConfig->getValue('ooredoo_sso_app_settings/app_security/sso_servicekey');
            $authorization = $this->scopeConfig->getValue('ooredoo_sso_app_settings/app_security/sso_authorization');
            $apiUrl = $this->scopeConfig->getValue('ooredoo_sso_app_settings/app_security/sso_isregistered_endpoint');
            $jsonData = '{
                "loginid":"' . $loginid . '",
                "loginmode":"' . $loginmode . '",
            }';
            $logger->info("API URL == " . $apiUrl);
            $logger->info("jsonData == " . $jsonData);
            $this->curlClient->setOption(CURLOPT_HEADER, 0);
            $this->curlClient->setOption(CURLOPT_TIMEOUT, 60);
            $this->curlClient->setOption(CURLOPT_RETURNTRANSFER, true);
            $this->curlClient->addHeader("Content-Type", "application/json");
            $this->curlClient->addHeader("X-IMI-SERVICEKEY", "'.$servicekey.'");
            $this->curlClient->addHeader("Authorization", "'.$authorization.'");
            $this->curlClient->post($apiUrl, $jsonData);
            $result = $this->curlClient->getBody();
            /* $result = '{
                "status": "0",
                "msisdn": null,
                "customertype": null,
                "rateplantype": null,
                "isprepaid": false,
                "code": "32700",
                "message": "Customer already exists.",
                "infomsg": "",
                "actualmessage": null,
                "refcode": null,
                "transid": "a44de8565cb447b898881c56a4204abd",
                "time": "2022-11-13T14:25:18.038",
                "reftime": "0",
                "timetaken": "1359",
                "response": {
                "status": true,
                "userid": "395324",
                "epd": "T",
                "sfa": "F",
                "sga": "F",
                "sta": "F",
                "saa": "F"
                },
                "bgcolor": null,
                "data": null,
                "captchatid": null,
                "tokenid": null,
                "survey": null,
                "salert": null,
                "headertext": null,
                "headerimg": null,
                "unreadcount": null,
                "spinwinoffer": null,
                "isesimenable": null,
                "authtype_original": null,
                "deeplink": null,
                "deeplinktext": null
            }'; */
            $response = json_decode($result, true);
            $logger->info(print_r($response, 1));
        }

        return $response;
    }

    public function getCustomerByEmail($emailAddress)
    {
        $existingCustomer = null;
        try {
            $searchCriteria = $this->searchCriteriaBuilder
                    ->addFilter('email', $emailAddress, 'eq')
                    ->addFilter('website_id', $this->storeManager->getStore()->getWebsiteId(), 'eq')
                    ->create();
            $customersList = $this->customerRepository->getList($searchCriteria)->getItems();
            if ($customersList) {
                foreach ($customersList as $customer) {
                    $existingCustomer = $customer;
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('ValidateOtp::getCustomerByEmail Error message', ['exception' => $e]);
        }

        return $existingCustomer;
    }

    public function getCustomerByMobileNumber($mobileNumber)
    {
        $existingCustomer = null;
        try {
            $searchCriteria = $this->searchCriteriaBuilder
                    ->addFilter('mobile_number', $mobileNumber, 'eq')
                    ->addFilter('website_id', $this->storeManager->getStore()->getWebsiteId(), 'eq')
                    ->create();
            $customersList = $this->customerRepository->getList($searchCriteria)->getItems();
            if ($customersList) {
                foreach ($customersList as $customer) {
                    $existingCustomer = $customer;
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('ValidateOtp::getCustomerByMobileNumber Error message', ['exception' => $e]);
        }

        return $existingCustomer;
    }

    public function getCustomerBySecondaryMobileNumber($mobileNumber)
    {
        $existingCustomer = null;
        try {
            $searchCriteria = $this->searchCriteriaBuilder
                    ->addFilter('secondary_mobile_number', $mobileNumber, 'eq')
                    ->addFilter('website_id', $this->storeManager->getStore()->getWebsiteId(), 'eq')
                    ->create();
            $customersList = $this->customerRepository->getList($searchCriteria)->getItems();
            if ($customersList) {
                foreach ($customersList as $customer) {
                    $existingCustomer = $customer;
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('ValidateOtp::getCustomerBySecondaryMobileNumber Error message', ['exception' => $e]);
        }

        return $existingCustomer;
    }

    public function createNewCustomer($email, $countryCode)
    {
        $newCustomer = null;
        $customerData = $this->getUserDetailsInSso($email, $countryCode);
        if (is_array($customerData) && !empty($customerData)) {
            if (is_numeric($email)) {
                if (trim($customerData['emailaddress']) != '') {
                    $newCustomer = $this->getCustomerByEmail($customerData['emailaddress']);
                    if ($newCustomer && $newCustomer->getId()) {
                        $updatedCustomer = $this->customerModelFactory->create()->loadByEmail($customerData['emailaddress']);
                        $updatedCustomer->setFirstname($customerData['firstname']);
                        $updatedCustomer->setLastname($customerData['lastname']);
                        $customerDataModel = $updatedCustomer->getDataModel();
                        $customerDataModel->setCustomAttribute('country_code', $customerData['country_code']);
                        $customerDataModel->setCustomAttribute('mobile_number', $customerData['mobile_number']);
                        $updatedCustomer->updateData($customerDataModel);
                        $updatedCustomer->save();
                        return $newCustomer;
                    }
                }
            }
            try {
                $password = $this->generateTransactionId(15);
                $customer = $this->customerModelFactory->create();
                $customer->setWebsiteId($this->storeManager->getStore()->getWebsiteId());
                $customer->setEmail($customerData['emailaddress']);
                $customer->setFirstname($customerData['firstname']);
                $customer->setLastname($customerData['lastname']);
                $customer->setPassword($password);
                $customerDataModel = $customer->getDataModel();
                $customerDataModel->setCustomAttribute('country_code', $customerData['country_code']);
                $customerDataModel->setCustomAttribute('mobile_number', $customerData['mobile_number']);
                $customer->updateData($customerDataModel);
                $customer->save();
                $newCustomer = $this->customerRepository->getById($customer->getId());
            } catch (\Exception $e) {
                $this->logger->critical('ValidateOtp::createNewCustomer Error message', ['exception' => $e]);
            }
        }

        return $newCustomer;
    }

    public function getUserDetailsInSso($email, $countryCode)
    {
        $writer = new \Zend\Log\Writer\Stream(BP . '/var/log/ssotest.log');
        $logger = new \Zend\Log\Logger();
        $logger->addWriter($writer);
        $logger->info("Validate::getUserDetailsInSso");

        $userDetails = [];
        $loginid = '';
        $loginmode = '';
        if ($email && is_numeric($email)) {
            $loginid = $email;
            $loginmode = 'msisdn';
        }
        $servicekey = $this->scopeConfig->getValue('ooredoo_sso_app_settings/app_security/sso_servicekey');
        $authorization = $this->scopeConfig->getValue('ooredoo_sso_app_settings/app_security/sso_authorization');
        $apiUrl = $this->scopeConfig->getValue('ooredoo_sso_app_settings/app_security/sso_userdetails_endpoint');
        $jsonData = '{
            "' . $loginmode . '":"' . $loginid . '"
        }';
        $logger->info("API URL == " . $apiUrl);
        $logger->info("jsonData == " . $jsonData);
        $this->curlClient->setOption(CURLOPT_HEADER, 0);
        $this->curlClient->setOption(CURLOPT_TIMEOUT, 60);
        $this->curlClient->setOption(CURLOPT_RETURNTRANSFER, true);
        $this->curlClient->addHeader("Content-Type", "application/json");
        $this->curlClient->addHeader("X-IMI-SERVICEKEY", "'.$servicekey.'");
        $this->curlClient->addHeader("Authorization", "'.$authorization.'");
        $this->curlClient->post($apiUrl, $jsonData);
        $result = $this->curlClient->getBody();
        /* $result = '{
            "status": "0",
            "msisdn": null,
            "customertype": null,
            "rateplantype": null,
            "isprepaid": false,
            "code": "32600",
            "message": "User details retrieved successfully",
            "infomsg": "",
            "actualmessage": null,
            "refcode": null,
            "transid": "1ea8ddb728cd42d68de19ff6a19108e0",
            "time": "2022-05-12T07:50:02.140",
            "reftime": "0",
            "timetaken": "0",
            "response": {
                "userid": "896838",
                "loginid": "asdftest@mailinator.com",
                "msisdn": "96565116925",
                "username": "",
                "firstname": "test",
                "lastname": "",
                "email": "asdftest@mailinator.com",
                "profileid": "",
                "profilepic":
                "https://premobapp.ooredoo.com.kw/Content/Images/Usermeta/profile.png",
                "nickname": "Digitral Ltd",
                "dob": "",
                "gender": " ",
                "isfacebookconnected": "F",
                "fbimage": "",
                "isappleconnected": "F",
                "appleimage": "",
                "isgmailconnected": "F",
                "gmailimage": ""
            },
            "bgcolor": null,
            "data": null,
            "captchatid": null,
            "tokenid": null,
            "survey": null,
            "salert": null,
            "headertext": null,
            "headerimg": null,
            "unreadcount": null,
            "spinwinoffer": null,
            "isesimenable": null,
            "authtype_original": null,
            "deeplink": null,
            "deeplinktext": null
        }'; */
        $response = json_decode($result, true);
        $logger->info(print_r($response, 1));
        if (is_array($response) && isset($response['code']) && $response['code'] == 32600) {
            $userDetails['emailaddress'] = $response['response']['email'];
            $userDetails['firstname'] = $response['response']['firstname'];
            $userDetails['lastname'] = $response['response']['lastname'];
            if (trim($userDetails['lastname'] == '')) {
                $userDetails['lastname'] = $response['response']['firstname'];
            }
            $msisdn = $response['response']['msisdn'];
            $countryCode = '965';
            if (strlen($msisdn) == 11) {
                $countryCode = substr($msisdn, 0, 3);
                $msisdn = substr($msisdn, 3);
            }
            $userDetails['mobile_number'] = $msisdn;
            $userDetails['country_code'] = $countryCode;
        }

        return $userDetails;
    }

    private function generateTransactionId($length = 64)
    {
        $keyspace = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        if ($length < 1) {
            return '';
        }
        $pieces = [];
        $max = mb_strlen($keyspace, '8bit') - 1;
        for ($i = 0; $i < $length; ++$i) {
            $pieces[] = $keyspace[random_int(0, $max)];
        }

        return implode('', $pieces);
    }

    /**
     * Retrieve success message manager message
     *
     * @return MessageInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    private function getMessageManagerSuccessMessage(): MessageInterface
    {
        if ($this->addressHelper->isVatValidationEnabled()) {
            if ($this->addressHelper->getTaxCalculationAddressType() == Address::TYPE_SHIPPING) {
                $identifier = 'customerVatShippingAddressSuccessMessage';
            } else {
                $identifier = 'customerVatBillingAddressSuccessMessage';
            }

            $message = $this->messageManager
                ->createMessage(MessageInterface::TYPE_SUCCESS, $identifier)
                ->setData(
                    [
                        'url' => $this->urlModel->getUrl('customer/address/edit'),
                    ]
                );
        } else {
            $message = $this->messageManager
                ->createMessage(MessageInterface::TYPE_SUCCESS)
                ->setText(
                    __('Thank you for registering with %1.', $this->storeManager->getStore()->getFrontendName())
                );
        }

        return $message;
    }
}
