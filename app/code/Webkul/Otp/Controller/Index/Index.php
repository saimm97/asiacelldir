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

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Webkul\Otp\Api\Data\OtpInterface;
use Webkul\Otp\Api\OtpRepositoryInterface;

class Index extends Action
{
    const XML_PATH_OTP_EMAIL = 'otp/emailsettings/otp_notification';
    const XML_PATH_OTP_EMAIL_CHECKOUT = 'otp/emailsettings/otp_checkout_notification';

    /**
     * \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     */
    private $formKeyValidator;

    /**
     * Magento\Framework\App\Config\ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * \Magento\Store\Model\StoreManagerInterface
     */
    private $storeManager;

    /**
     * \Magento\Framework\Mail\Template\TransportBuilder
     */
    private $transportBuilder;

    /**
     * \Magento\Framework\Translate\Inline\StateInterface
     */
    private $inlineTranslation;

    /**
     * \Magento\Framework\Controller\Result\JsonFactory
     */
    private $resultJson;

    /**
     * OtpRepositoryInterface
     */
    private $otpRepositoryInterface;

    /**
     * OtpInterface
     */
    private $otpInterface;

    /**
     * OtpInterface
     */
    protected $helper;

    private $customerRepository;

    private $customers;

    /**
     * @param \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation
     * @param \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder
     * @param \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Framework\Controller\Result\JsonFactory $resultJson
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Customer\Model\CustomerFactory $customerFactory
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Webkul\Otp\Helper\Data $helper
     * @param OtpRepositoryInterface $otpRepositoryInterface
     * @param OtpInterface $otpInterface
     * @param Context $context
     */
    public function __construct(
        \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation,
        \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Framework\Controller\Result\JsonFactory $resultJson,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Customer\Model\CustomerFactory $customerFactory,
        \Magento\Customer\Model\Session $customerSession,
        \Webkul\Otp\Helper\Data $helper,
        OtpRepositoryInterface $otpRepositoryInterface,
        OtpInterface $otpInterface,
        Context $context
    ) {
        $this->inlineTranslation = $inlineTranslation;
        $this->transportBuilder = $transportBuilder;
        $this->formKeyValidator = $formKeyValidator;
        $this->scopeConfig = $scopeConfig;
        $this->resultJson = $resultJson;
        $this->storeManager = $storeManager;
        $this->customerFactory = $customerFactory;
        $this->customerSession = $customerSession;
        $this->helper = $helper;
        $this->otpRepositoryInterface = $otpRepositoryInterface;
        $this->otpInterface = $otpInterface;
        parent::__construct($context);
    }

