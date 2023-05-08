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
namespace Webkul\Otp\Helper;

use Magento\Framework\App\Helper\AbstractHelper;

/**
 * Otp data helper
 */
class Data extends AbstractHelper
{
    const XML_PATH_MODULE_ENABLE = 'otp/enable/otp_enable';
    const XML_PATH_ONESTEPCHECKOUT_ENABLE = 'opc/general_settings/active';
    const XML_PATH_MODULE_ENABLE_REGISTRATION = 'otp/enable/otp_enable_registration';
    const XML_PATH_REGISTRATION_EMAIL = 'otp/emailsettings/otp_notification';
    const XML_PATH_MODULE_ENABLE_CHECKOUT = 'otp/enable/otp_enable_checkout';
    const XML_PATH_ALLOWED_PAYMENT_METHODS = 'otp/enable/allowed_payment_methods';
    const XML_PATH_CHECKOUT_EMAIL = 'otp/emailsettings/otp_checkout_notification';

    const SMS_MESSAGE = 'otp/smsapisettings/message';
    const SENDER_NAME = 'otp/smsapisettings/sender_name';
    const OTP_EXPIRY = 'otp/enable/expiry';

    const SMS_API_URL = 'sms_settings/sms_settings/api_url';
    const SMS_USERNAME = 'sms_settings/sms_settings/username';
    const SMS_PASSWORD = 'sms_settings/sms_settings/password';
    const SMS_CHANNEL = 'sms_settings/sms_settings/channel';
    const SMS_ORIGINATOR = 'sms_settings/sms_settings/originator';

    /**
     * @var \Webkul\BookingSmsNotification\Encryption\EncryptorInterface
     */
    private $enc;

    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var  \Magento\Framework\App\Config\ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var \Magento\Payment\Helper\Data
     */
    private $paymentHelper;
    private $logger;

    /**
     * @param \Magento\Payment\Helper\Data $paymentHelper
     * @param \Magento\Framework\Encryption\EncryptorInterface $enc
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Magento\Framework\Filesystem\Driver\Http $driver
     */
    public function __construct(
        \Magento\Payment\Helper\Data $paymentHelper,
        \Magento\Framework\Encryption\EncryptorInterface $enc,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Framework\Filesystem\Driver\Http $driver,
        \Psr\Log\LoggerInterface $logger
    ) {
        $this->storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;
        $this->paymentHelper = $paymentHelper;
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->driver = $driver;
        $this->customerSession = $customerSession;
        $this->enc = $enc;
        $this->logger = $logger;
    }

    /**
     * Return store configuration value.
     *
     * @param string $path
     * @param int    $storeId
     * @return mixed
     */
    public function getConfigValue($path, $storeId)
    {
        return $this->scopeConfig->getValue(
            $path,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param none
     * @return array
     */
    public function getPaymentMethods()
    {
        return $this->paymentHelper->getPaymentMethods();
    }

    /**
     * Return template id.
     *
     * @return string
     */
    public function getTemplateId($xmlPath)
    {
        return $this->getConfigValue($xmlPath, $this->getStore()->getStoreId());
    }

    /**
     * function to return status of Module
     * @return bool
     */
    public function isModuleEnable()
    {
        return $this->getConfigValue(self::XML_PATH_MODULE_ENABLE, $this->getStore()->getStoreId());
    }

    /**
     * function to return status of OneStepCheckout
     * @return bool
     */
    public function isOneStepCheckoutEnable()
    {
        return $this->getConfigValue(self::XML_PATH_ONESTEPCHECKOUT_ENABLE, $this->getStore()->getStoreId());
    }

    /**
     * function to return status of otp validation at Registration
     * @return bool
     */
    public function isEnableAtRegistration()
    {
        return $this->getConfigValue(self::XML_PATH_MODULE_ENABLE_REGISTRATION, $this->getStore()->getStoreId());
    }

    /**
     * function to return status of otp validation at checkout
     * @return bool
     */
    public function isEnableAtCheckout()
    {
        return $this->getConfigValue(self::XML_PATH_MODULE_ENABLE_CHECKOUT, $this->getStore()->getStoreId());
    }

    /**
     * function to get allowed payment methods from Configuration
     * @return string
     */
    public function getAllowedPaymentMethods()
    {
        return $this->getConfigValue(self::XML_PATH_ALLOWED_PAYMENT_METHODS, $this->getStore()->getStoreId());
    }

    /**
     * Return store.
     * @return object
     */
    public function getStore()
    {
        return $this->storeManager->getStore();
    }

    /**
     * Get callAPI
     *
     * @param  string $url
     */
    public function callAPI()
    {
        // $response = file_get_contents('https://restcountries.eu/rest/v2/all');
        $url = 'https://restcountries.eu/rest/v2/all';
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, false);
        $response = curl_exec($curl);
        curl_close($curl);
        $data = json_decode($response, true);

        return $data;
    }

    /**
     * Get getCallingCodesFromRegion
     *
     * @param  string $region
     */
    public function getCallingCodesFromRegion($region)
    {
        // $response = file_get_contents('https://restcountries.eu/rest/v2/alpha/'.$region);
        $url = 'https://restcountries.eu/rest/v2/alpha/' . $region;
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, false);
        $response = curl_exec($curl);
        curl_close($curl);
        $data = json_decode($response, true);
        return '+' . $data['callingCodes'][0];
    }

