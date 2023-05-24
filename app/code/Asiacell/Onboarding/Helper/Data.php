<?php
namespace Asiacell\Onboarding\Helper;

use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Customer\Api\GroupRepositoryInterface;

class Data extends \Magento\Framework\App\Helper\AbstractHelper
{
    const EN_STORE_ID = 'store_settings/store_settings/en_store_id'; 
    const AR_STORE_ID = 'store_settings/store_settings/ar_store_id';
    
    const ENABLE_API = 'api_settings/general_settings/enabled';
    const API_URL = 'api_settings/general_settings/api_url';
    const API_USERNAME = 'api_settings/general_settings/username';
    const API_PASSWORD = 'api_settings/general_settings/password';
    const API_CHANNEL_APP = 'api_settings/general_settings/channel_app';
    const API_CHANNEL_WEB = 'api_settings/general_settings/channel_web';
    const DISCOVERY_API_URL = 'discovery_api/general/url';
    const DISCOVERY_XAPIKEY = 'discovery_api/general/x_apikey';
    const DISCOVERY_AUTHORIZATION = 'discovery_api/general/authorization';
    const DISCOVERY_API_MSISDN = 'discovery_api/general/msisdn';
    const DISCOVERY_API_OFFERCATEGORY = 'discovery_api/general/offer_category';
    const DISCOVERY_API_CHANNELIDENTIFIER = 'discovery_api/general/channel_identifier';
    const DISCOVERY_API_CUSTOMIZEDPLANPRODUCTID = 'discovery_api/general/customized_plan_product_id';
    const AVAILNUMBERS_URL = 'discovery_api/availnumbers_settings/availnumbers_url';
    const AVAILNUMBERS_ACTION = 'discovery_api/availnumbers_settings/action';
    //const AVAILNUMBERS_DEALER_ID = 'discovery_api/availnumbers_settings/dealer_id';
    // AVAILNUMBERS_POOL_TYPE = 'discovery_api/availnumbers_settings/pool_type';
    //const AVAILNUMBERS_POOL_TYPE_PREMIUM = 'discovery_api/availnumbers_settings/pool_type_premium';
    const LOCKNUMBERS_API_URL = 'discovery_api/lock_unlock_numbers_settings/locknumbers_url';
    const LOCKNUMBERS_CHANNEL_ID = 'discovery_api/lock_unlock_numbers_settings/channelid';  
    const NUMBER_RESERVATION_API_URL = 'discovery_api/reservenumber_settings/api_url';
    const NUMBER_RESERVATION_OPERATION_NAME = 'discovery_api/reservenumber_settings/operation_name';
    const NUMBER_RESERVATION_CHANNEL_ID = 'discovery_api/reservenumber_settings/channelid';
    const NUMBER_RESERVATION_ORIGIN_NODE_ID = 'discovery_api/reservenumber_settings/origin_node_type';
    //const NUMBER_RESERVATION_DEALER_LOCATOR_ID = 'discovery_api/reservenumber_settings/dealer_locator_id';
    //const NUMBER_RESERVATION_ACTUAL_DEALER_ID = 'discovery_api/reservenumber_settings/actual_dealer_id';
    const GET_BILL_DETAILS_API_URL = 'discovery_api/getbilldetails_settings/api_url';
    const GET_BILL_DETAILS_CHANNEL = 'discovery_api/getbilldetails_settings/channel';
    const DISCOVERY_API_OUTSTANDINGBILLPRODUCTID = 'discovery_api/general/outstanding_bill_product_id';
    const COMMITMENT_API_URL = 'discovery_api/commitment_dates_config/commitment_dates_api_url';
    const API_URL_ACTIVATEOFFER = 'discovery_api/general/api_url_activate_offer';
    const SMS_API_URL = 'sms_settings/sms_settings/api_url'; 
    const SMS_SENDERID = 'sms_settings/sms_settings/senderid';
    const SMS_COMMENT = 'sms_settings/sms_settings/comment';
    const SMS_USERNAME = 'sms_settings/sms_settings/username'; 
    const SMS_PASSWORD = 'sms_settings/sms_settings/password';     
    const SMS_CHANNEL = 'sms_settings/sms_settings/channel'; 
    const SMS_ORIGINATOR = 'sms_settings/sms_settings/originator';