    /**
     * Function execute for Controller
     *
     * @return Json result
     */
    public function execute()
    {
        try {
            if ($this->formKeyValidator->validate($this->getRequest())) {
                $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;
                $data = $this->getRequest()->getParams();
                $message = '';

                if (isset($data['mobile']) && !empty($data['mobile'])) {
                    $customerEmail = $this->getRequest()->getParam('customerEmail');
                    if (isset($customerEmail)) {
                        $customerModel = $this->_objectManager->create('Magento\Customer\Model\Customer');
                        $customerModel->setWebsiteId(1); //Here 1 means Store ID**
                        $currentCustomer = $customerModel->loadByEmail($customerEmail);
                    }

                    if ($this->getRequest()->getParam('resend') == 1) {
                        $password = $currentCustomer->getData()['customer_otp'];
                    } else {
                        $password = rand(1000, 9999);
                    }

                    $mobile = $data['mobile'];
                    if (isset($data['country_code']) && !empty($data['country_code'])) {
                        $callingCode = $data['country_code'];
                        $mobile = $callingCode . $mobile;
                    }
                    $collection = $this->otpRepositoryInterface->getByEmail($mobile);
                    if (isset($currentCustomer)) {
                        $currentCustomer->setCustomerOtp($password);
                        $customerModel->save($currentCustomer);
                        $result = ['error'=> false, 'success'=> true, 'message' => __('OTP saved in Database')];
                    } else {
                        $result = ['error'=> true, 'success'=> false, 'message' => __("Customer hasn't registered. Please Register first")];
                    }

                    if (is_array($collection->getData())) {
                        $collection->setEmail($mobile);
                        $collection->setOtp($password);
                        $collection->save($collection);
                    } else {
                        $this->otpInterface->setEmail($mobile);
                        $this->otpInterface->setOtp($password);
                        $this->otpRepositoryInterface->save($this->otpInterface);
                    }
//                    $results = $this->sendOTPToPhone($mobile, $password);
                    return $this->resultJson->create()->setData($result);
//                    return $this->resultJson->create()->setData(['error'=>false,'success'=> true, 'message'=>$message]);

                    $msg = 'mobile number';
                    if ($results['error_msg'] == '') {
                        if (isset($data['resend']) && $data['resend'] == 1) {
                            $message = __("Otp has been sent again. Please Enter the Otp.");
                        } else {
                            $message = __("Enter the OTP received on your " . $msg);
                        }
                    } else {
                        $message =  $results['error_msg'];
                    }
                    $rresult = ['error' => $results['error'],'success' => $results['success'],'message'=>$message, 'response' => $results['response'], 'step'=>$results['step']];
                } else {
                    $rresult = ['error' => true,'success' => false,'message'=>__("Enter a valid mobile number to continue"), 'errorCode'=>"exception" , 'step'=>'error2'];
                }
                return $this->resultJson->create()->setData($rresult);
            } else {
                $this->messageManager->addError(__("Something went wrong. Please try again later"));
                $result = ['error' => true,'success' => false,'message'=>__("Something went wrong. Please try again later"), 'errorCode'=>"exception", 'step'=>'error1' ];
                return $this->resultJson->create()->setData($result);
            }
        } catch (\Exception $e) {
            $this->messageManager->addError($e->getMessage());
            $result = ['error' => true,'success' => false,'message'=>$e->getMessage(), 'response'=>'', 'step'=>'cache3'];
            return $this->resultJson->create()->setData($result);
        }
    }

    /**
     * Function to send One time password on Mobile
     *
     * @param string $mobile
     *
     * @param integer $password
     *
     * @return Json result
     */
    public function sendOTPToPhone($mobile, $password)
    {
        try {
            $reciever = $mobile;
            $message = $this->helper->getSMSConfigMessage();
            if (!empty($message)) {
                $message = str_replace('{otp}', $password, $message);
                $result = $this->helper->sendMessage($reciever, $message);
                return $result;
            }
        } catch (\Exception $e) {
            $result = ['error_msg'=> $e->getMessage() ,'error' => true,'success' => false,'message'=>$e->getMessage(), 'response'=>'', 'step'=>'cache2'];
            return $result;
        }
    }

    /**
     * Function to check for checkout process
     *
     * @return bool
     */
    private function isCheckout()
    {
        return $this->getRequest()->getParam('checkout');
    }

    /**
     * [generateTemplate description].
     *
     * @param Mixed $emailTemplateVariables
     *
     * @param Mixed $senderInfo
     *
     * @param Mixed $receiverInfo
     */
    private function generateTemplate($emailTemplateVariables, $senderInfo, $receiverInfo)
    {
        $template = $this->transportBuilder
            ->setTemplateIdentifier($this->template)
            ->setTemplateOptions(
                [
                    'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                    'store' => $this->storeManager->getStore()->getId(),
                ]
            )
            ->setTemplateVars($emailTemplateVariables)
            ->setFrom($senderInfo)
            ->addTo($receiverInfo['email'], $receiverInfo['name']);
        return $this;
    }

    /**
     * Return template id.
     *
     * @param string path
     *
     * @return mixed
     */
    private function getTemplateId($xmlPath)
    {
        return $this->getConfigValue($xmlPath, $this->getStore()->getStoreId());
    }

    /**
     * Return store configuration value.
     *
     * @param string $path
     *
     * @param int $storeId
     *
     * @return mixed
     */
    private function getConfigValue($path, $storeId)
    {
        return $this->scopeConfig->getValue(
            $path,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Function to check if an already exists with email provided by customer
     *
     * @param string $email email
     *
     * @return bool
     */
    private function checkExistingAccount($email)
    {
        $accountExists = $this->customerFactory->create()->getCollection()
            ->addFieldToFilter('email', ['eq'=>$email])
            ->getSize();
        if ($accountExists > 0) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Return store.
     *
     * @return object
     */
    private function getStore()
    {
        return $this->storeManager->getStore();
    }
}
