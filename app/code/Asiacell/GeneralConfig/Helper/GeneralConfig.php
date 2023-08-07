<?php
/**
 * @category   Asiacell
 * @package    Asiacell_GeneralConfig
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\GeneralConfig\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Customer\Model\Session;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\Locale\Resolver;

/**
 * General Configuration Helper
 */
class GeneralConfig extends AbstractHelper
{
    const GENERATED_TOKEN = 'asiacell_general_configuration/token_configuration/token';
    const MERCHANT_API_KEY = 'asiacell_general_configuration/general_configuration/merchant_api_key';
    const CHANNEL_ID = 'asiacell_general_configuration/general_configuration/channel_id';
    const ENVIRONMENT_MODE = 'asiacell_general_configuration/general_configuration/environment';
    const PRODUCTION_URL = 'asiacell_general_configuration/general_configuration/production_url';
    const SANDBOX_URL = 'asiacell_general_configuration/general_configuration/sandbox_url';

    /**
     * @var WriterInterface
     */
    protected $_configWriter;

    /**
     * @var TypeListInterface
     */
    protected $_cacheTypeList;

    /**
     * @var Session
     */
    protected $_customerSession;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @var Resolver
     */
    protected $_resolver;

    /**
     * @param Context $context,
     * @param WriterInterface $configWriter
     * @param TypeListInterface $cacheTypeList
     * @param Session $customerSession
     * @param SimPurchaseData $simPurchaseHelperData
     * @param Resolver $resolver
     */
    public function __construct(
        Context $context,
        WriterInterface $configWriter,
        TypeListInterface $cacheTypeList,
        Session $customerSession,
        SimPurchaseData $simPurchaseHelperData,
        Resolver $resolver
    ) {
        $this->_configWriter = $configWriter;
        $this->_cacheTypeList = $cacheTypeList;
        $this->_customerSession = $customerSession;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_resolver = $resolver;
        parent::__construct($context);
    }

     /**
     * Return generated token
     * 
     * @return string
     */
    public function getGeneratedToken()
    {
        $generatedToken = $this->scopeConfig->getValue(self::GENERATED_TOKEN, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $generatedToken;
    }

    /**
     * Return merchant api key
     * 
     * @return string
     */
    public function getMerchantApiKey()
    {
        $merchantApiKey = $this->scopeConfig->getValue(self::MERCHANT_API_KEY, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $merchantApiKey;
    }

    /**
     * Return channel id
     * 
     * @return string
     */
    public function getChannelId()
    {
        $channelId = $this->scopeConfig->getValue(self::CHANNEL_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $channelId;
    }

    /**
     * Return host url according to environment
     * 
     * @return string
     */
    public function getHostURL()
    {
        $environment = $this->scopeConfig->getValue(self::ENVIRONMENT_MODE, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        if ($environment === 'production') {
            return $this->scopeConfig->getValue(self::PRODUCTION_URL, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        } elseif ($environment === 'sandbox') {
            return $this->scopeConfig->getValue(self::SANDBOX_URL, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        } else {
            return $this->scopeConfig->getValue(self::SANDBOX_URL, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        }
    }

    /**
     * Set generated token to system configuration and flushed the required cache
     * 
     * @param $value = '1'
     */
    public function setDataToSystemConfiguration($value) {
        $this->_configWriter->save(self::GENERATED_TOKEN, $value, $scope = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeId = 0);
        $types = array('config');
        foreach ($types as $type) {
            $this->_cacheTypeList->cleanType($type);
        }
        return;
    }

    /**
     * Return the device type
     * 
     * @return string
     */
    public function getDeviceType()
    {
        // Platform check  
        $isWin = is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "windows"));
        $isLinux = is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "linux"));
        $isAndroid = is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "android")); 
        $isIPhone = is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "iphone")); 
        $isIPad = is_numeric(strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "ipad")); 
        $isIOS = $isIPhone || $isIPad;

        if ($isIOS) { 
            return 'iOS'; 
        } elseif($isAndroid) { 
            return 'ANDROID'; 
        } elseif ($isWin) { 
            return  'WINDOWS'; 
        } elseif ($isLinux) {
            return  'LINUX';
        } else {
            return 'OTHER DEVICE';
        }
    }

    /**
     * Get customer phone number
     * 
     */
    public function getCustomerNumber()
    {
        $msisdn = '';
        if ($this->_customerSession->isLoggedIn()) {
            $customer = $this->_customerSession->getCustomer();
            $msisdn = $customer->getMobileNumber();
            if (strlen($msisdn) <= 7) {
                $msisdn = $msisdn.'000';
            }

            $customerData = $this->_customerSession->getCustomer()->getData();
            $customerCountryCode = "";
            if (isset($customerData['country_code'])) {
                $customerCountryCode = $customerData['country_code'];
            } else {
                $customerCountryCode = '964';
            }

            if (strlen($msisdn) <= 10) {
                $msisdn = $customerCountryCode.$msisdn;
            }
        } else {
            $msisdn = '9647702119995';
        }
        return $msisdn;
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/generateToken.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Token Authentication Data => ' . print_r($data, true));
    }

    public function callAPIRequest($apiurl, $api_request = '')
    {
        $token = $this->getGeneratedToken();
        $merchantApiKey = $this->getMerchantApiKey();
        $authToken = "Bearer ".$token;
        
        $curl = curl_init();
        curl_setopt_array($curl, array(
        CURLOPT_URL => $apiurl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $api_request,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json; charset=utf-8',
            'x-apikey: '.$merchantApiKey,
            'Authorization: '.$authToken
          ),
        ));
        
        return $response = curl_exec($curl);
    }

    /**
     * Return language code
     */
    public function getLanguageCode()
    {
        $currentLocaleCode = $this->_resolver->getLocale();
        if ($currentLocaleCode === 'en_US') {
            return "en";
        } else if ($languageCode === 'ar_SA') {
            return "ar";
        } else if ($languageCode === 'ar_KW') {
            return "ku";
        } else {
            return 'Other';
        }
        return $languageCode;
    }
}
