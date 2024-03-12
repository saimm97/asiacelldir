<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Customer\Model\Session;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Message\ManagerInterface;
use Magento\Sales\Model\OrderFactory;

/**
 * SimPurchaseData class
 */
class SimPurchaseData extends \Magento\Framework\App\Helper\AbstractHelper
{
    const SIM_PURCHASE_CATEGORY_ID = 'discovery_api/general/sim_category_id';

    // Serach Available Numbers Configuration
    const SEARCH_AVAILABLE_NUMBER_API_URL = 'discovery_api/search_available_numbers_settings/api_url';
    const SEARCH_AVAILABLE_NUMBER_ACTION = 'discovery_api/search_available_numbers_settings/action';
    const SEARCH_AVAILABLE_NUMBER_PAGE = 'discovery_api/search_available_numbers_settings/page';
    const SEARCH_AVAILABLE_NUMBER_LIMIT = 'discovery_api/search_available_numbers_settings/limit';
    const SEARCH_AVAILABLE_NUMBER_CHANNEL_ID = 'discovery_api/search_available_numbers_settings/channel_id';

    // Chargin Fee Configuration
    const SEARCH_NUMBER_CHARGING_FEE_API_URL = 'discovery_api/search_available_numbers_settings/charging_fee_api_url';
    const SEARCH_NUMBER_CHARGING_FEE_OPERATION_NAME = 'discovery_api/search_available_numbers_settings/operation_name';
    const SEARCH_NUMBER_CHARGING_FEE_PRODUCT_ID = 'discovery_api/search_available_numbers_settings/product_id';
    const SEARCH_NUMBER_CHARGING_FEE_REGULAR_CLASS_IDS = 'discovery_api/search_available_numbers_settings/sim_class_ids_of_regular_class';
    const SEARCH_NUMBER_CHARGING_FEE_CHANNEL_ID_FOR_REGULAR_CLASS = 'discovery_api/search_available_numbers_settings/ch_channel_id_of_regular_class';
    const SEARCH_NUMBER_CHARGING_FEE_CHANNEL_ID = 'discovery_api/search_available_numbers_settings/ch_channel_id';

    // Lock-UnLock Configuration
    const NUMBER_LOCK_UNLOCK_API_URL = 'discovery_api/lock_unlock_number_settings/api_url';
    const NUMBER_LOCK_ACTION = 'discovery_api/lock_unlock_number_settings/lock_action';
    const NUMBER_UNLOCK_ACTION = 'discovery_api/lock_unlock_number_settings/unlock_action';
    const NUMBER_LOCK_UNLOCK_CHANNEL_ID = 'discovery_api/lock_unlock_number_settings/channel_id';
    const NUMBER_UNLOCK_TIME_ALLOCATION = 'discovery_api/lock_unlock_number_settings/time_allocation';
    const SIM_NUMBER_PRODUCT_IDS = 'discovery_api/lock_unlock_number_settings/sim_product_ids';

    // Number Reservation Configuration
    const NUMBER_RESERVATION_API_URL = 'discovery_api/reserve_number_settings/api_url';
    const NUMBER_RESERVATION_OPERATION_NAME = 'discovery_api/reserve_number_settings/operation_name';
    const NUMBER_RESERVATION_PRODUCT_ID = 'discovery_api/reserve_number_settings/product_id';
    const NUMBER_RESERVATION_CHANNEL_ID = 'discovery_api/reserve_number_settings/channel_id';
    const NUMBER_RESERVATION_ORIGIN_NODE_TYPE = 'discovery_api/reserve_number_settings/origin_node_type';
    const SIM_PURCHASE_RESERVATION_FEE = 'discovery_api/reserve_number_settings/sim_reservation_fee';
    const FAILED_RESERVATION_CHECK_TIME = 'discovery_api/reserve_number_settings/time_allocation';
    const LIMIT_FOR_FAILED_RESERVATION_CRON = 'discovery_api/reserve_number_settings/limit_for_failed_reservation_cron';

    // Failed Reservation Email Template
    const LIMIT_FOR_FAILED_RESERVATION_EMAIL_CRON = 'asiacell_email_reports/email_configuration/limit_for_failed_reservation_email_cron';
  
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
    * @var PriceCurrencyInterface
    */
    private $priceCurrency;