    /**
     * Send notification message
     *
     * @param string $reciver
     * @param string $message
     * @return void
     */
    public function sendMessage($reciver, $message = null)
    {
        $this->logger->info("enter in function.");
        $step = 1;
        $result = ['error_msg' => '', 'error' => false, 'success' => true, 'response' => '', 'step' => $step];
        try {
            $this->logger->info("enter in try.");
            $step = 2;
            $sms_api_url = $this->scopeConfig->getValue(self::SMS_API_URL, $this->storeScope);
            $username = $this->scopeConfig->getValue('api_settings/general_settings/username', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
            $password = $this->scopeConfig->getValue('api_settings/general_settings/password', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
            $channel = $this->scopeConfig->getValue(self::SMS_CHANNEL, $this->storeScope);
            $originator = $this->scopeConfig->getValue(self::SMS_ORIGINATOR, $this->storeScope);
            $sender_name = $this->scopeConfig->getValue(self::SENDER_NAME, $this->storeScope);
            if (empty($message)) {
                $message = $this->scopeConfig->getValue(self::SMS_MESSAGE, $this->storeScope);
            }
            $this->logger->info("Get config data.");
            $step = 3;
            $xml_post_string = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
            <soap:Header xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
                <wataniya:auth xmlns:wataniya="http://osb.wataniya.com">
                    <username>' . $username . '</username>
                    <password>' . $password . '</password>
                </wataniya:auth>
            </soap:Header>
            <soapenv:Body>
                <unif:UnifySendSMSRequest xmlns:unif="http://www.ooredoo.com.kw/UnifySendSMS">
                    <unif:Msisdn>' . $reciver . '</unif:Msisdn>
                    <unif:Originator>' . $originator . '</unif:Originator>
                    <unif:Message>' . $message . '</unif:Message>
                    <unif:Channel>' . $channel . '</unif:Channel>
                    <unif:SecondaryOriginator>Fasttelco</unif:SecondaryOriginator>
                    <unif:RequestMetas>
                        <unif:Meta>
                            <unif:key/>
                            <unif:value/>
                        </unif:Meta>
                    </unif:RequestMetas>
                </unif:UnifySendSMSRequest>
            </soapenv:Body>
        </soapenv:Envelope>';
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $sms_api_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $xml_post_string,
                CURLOPT_HTTPHEADER => array(
                    "cache-control: no-cache",
                    "content-type: text/xml",
                ),
            ));
            $this->logger->info('SMS API xml reqest: ' . $xml_post_string);
            $error_msg = '';
            $response = curl_exec($curl);
            $this->logger->info('SMS API xml response: ' . $response);
            $err = curl_error($curl);
            if (curl_errno($curl)) {
                $error_msg = curl_error($curl);
                $this->logger->info("Curl Error.");
                $this->logger->info($error_msg);
                $step = 6;
            }

            curl_close($curl);
            $this->logger->info("Curl Close.");
            $step = 7;
            if ($error_msg == '') {
                $p = xml_parser_create();
                xml_parse_into_struct($p, $response, $vals, $index);
                xml_parser_free($p);

                if (isset($vals['5']['value'])) {

                    $this->logger->info("Success API CALL");
                    $step = 10;
                    $result = ['error_msg' => $error_msg, 'error' => false, 'success' => true, 'response' => $response, 'step' => $step];
                    $this->logger->info(print_r($result, true));
                } else {
                    $error_msg = $vals['4']['value'];
                    $step = 10;
                    $result = ['error_msg' => $error_msg, 'error' => true, 'success' => false, 'response' => $response, 'step' => $step];
                    $this->logger->info(print_r($result, true));
                    $this->logger->info("after error");
                    $step = 9;
                }

            } else {
                $this->logger->info($error_msg);
                $this->logger->info("Curl Error");
                $step = 13;
                $result = ['error_msg' => $error_msg, 'error' => false, 'success' => true, 'response' => '', 'step' => $step];
                $this->logger->info(print_r($result, true));
            }

        } catch (\Exception $e) {
            $this->logger->info("error in API call");
            $step = 11;
            $this->logger->info($e->getMessage());
            $result = ['error_msg' => $e->getMessage(), 'error' => true, 'success' => false, 'message' => $e->getMessage(), 'response' => '', 'step' => $step];
        }
        $this->logger->info("return results");
        $step = 12;
        return $result;

    }

    /**
     * Otp Config Message
     *
     * @return string
     */
    public function getSMSConfigMessage()
    {
        return $this->scopeConfig->getValue(self::SMS_MESSAGE, $this->storeScope);
    }

    /**
     * function to get otp expiry time.
     *
     * @return boolean
     */
    public function otpExpiry()
    {
        return $this->getConfigValue(self::OTP_EXPIRY, $this->getStore()->getStoreId());
    }

    /**
     * function to determine guest user
     *
     * @return boolean
     */
    public function isGuestCheckout()
    {
        return $this->customerSession->isLoggedIn();
    }
}