    private $storeManager;

    protected $scopeConfig;

    private $priceCurrency;

    private $searchCriteriaBuilder;

    private $filterBuilder;

    private $groupRepository;

    public function __construct(
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        FilterBuilder $filterBuilder,
        PriceCurrencyInterface $priceCurrency,
        GroupRepositoryInterface $groupRepository,
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->filterBuilder = $filterBuilder;
        $this->priceCurrency = $priceCurrency;
        $this->groupRepository = $groupRepository;
    }

    public function getDiscoveryApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::DISCOVERY_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getDiscoveryApiMsisdn()
    {
        return $this->scopeConfig->getValue(
            self::DISCOVERY_API_MSISDN,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getDiscoveryApiOfferCategory()
    {
        return $this->scopeConfig->getValue(
            self::DISCOVERY_API_OFFERCATEGORY,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getDiscoveryApiChannelIdentifier()
    {
        return $this->scopeConfig->getValue(
            self::DISCOVERY_API_CHANNELIDENTIFIER,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getCustomziedPlanProductId()
    {
        return $this->scopeConfig->getValue(
            self::DISCOVERY_API_CUSTOMIZEDPLANPRODUCTID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getApiEnable()
    {
        return $this->scopeConfig->getValue(
            self::ENABLE_API,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getApiUsername()
    {
        return $this->scopeConfig->getValue(
            self::API_USERNAME,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getApiPassword()
    {
        return $this->scopeConfig->getValue(
            self::API_PASSWORD,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getApiChannelApp()
    {
        return $this->scopeConfig->getValue(
            self::API_CHANNEL_APP,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getApiChannelWeb()
    {
        return $this->scopeConfig->getValue(
            self::API_CHANNEL_WEB,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getAvailableNumbersApiUrl()
    {
        return $this->scopeConfig->getValue(
            self::AVAILNUMBERS_URL,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getAvailableNumbersDealerId()
    {
        return $this->scopeConfig->getValue(
            self::AVAILNUMBERS_DEALER_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getAvailableNumbersPoolType()
    {
        return $this->scopeConfig->getValue(
            self::AVAILNUMBERS_POOL_TYPE,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getConfigValue($config_path)
    {
        return $this->scopeConfig->getValue(
            $config_path,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getGroupByName($groupName)
    {
        $groupId = '-1';
        $groupFilter[] = $this->filterBuilder
            ->setField('customer_group_code')
            ->setConditionType('eq')
            ->setValue($groupName)
            ->create();
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilters($groupFilter)
            ->create();

        foreach ($this->groupRepository->getList($searchCriteria)->getItems() as $item) {
            $groupId = $item->getId();
        }

        return $groupId;
    }

    public function getFormattedPrice($price, $includeContainer = false, $precision = 2)
    {
        $priceNumber = floor($price);
        $fraction = $price - $priceNumber;
        if ($fraction > 0 && $fraction < 1) {
            //do nothing, use default
        } else {
            $precision = 0;
        }

        return $this->priceCurrency->format($price, $includeContainer, $precision);
    }
    public function getEnStoreId()
    {
        return $this->scopeConfig->getValue(
            self::EN_STORE_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    } 

    public function getArStoreId()
    {
        return $this->scopeConfig->getValue(
            self::AR_STORE_ID,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
    }

    public function getPriceUpdated($price)
    {
        $newPrice = $price;
        $priceNumber = floor($price);
        $fraction = $price - $priceNumber;
        if ($fraction > 0 && $fraction < 1) {
            $precision = 3;
        } else {
            $precision = 0;
        }
        $newPrice = number_format($price, $precision);
        return $newPrice;
    }

    public function getSimOnboardingAttributeAets($storeId = '')
    {
        if ($storeId == '') {
            $storeId = $this->storeManager->getStore()->getId();
        }
        $attribute_sets = array();
        $sim_onboarding_attribute_sets =  $this->scopeConfig->getValue(
            self::SIM_ONBOARDING_ATTRIBUTE_SETS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        if ($sim_onboarding_attribute_sets != '') {
            $attribute_sets = explode(',', $sim_onboarding_attribute_sets);
        }
        return $attribute_sets;
    }
}