    /**
     * @var Session
     */
    protected $_customerSession;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var ManagerInterface
     */
    protected $_messageManager;

    /**
     * @var OrderFactory
     */
    protected $_orderFactory;

    /**
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param PriceCurrencyInterface $priceCurrency
     * @param Session $customerSession
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param ManagerInterface $messageManager
     * @param OrderFactory $orderFactory
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        PriceCurrencyInterface $priceCurrency,
        Session $customerSession,
        GeneralConfig $generalConfigHelper,
        Json $json,
        ManagerInterface $messageManager,
        OrderFactory $orderFactory
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->priceCurrency = $priceCurrency;
        $this->_customerSession = $customerSession;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_messageManager = $messageManager;
        $this->_orderFactory = $orderFactory;
        parent::__construct($context);
    }     
    
    /**
     * Return sim purchase category id
     * 
     * @return null|number
     */
    public function getSPCatId()
    {
        return $this->scopeConfig->getValue(
            self::SIM_PURCHASE_CATEGORY_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return action for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberAction()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_ACTION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return page for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberPage()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_PAGE,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return limit for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberLimit()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_LIMIT,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return channel id for search available number api url
     * 
     * @return string
     */
    public function getSearchAvailableNumberChannelId()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_AVAILABLE_NUMBER_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return chargin fee api url
     * 
     * @return string
     */
    public function getSearchNumberChargingFeeApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_NUMBER_CHARGING_FEE_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return chargin fee api operation name
     * 
     * @return string
     */
    public function getSearchNumberChargingFeeOperationName()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_NUMBER_CHARGING_FEE_OPERATION_NAME,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return chargin fee api product id
     * 
     * @return number
     */
    public function getSearchNumberChargingFeeProductId()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_NUMBER_CHARGING_FEE_PRODUCT_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return chargin fee api channel id
     * 
     * @return number
     */
    public function getSearchNumberChargingFeeChannelId()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_NUMBER_CHARGING_FEE_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }
    
    /**
     * Return comma separated sim class ids of regular class
     * 
     * @return string
     */
    public function getChargingFeeRegularClassSimIds()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_NUMBER_CHARGING_FEE_REGULAR_CLASS_IDS,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return chargin fee api channel id for regular class
     * 
     * @return number
     */
    public function getChargingFeeChannelIdForRegularClass()
    {
        return $this->scopeConfig->getValue(
            self::SEARCH_NUMBER_CHARGING_FEE_CHANNEL_ID_FOR_REGULAR_CLASS,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number lock api url
     * 
     * @return string
     */
    public function getNumberLockUnlockApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_LOCK_UNLOCK_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return lock action
     * 
     * @return string
     */
    public function getNumberLockAction()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_LOCK_ACTION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return unlock action
     * 
     * @return string
     */
    public function getNumberUnLockAction()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_UNLOCK_ACTION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number lock channel id
     * 
     * @return number
     */
    public function getNumberLockUnlockChannelId()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_LOCK_UNLOCK_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return time to unlock number
     * 
     * @return number
     */
    public function getNumberUnlockTimeAllocation()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_UNLOCK_TIME_ALLOCATION,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return comma separated sim product ids
     * 
     * @return string
     */
    public function getSimProductIds()
    {
        return $this->scopeConfig->getValue(
            self::SIM_NUMBER_PRODUCT_IDS,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation api url
     * 
     * @return string
     */
    public function getNumberReservationApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation operation name
     * 
     * @return string
     */
    public function getNumberReservationOperationName()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_OPERATION_NAME,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation product id
     * 
     * @return number
     */
    public function getNumberReservationProductId()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_PRODUCT_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation channel id
     * 
     * @return number
     */
    public function getNumberReservationChannelId()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return number reservation origin node type
     * 
     * @return null|string
     */
    public function getNumberReservationOriginNodeType()
    {
        return $this->scopeConfig->getValue(
            self::NUMBER_RESERVATION_ORIGIN_NODE_TYPE,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return sim purchase reservation fee
     * 
     * @return null|number|int|float
     */
    public function getSimPurchaseReservationFee()
    {
        return $this->scopeConfig->getValue(
            self::SIM_PURCHASE_RESERVATION_FEE,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return time in minutes
     * 
     * @return number|int
     */
    public function getTimeAllocationForFailedReservation()
    {
        return $this->scopeConfig->getValue(
            self::FAILED_RESERVATION_CHECK_TIME,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return time in minutes
     * 
     * @return number|int
     */
    public function getLimitForFailedReservationCron()
    {
        return $this->scopeConfig->getValue(
            self::LIMIT_FOR_FAILED_RESERVATION_CRON,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    /**
     * Return time in minutes
     * 
     * @return number|int
     */
    public function getLimitForFailedReservationEmailCron()
    {
        return $this->scopeConfig->getValue(
            self::LIMIT_FOR_FAILED_RESERVATION_EMAIL_CRON,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }
    
    /**
     * Return store base url
     * 
     * @return string
     */
    public function getBaseUrl()
    {
        return $this->storeManager->getStore()->getBaseUrl();
    }

    /**
     * Return current currency symbol
     * 
     * @return string
     */
    public function getBaseCurrencyCode()
    {
        return $this->storeManager->getStore()->getBaseCurrencyCode();
    }
    
    public function getCurrentCurrencyCode()
    {
        return $this->storeManager->getStore()->getCurrentCurrencyCode();
    }
    /**
     * Return formated currency
     * 
     * @return string
     */
    public function getFormatedPrice($amount)
    {
        return $this->priceCurrency->format($amount, true, false);
    }

    /**
     * get URL
     *
     * @return URL
     */
    public function getUrl($route, $params = [])
    {
        return $this->_getUrl($route, $params);
    }

    /**
     * Get customer name
     * 
     * @return string
     */
    public function getCustomerName()
    {
        $customer = $this->_customerSession->getCustomer();
        $firstname = $customer->getFirstname();
        $lastname = $customer->getLastname();

        $customerFullName = $firstname;
        if ($lastname != '') {
            $customerFullName = $customerFullName.' '.$lastname;
        }
        return $customerFullName;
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
        } else {
            $msisdn = '9647702119995';
        }
        return $msisdn;
    }

    public function unlockNumber($vanityNumber)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/UnlockNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('UnLock Number');

        try {
            $requestData = [];
            $responseData = [];
            
            $token = $this->_generalConfigHelper->getGeneratedToken();
            $authToken = "Bearer ".$token;
            $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
            $hostURL = $this->_generalConfigHelper->getHostURL();
            $lockUnlockAPI = $this->getNumberLockUnlockApiUrl();
            $numberLockUnlockAPI = $hostURL.$lockUnlockAPI;

            $vanityMsisdn = $vanityNumber;
            $requestData = '{
                "msisdn": "'.$this->_generalConfigHelper->getCustomerNumber().'",
                "action": "'.$this->getNumberUnLockAction().'",
                "extra_data": {"VANITY_MSISDN":"'.$vanityMsisdn.'", "REASON":"The payment is declined"},
                "channelid": "'.$this->getNumberLockUnlockChannelId().'"
            }';
            $requestDataJson = trim($requestData);
            $logger->info('Request Data Json');
            $logger->info(print_r($requestDataJson, true));

            $headers = [
                'Authorization: '.$authToken,
                'x-apikey: '.$merchantApiKey,
                'Content-Type: application/json; charset=utf-8',
                'Content-Length: '.strlen($requestDataJson)
            ];

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $numberLockUnlockAPI,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $requestDataJson,
                CURLOPT_HTTPHEADER => $headers
            ));
            $response = curl_exec($curl);
            $logger->info('Response Data Json');
            $logger->info(print_r($response, true));
            $error = curl_error($curl);
            $logger->info('Response Data Error');
            $logger->info(print_r($error, true));

            if ($error) {
                $this->_messageManager->addErrorMessage(__($error));
                return $this;
            } else {
                if ($response) {
                    $responseDataDecoded = $this->_json->unserialize($response);
                    $logger->info($responseDataDecoded);
                    if ($responseDataDecoded['resultcode'] === 0) {
                        $this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked.", $vanityMsisdn));
                    } else {
                        $this->_messageManager->addErrorMessage($responseDataDecoded['resultdesc']);
                        //$this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked.", $vanityMsisdn));
                    }
                }
                return $this;
            }
        } catch (\Exception $e) {
            $this->_messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
            $logger->info('UnLock Number error!', ['exception' => $e]);
            return $this;
        }
    }
}
