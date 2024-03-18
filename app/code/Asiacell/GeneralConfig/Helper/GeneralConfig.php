<?php
/**
 * @category   Asiacell
 * @package    Asiacell_GeneralConfig
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\GeneralConfig\Helper;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Locale\Resolver;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\ScopeInterface;
use Webkul\Marketplace\Helper\Data as MarketplaceHelperData;

/**
 * General Configuration Helper
 */
class GeneralConfig extends AbstractHelper
{
    const GENERATED_TOKEN = 'asiacell_general_configuration/token_configuration/token';
    const BASE64_key = 'asiacell_general_configuration/token_configuration/base64_key';
    const MERCHANT_API_KEY = 'asiacell_general_configuration/general_configuration/merchant_api_key';
    const CHANNEL_ID = 'asiacell_general_configuration/general_configuration/channel_id';
    const ENVIRONMENT_MODE = 'asiacell_general_configuration/general_configuration/environment';
    const PRODUCTION_URL = 'asiacell_general_configuration/general_configuration/production_url';
    const SANDBOX_URL = 'asiacell_general_configuration/general_configuration/sandbox_url';
    const PREPAID_SIM_TEXT = 'asiacell_simpurchase/prepaid_sim/prepaid_sim_text';
    const PREPAID_SIM_CATEGORY_ID = 'asiacell_simpurchase/prepaid_sim/prepaid_sim_category_id';
    const ELITE_SIM_TEXT = 'asiacell_simpurchase/elite_sim/elite_sim_text';
    const ELITE_SIM_CATEGORY_ID = 'asiacell_simpurchase/elite_sim/elite_sim_category_id';
    const YOOZ_SIM_TEXT = 'asiacell_simpurchase/yooz_sim/yooz_sim_text';
    const YOOZ_SIM_CATEGORY_ID = 'asiacell_simpurchase/yooz_sim/yooz_sim_category_id';

    const SIM_SWAP_CATEGORY_ID = 'asiacell_simpurchase/sim_swap/sim_swap_category_id';
    const SIM_SWAP_PRODUCT_ID = 'asiacell_simpurchase/sim_swap/sim_swap_product_id';

    const ASIAMALL_CATEGORY_ID = 'asiacell_menu_configuration/menu_settings/asiamall_category_id';

    const MOBILE_CATEGORY_ID = 'asiacell_menu_configuration/menu_settings/mobile_category_id';

    const ASIACELL_PRODUCTS_CATEGORY_ID = 'asiacell_menu_configuration/menu_settings/asiacell_products_category_id';

    const SUPER_MARKET_CATEGORY_ID  = 'asiacell_menu_configuration/menu_settings/super_market_category_id';

    const HOME_APPLIANCES_CATEGORY_ID  = 'asiacell_menu_configuration/menu_settings/home_appliances_category_id';

    const VOUCHER_VALIDATE_API  = 'asiacell_voucher_configuration/voucher_settings/voucher_validate_api';

    const VOUCHER_BURN_API  = 'asiacell_voucher_configuration/voucher_settings/voucher_burn_api';

    const VOUCHER_MERCHANT_REFERENCE  = 'asiacell_voucher_configuration/voucher_settings/voucher_merchant_reference';

    const VOUCHER_XAPI_KEY  = 'asiacell_voucher_configuration/voucher_settings/voucher_xapi_key';

    const VOUCHER_HOST  = 'asiacell_voucher_configuration/voucher_settings/voucher_host';

    const SECREATE_PRICEKEY  = '690a4fea15d64168';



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
     * @var Resolver
     */
    protected $_resolver;

    /**
     * @var MarketplaceHelperData
     */
    protected $_marketplaceHelperData;

    /**
     * @var DateTime
     */
    protected $_dateTime;

    /**
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @param Context $context,
     * @param WriterInterface $configWriter
     * @param TypeListInterface $cacheTypeList
     * @param Session $customerSession
     * @param Resolver $resolver
     * @param MarketplaceHelperData $marketplaceHelperData
     * @param DateTime $dateTime
     * @param TimezoneInterface $timezoneInterface
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     */
    public function __construct(
        Context $context,
        WriterInterface $configWriter,
        TypeListInterface $cacheTypeList,
        Session $customerSession,
        Resolver $resolver,
        MarketplaceHelperData $marketplaceHelperData,
        DateTime $dateTime,
        TimezoneInterface $timezoneInterface,
        CustomerRepositoryInterface $customerRepositoryInterface
    ) {
        $this->_configWriter = $configWriter;
        $this->_cacheTypeList = $cacheTypeList;
        $this->_customerSession = $customerSession;
        $this->_resolver = $resolver;
        $this->_marketplaceHelperData = $marketplaceHelperData;
        $this->_dateTime = $dateTime;
        $this->_timezoneInterface = $timezoneInterface;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        parent::__construct($context);
    }

     /**
     * Return generated token
     *
     * @return string
     */
    public function getGeneratedToken()
    {
        /* $generatedToken = $this->scopeConfig->getValue(self::GENERATED_TOKEN, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $generatedToken; */
        $hostURL = $this->getHostURL();
        $merchantApiKey = $this->getMerchantApiKey();
        $generateTokenUrl = $hostURL."/v1/apigee/generatetoken";
        $this->saveVoucherLog("This is the url for generated token :".$generateTokenUrl,'getGeneratedToken');
        $curlAuthToken = curl_init();
        $baseKey = 'Basic '.$this->getBase64Key();
        curl_setopt_array($curlAuthToken, array(
            CURLOPT_URL => $generateTokenUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => array(
                'Authorization: '.$baseKey,
                'Content-Type: application/json; charset=utf-8',
                'x-apikey: '.$merchantApiKey
            )
        ));
        $curlAuthTokenresponse = curl_exec($curlAuthToken);
        $this->saveLog('Success');
        $this->saveVoucherLog('This is the responce from token api :' . $curlAuthTokenresponse, 'getGeneratedToken');
        $this->saveLog($curlAuthTokenresponse);
        $curlAuthTokenErr = curl_error($curlAuthToken);
        $this->saveLog('Error');
        $this->saveLog($curlAuthTokenErr);
        $this->saveVoucherLog('This is the error message from token api' . $curlAuthTokenErr, 'getGeneratedToken');
        curl_close($curlAuthToken);

        $generatedRandomString = '';
        if ($curlAuthTokenErr) {
            $this->saveLog($curlAuthTokenErr);
            $generatedRandomString = rand(30, 40);
        } else {
            $authTokenResponse = json_decode($curlAuthTokenresponse);
            $this->saveLog($authTokenResponse);
            if ($authTokenResponse->status === 'Verified' && $authTokenResponse->accessToken !== '') {
                $generatedRandomString = $authTokenResponse->accessToken;
            } else {
                $this->saveLog(array('else error'));
                $generatedRandomString = rand(30, 40);
            }
        }
        return $generatedRandomString;
    }
    /**
     * Return generated token for voucher
     *
     * @return string
     */
    public function getMerchantApiKey()
    {
        $merchantApiKey = $this->scopeConfig->getValue(self::MERCHANT_API_KEY, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $merchantApiKey;
    }
    public function voucherApiCall($apiUrl,$requestData=null)
    {
        $this->saveVoucherLog("In voucher API call");
        $apikey=$this->getVoucherxpikey();
        $tokenResponse = $this->getGeneratedToken();
        $this->saveVoucherLog("This is token response" . $tokenResponse, 'voucherApiCall');
        $curl = curl_init();
        $this->saveVoucherLog('The url for voucher validate is :' . $apiUrl, 'voucherApiCall');
        $host = $this->getVoucherHost();
        $headers = [
                'Content-Type: application/json; charset=utf-8',
                'Host: '.$host,
                'Authorization: Bearer ' . $tokenResponse,
                'x-apikey: '.$apikey
        ];
        $this->saveVoucherLog('These are the header passed to the api ', 'voucherApiCall');
        $this->saveVoucherLog($headers,'voucherApiCall');

        curl_setopt_array($curl, [
            CURLOPT_URL =>  $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FRESH_CONNECT=>true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST =>  $requestData ? "POST" : "GET",
            CURLOPT_POSTFIELDS => $requestData ? $requestData : null,
            CURLOPT_HTTPHEADER => $headers
        ]);

        $response = curl_exec($curl);
        $this->saveVoucherLog("Curl info",json_encode(curl_getinfo($curl)));
        $this->saveVoucherLog("This is the response from voucher validate api :" . $response, 'voucherApiCall');
        $error = curl_error($curl);
        $this->saveVoucherLog('this is the error message from api :' . $error, 'voucherApiCall');
        curl_close($curl);
        //positive response
//        $response = [
//            "resultcode" => 0,
//            "resultdesc" => "success",
//            "Id" => "7601a55849b546458a63cbd8d37b63f2",
//            "Result" => [
//                "Status" => "success",
//                "Message" => null,
//                "Data" => [
//                    "VoucherCode" => "SSU411914",
//                    "VoucherName" => "Up to 3000 dinar discount from Alsaree3.com",
//                    "StatusName" => "Not Used",
//                    "Valid" => true,
//                    "Reason" => "",
//                    "VoucherValue" => "20",
//                    "ValidFrom" => "17-01-2024",
//                    "ValidTo" => "17-07-2024",
//                ]
//            ]
//        ];
        //failure response
//        $response = [
//            "resultcode" => -2001,
//            "resultdesc" => "failure",
//            "Id" => "7601a55849b546458a63cbd8d37b63f2",
//            "Result" => [
//                "resultcode" => 100,
//                "resultdesc" => "failure",
//                "Status" => null,
//                "Message" => null,
//                "Data" => null
//            ]
//        ];
        if ($response == null) {
            return ['error' => $error ,'response' => null];
        } else {
            if ($error) {
                return ['error' => $error, 'response' => null];
            }
            return ['error' => null, 'response' => $response];
        }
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
    public function setDataToSystemConfiguration($value)
    {
        $this->_configWriter->save(self::GENERATED_TOKEN, $value, $scope = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeId = 0);
        $types = ['config'];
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
        $isWin = is_numeric(@strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "windows"));
        $isLinux = is_numeric(@strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "linux"));
        $isAndroid = is_numeric(@strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "android"));
        $isIPhone = is_numeric(@strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "iphone"));
        $isIPad = is_numeric(@strpos(strtolower($_SERVER["HTTP_USER_AGENT"]), "ipad"));
        $isIOS = $isIPhone || $isIPad;

        if ($isIOS) {
            return 'iOS';
        } elseif ($isAndroid) {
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
     * Return the text for Prepaid Sim Tab
     *
     * @return string
     */
    public function getPrepaidSimText()
    {
        return $this->scopeConfig->getValue(self::PREPAID_SIM_TEXT, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Return the Elite Prepaid Sim Category Id
     */
    public function getPrepaidSimCategoryId()
    {
        return $this->scopeConfig->getValue(self::PREPAID_SIM_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the text for Elite Sim Tab
     */
    public function getEliteSimText()
    {
        return $this->scopeConfig->getValue(self::ELITE_SIM_TEXT, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Return the Elite Postpaid Sim Category Id
     */
    public function getEliteSimCategoryId()
    {
        return $this->scopeConfig->getValue(self::ELITE_SIM_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the text for Yooz Sim Tab
     */
    public function getYoozSimText()
    {
        return $this->scopeConfig->getValue(self::YOOZ_SIM_TEXT, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Return the Yooz Postpaid Sim Category Id
     */
    public function getYoozSimCategoryId()
    {
        return $this->scopeConfig->getValue(self::YOOZ_SIM_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Simswap Category Id
     */
    public function getSimSwapCategoryId()
    {
        return $this->scopeConfig->getValue(self::SIM_SWAP_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Simswap Product Id
     */
    public function getSimSwapProductId()
    {
        return $this->scopeConfig->getValue(self::SIM_SWAP_PRODUCT_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Asiamall Category Id
     */
    public function getAsiamallCategoryId()
    {
        return $this->scopeConfig->getValue(self::ASIAMALL_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Mobile Category Id
     */
    public function getMobileCategoryId()
    {
        return $this->scopeConfig->getValue(self::MOBILE_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Asiacell products Category Id
     */
    public function getAsiacellProductCatId()
    {
        return $this->scopeConfig->getValue(self::ASIACELL_PRODUCTS_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Super market Category Id
     */
    public function getSuperMarketCategoryId()
    {
        return $this->scopeConfig->getValue(self::SUPER_MARKET_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Home Appliances Category Id
     */
    public function getHomeAppliancesCategoryId()
    {
        return $this->scopeConfig->getValue(self::HOME_APPLIANCES_CATEGORY_ID, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }


    /**
     * Return the Voucher validate API
     */
    public function getVoucherValidateApi()
    {
        return $this->scopeConfig->getValue(self::VOUCHER_VALIDATE_API, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Voucher burn API
     */
    public function getVoucherBurnApi()
    {
        return $this->scopeConfig->getValue(self::VOUCHER_BURN_API, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Voucher merchant reference
     */
    public function getVoucherMerchantReference()
    {
        return $this->scopeConfig->getValue(self::VOUCHER_MERCHANT_REFERENCE, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Return the Voucher Reference
     */
    public function getVoucherxpikey()
    {
        return $this->scopeConfig->getValue(self::VOUCHER_XAPI_KEY, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }
    public function getVoucherHost()
    {
        return $this->scopeConfig->getValue(self::VOUCHER_HOST, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }
    /**
     * Return the base64 key
     */
    public function getBase64Key()
    {
        return $this->scopeConfig->getValue(self::BASE64_key, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
    }

    /**
     * Get customer name based on order
     *
     * @return string
     */
    public function getCustomerNameBasedOnOrder($customerId)
    {
        $customerData = $this->_customerRepositoryInterface->getById($customerId);
        $firstname = '';
        if ($customerData->getCustomAttribute('firstname')) {
            $firstname = $customerData->getCustomAttribute('firstname')->getValue();
        }

        $lastname = '';
        if ($customerData->getCustomAttribute('lastname')) {
            $lastname = $customerData->getCustomAttribute('lastname')->getValue();
        }

        $customerFullName = $firstname;
        if ($lastname != '') {
            $customerFullName = $customerFullName . ' ' . $lastname;
        }
        return $customerFullName;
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
            $customerFullName = $customerFullName . ' ' . $lastname;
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
            $customerData = $this->_customerSession->getCustomer()->getData();
            $customerCountryCode = "";
            if (isset($customerData['country_code'])) {
                $customerCountryCode = $customerData['country_code'];
            } else {
                $customerCountryCode = '964';
            }

            if (@strlen($msisdn) <= 10) {
                $msisdn = $customerCountryCode . $msisdn;
            }
        } else {
            $msisdn = '9647701180504'; //7738927193
        }
        //$msisdn = '9647701180504';
        //echo $msisdn;;exit;
        return $msisdn;
    }

    public function callAPIRequest($apiurl, $api_request = '')
    {
        $token = $this->getGeneratedToken();
        $merchantApiKey = $this->getMerchantApiKey();
        $authToken = "Bearer " . $token;

        $curl = curl_init();
        curl_setopt_array($curl, [
        CURLOPT_URL => $apiurl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $api_request,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json; charset=utf-8',
            'x-apikey: ' . $merchantApiKey,
            'Authorization: ' . $authToken
          ],
        ]);

        return $response = curl_exec($curl);
    }

    /**
     * Return language code
     */
    public function getLanguageCode()
    {
        $currentLocaleCode = $this->_resolver->getLocale();
        if ($currentLocaleCode == 'en_US') {
            return "en";
        } elseif ($currentLocaleCode == 'ar_SA') {
            return "ar";
        } elseif ($currentLocaleCode == 'ar_KW') {
            return "ku";
        } else {
            return 'en';
        }
    }
    public function getLanguageNumber()
    {
        $currentLocaleCode = $this->_resolver->getLocale();
        if ($currentLocaleCode == 'en_US') {
            return "1";
        } elseif ($currentLocaleCode == 'ar_SA') {
            return "2";
        } else {
            return "4";
        }
    }

    /**
     * Order request after reservation
     */
    public function sendOrderDetailRequestAfterSuccessfullReservation($order, $msisdn, $vanityNumber, $selectedNumberPrice, $vanityClassName, $vanityClassId, $orderTotal)
    {
        $hostURL = $this->getHostURL();
        $orderDetailsRequestAPI = $hostURL . "/v1/apigee/vanity/orderdetail";
        $this->saveLogDelivery("Order Detail Request API After Successful Reservation");
        $requestDataJson = '{
            "requested_by": "' . $msisdn . '",
            "vanity_number": "' . $vanityNumber . '",
            "vanity_item_price": ' . $selectedNumberPrice . ',
            "vanity_class_name": "' . $vanityClassName . '",
            "vanity_classid": ' . $vanityClassId . ',
            "order_id": "' . $order->getIncrementId() . '",
            "order_total_amount": ' . $orderTotal . ',
            "delivery_fee_amount": ' . $order->getShippingAmount() . ',
            "delivery_fee_flag": 1,
            "use_reservation_code_flag": 1,
            "delivery_method": 1,
            "channel": "' . $this->getChannelId() . '"
        }';
        $this->saveLogDelivery("Request Data Json");
        $this->saveLogDelivery($requestDataJson);

        try {
            $deliverResponse = $this->callAPIRequest($orderDetailsRequestAPI, $requestDataJson);
            $this->saveLogDelivery("Response Data Json");
            $this->saveLogDelivery($deliverResponse);

            if ($deliverResponse) {
                $responseDataDecoded = json_decode($deliverResponse);
                if ($responseDataDecoded->resultcode == '0') {
                    $order->addCommentToStatusHistory(
                        __('Vanity Order Request Successfull(id: %1) for order #%2.', $responseDataDecoded->Id, $order->getIncrementId())
                    );
                    $order->setOrderDetailsRequestApiId($responseDataDecoded->Id);
                    $order->save();
                } else {
                    $order->addCommentToStatusHistory(
                        __('Vanity Order Request Failed for order #%1.', $order->getIncrementId())
                    );
                    $order->save();
                }
            } else {
                $order->addCommentToStatusHistory(
                    __('Vanity Order Request Failed due to empty response for order #%1.', $order->getIncrementId())
                );
                $order->save();
            }
        } catch (\Exception $e) {
            $order->addCommentToStatusHistory(
                __('Vanity Order Request Failed due to unexcepted response for order #%1.', $order->getIncrementId())
            );
            $order->save();
            $this->saveLogDelivery("Exception");
            $this->saveLogDelivery("Vanity Order Request Failed due to unexcepted response from vanity order api");
        }
        return $this;
    }

    /**
     * Validate the add to cart request
     */
    public function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) !== '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) !== '')
            && (
                (isset($data['selected_number_price']) && trim($data['selected_number_price']['value']) !== '')
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
            )
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
    * It will add comment to order
    */
    public function addCommentToOrder($orderData, $commentObject, $commentMessage)
    {
        $orderReferenceId = 'Not Available';
        if ($orderData->getOnlinePaymentCcDcOrderRefNum() != '') {
            $orderReferenceId = $orderData->getOnlinePaymentCcDcOrderRefNum();
        }
        $comment = 'Online Payment Order Reference Id: '.$orderReferenceId.' & Comment: '.$commentMessage;
        $_data = array(
            'parent_id' => $orderData->getId(),
            'is_customer_notified' => 0,
            'is_visible_on_front' => 0,
            'comment' => $comment,
            'status' => $orderData->getStatus(),
            'entity_name' => 'order'
        );
        $commentObject->setData($_data);
        $commentObject->save();
    }

    /**
     * Checked the vendor whether it is asiacell or not
     *
     * @return bool
     */
    public function isOtherVendor($quoteItem)
    {
        $isSeller = false;
        $sellerId = '';
        $ownerId = '';
        //$marketplaceProduct = $this->_marketplaceHelperData->getSellerProductDataByProductId($quoteItem->getProduct()->getId());
        $sellerId = $this->_marketplaceHelperData->getSellerIdByProductId($quoteItem->getProduct()->getId());
        /* foreach ($marketplaceProduct as $value) {
            $sellerId = $value['seller_id'];
            if (isset($value['owner_id'])) {
                $ownerId = $value['owner_id'];
            }
        }
        if ($sellerId != "" && $ownerId != "") {
            $isSeller = true;
        } */

        if ($sellerId != '') {
            $isSeller = true;
        }
        return $isSeller;
    }

    /**
     * Prepare talabati api request
     */
    public function prepareTalabatiApiRequest($order, $msisdn)
    {
        $payment = $order->getPayment();
        $shippingMethod = $order->getShippingMethod();
        $orderSubTotal = 0;
        $orderSubTotalForVanity = 0;
        $isTelecomProduct = false;
        $isOtherVendorSuper = true;
        $this->saveTalabatiLog("prepareTalabatiApiRequest");
        $this->saveTalabatiLog("Order Id");
        $this->saveTalabatiLog($order->getIncrementId());
        $this->saveTalabatiLog("shipping method");
        $this->saveTalabatiLog($shippingMethod);
        if($shippingMethod=='delivery_fee_delivery_fee'){
            foreach ($order->getAllVisibleItems() as $quoteItem) {
                $this->saveTalabatiLog("quote item");
                $isOtherVendor = $this->isOtherVendor($quoteItem);
                if (!$isOtherVendor) {
                    $isOtherVendorSuper = false;
                    $this->saveTalabatiLog("Pass the vendor");
                    $additionalOptions = $quoteItem->getProductOptionByCode('additional_options');
                    $validatePostData = $this->validatePostData($additionalOptions);
                    if ($validatePostData) {
                        $this->saveTalabatiLog("validate post data");
                        $isTelecomProduct = true;
                        $productName = $quoteItem->getName();
                        if (isset($additionalOptions['selected_number_reserve']) && $additionalOptions['selected_number_reserve']['label'] != '') {
                            $selectedNumberLabel = strtolower($additionalOptions['selected_number_reserve']['label']);
                        } else {
                            $selectedNumberLabel = strtolower($additionalOptions['selected_number_price']['label']);
                        }

                        if (isset($additionalOptions['sim_type']) && $additionalOptions['sim_type']['value'] != '') {
                            $productName = $additionalOptions['sim_type']['value'];
                        }

                        $unit_price = 0;
                        // Online Payment Gateway prices update
                        if ($payment->getMethod() == 'online_payment_cc_dc') {
                            // unit price set 0 if online payment gateway with buy flow
                            $unit_price = 0;
                            // unit price set sim purchase full price if online payment gateway with reservation flow
                            if (str_contains($selectedNumberLabel, 'reserv')){
                                $unit_price = $additionalOptions['selected_number_full_price']['value'];
                            }
                        }
                        /*if (str_contains($selectedNumberLabel, 'reserv')){
                            $unit_price = $quoteItem->getPrice();
                        }*/
                        if ($quoteItem){
                            $qty = 1;
                            if($quoteItem->getQtyOrdered() != "" && $quoteItem->getQtyOrdered() >= 0){
                                $qty = $quoteItem->getQtyOrdered();
                            }
                            $quoteItemsData[]=array(
                                "id"=> $quoteItem->getProductId(),
                                "name"=>$productName,
                                "details"=> $productName,
                                "unit_price"=>$unit_price,
                                "quantity"=>(int)$qty,
                                "total_price"=> $unit_price*(int)$qty,
                            );
                            $orderSubTotal+= $unit_price*(int)$qty;
                            $orderSubTotalForVanity += $unit_price*(int)$qty;
                            $this->saveTalabatiLog("Quote Item Data");
                            $this->saveTalabatiLog($quoteItemsData);
                        }
                    } else {
                        if ($quoteItem){
                            $qty = 1;
                            if($quoteItem->getQtyOrdered() != "" && $quoteItem->getQtyOrdered() >= 0){
                                $qty = $quoteItem->getQtyOrdered();
                            }

                            $unit_price = 0;
                            if ($payment->getMethod() != 'online_payment_cc_dc') {
                                $unit_price = $quoteItem->getPrice();
                            }

                            $quoteItemsData[]=array(
                                "id"=> $quoteItem->getProductId(),
                                "name"=>$quoteItem->getName(),
                                "details"=> $quoteItem->getName(),
                                "unit_price"=>$unit_price,
                                "quantity"=>(int)$qty,
                                "total_price"=> $unit_price*(int)$qty,
                            );
                            $orderSubTotal+= $unit_price*(int)$qty;
                            $this->saveTalabatiLog("Quote Item Data");
                            $this->saveTalabatiLog($quoteItemsData);
                        }
                    }
                }
            }

            if ($shippingMethod=='delivery_fee_delivery_fee'){
                $this->saveTalabatiLog("delivery_fee_delivery_fee");
                if (!$isOtherVendorSuper) {
                    $this->saveTalabatiLog("isOtherVendor");
                    if ($isTelecomProduct) {
                        $this->saveTalabatiLog("isTelecomProduct");
                        if (!$order->getIsFailedReservation()) {
                            $this->saveTalabatiLog("getIsFailedReservation");
                            $this->talabatiApiRequst($quoteItemsData, $order, $orderSubTotal, $msisdn, $orderSubTotalForVanity);
                        }
                    } else {
                        $this->talabatiApiRequst($quoteItemsData, $order, $orderSubTotal, $msisdn, $orderSubTotalForVanity);
                    }
                }
            }
        }
    }

    /**
     * Talabati API Request
     */
    public function talabatiApiRequst($quoteItemsData, $order, $orderSubTotal, $msisdn, $orderSubTotalForVanity)
    {
        $this->saveTalabatiLog("talabatiApiRequst");
        $quoteItems = json_encode($quoteItemsData);
        $expected_delivery = $this->expectedDeliveryDate();
        $this->saveTalabatiLog("expected_delivery".$expected_delivery);
        $hostURL = $this->getHostURL();
        $reservationAPI = '/v1/apigee/tbldelivery/deliveryrequest';
        $deliveryRequestAPI = $hostURL.$reservationAPI;
        $latitude = ($order->getShippingAddress()->getData('latitude')) ? $order->getShippingAddress()->getData('latitude') : "";
        $longitude = ($order->getShippingAddress()->getData('longitude')) ? $order->getShippingAddress()->getData('longitude') : "";
        $shopId = ($order->getDeliveryShopId()) ? $order->getDeliveryShopId() : 10817;
        $cityId = ($order->getDeliveryCityId()) ? $order->getDeliveryCityId() : 1;
        $districtId = ($order->getDeliveryDistrictId()) ? $order->getDeliveryDistrictId() : 5002;

        if($latitude==''){
            $latitude = '33.373370';
        }
        if($longitude==''){
            $longitude = '44.365250';
        }

        $customerName = $this->getCustomerNameBasedOnOrder($order->getCustomerId());
        if ($customerName != '') {
            $shippingAddress = $order->getShippingAddress();
            $firstName = $shippingAddress->getFirstname();
            $lastName = $shippingAddress->getLastname();

            if ($firstName == '' || $firstName == 'Asiacell Firstname') {
                $firstName = $order->getBillingAddress()->getFirstName();
            }
            if ($lastName == '' || $lastName == 'Asiacell Lastname') {
                $lastName = $order->getBillingAddress()->getLastName();
            }

            $customerName = $firstName . ' ' . $lastName;
        }

        $requestDataJson = '{
            "msisdn": "'.$msisdn.'",
            "orderdetail": {
            "shop_id":'. $shopId .',
            "receipt_id":"'. $order->getId() .'",
            "city_id":'. $cityId .',
            "district_id":'.$districtId.',
            "customer_location":{"latitude":'.$latitude.',"longitude":'.$longitude.'},
            "expected_delivery_datetime":"'.$expected_delivery.'",
            "reference_point":"",
            "customer_name":"'.$customerName.'",
            "customer_msisdn":"'.$msisdn.'",
            "operator_id":"077",
            "operator_name":"ASIACELL",
            "lang":"en",
            "items":'.$quoteItems.',
            "delivery_fee": '.$order->getShippingAmount().',
            "total_price":'.$orderSubTotal+$order->getShippingAmount().'},
            "channelid": "ASIAMALL"
        }';

        $orderTotal = $orderSubTotal+$order->getShippingAmount();
        $orderSubTotalForVanity = $orderSubTotalForVanity+$order->getShippingAmount();

        $this->saveTalabatiLog("Request Data Json");
        $this->saveTalabatiLog($requestDataJson);
        $this->saveTalabatiLog("Request API");
        $this->saveTalabatiLog($deliveryRequestAPI);

        try {
            $deliverResponse = $this->callAPIRequest($deliveryRequestAPI, $requestDataJson);
            $this->saveTalabatiLog("Response Data Json");
            $this->saveTalabatiLog($deliverResponse);

            if ($deliverResponse) {
                $responseDataDecoded = json_decode($deliverResponse);
                if ($responseDataDecoded->resultcode == '0') {
                    $order->addCommentToStatusHistory(
                        __('Talabati Request Successfull(id: %1) for order #%2.', $responseDataDecoded->Result->id, $order->getIncrementId())
                    );
                    $order->setDeliveryRequestIdForTalabati($responseDataDecoded->Result->id);
                    $order->save();
                    $this->sendOrderDetails($order, $msisdn, $orderSubTotalForVanity);
                } else {
                    $order->addCommentToStatusHistory(
                        __('Talabati Request Failed for order #%1.', $order->getIncrementId())
                    );
                    $order->save();
                }
            } else {
                $order->addCommentToStatusHistory(
                    __('Talabati Request Failed due to empty response for order #%1.', $order->getIncrementId())
                );
                $order->save();
            }
        } catch (\Exception $e) {
            $order->addCommentToStatusHistory(
                __('Talabati Request Failed due to unexcepted response for order #%1.', $order->getIncrementId())
            );
            $order->save();
            $this->saveTalabatiLog("Exception");
            $this->saveTalabatiLog("Talabati Failed due to unexcepted response from talabati api");
        }
    }

    /**
     * Send Order Details after reservation success
     */
    public function sendOrderDetails($order, $msisdn, $orderSubTotalForVanity)
    {
        $this->saveLogDelivery("sendOrderDetails");
        $payment = $order->getPayment();
        foreach ($order->getAllVisibleItems() as $orderItem) {
            $this->saveLogDelivery("orderItem");
            $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
            $validatePostData = $this->validatePostData($additionalOptions);
            $hostURL = $this->getHostURL();

            $this->saveLogDelivery("additionalOptions");
            $this->saveLogDelivery($additionalOptions);

            if ($validatePostData) {
                $this->saveLogDelivery("validatePostData");
                $vanityNumber = '964'.$additionalOptions['selected_number']['value'];
                $orderDetailsRequestAPI = $hostURL."/v1/apigee/vanity/orderdetail";

                if (isset($additionalOptions['selected_number_reserve']) && $additionalOptions['selected_number_reserve']['label'] != '') {
                    $selectedNumberLabel = strtolower($additionalOptions['selected_number_reserve']['label']);
                } else {
                    $selectedNumberLabel = strtolower($additionalOptions['selected_number_price']['label']);
                }

                $selectedNumberPrice = 0;
                // Online Payment Gateway prices update
                if ($payment->getMethod() == 'online_payment_cc_dc') {
                    // unit price set 0 if online payment gateway with buy flow
                    $selectedNumberPrice = 0;
                    // unit price set sim purchase full price if online payment gateway with reservation flow
                    if (str_contains($selectedNumberLabel, 'reserv')){
                        $selectedNumberPrice = $additionalOptions['selected_number_full_price']['value'];
                    }
                }

                $vanityClassName = $additionalOptions['selected_number_class_name']['value'];
                $vanityClassId = $additionalOptions['selected_number_class_id']['value'];

                $this->saveLogDelivery("sendOrderDetailRequestAfterSuccessfullReservation");
                $this->sendOrderDetailRequestAfterSuccessfullReservation($order, $msisdn, $vanityNumber, $selectedNumberPrice, $vanityClassName, $vanityClassId, $orderSubTotalForVanity);
            }
        }
        return $this;
    }

    /**
     * talabty date format
     *
     */
    public function expectedDeliveryDate()
    {
        $currentHour = $this->_timezoneInterface->date()->format('H');
        $currentDateAndTime = $this->_timezoneInterface->date()->format('Y-m-d H:i');
        if ($currentHour > 22) {
            $expectedDeliveryDateTime = $this->_dateTime->date('Y-m-d H:i', strtotime($currentDateAndTime." tomorrow 10:00"));
        } else if ($currentHour <= 8) {
            $expectedDeliveryDateTime = $this->_dateTime->date('Y-m-d H:i', strtotime($currentDateAndTime."today 10:00"));
        } else {
            $expectedDeliveryDateTime = $currentDateAndTime;
        }
        return $expectedDeliveryDateTime;
    }

    /**
     * Print log
     *
     * @return void
     */
    public function saveLogDelivery($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/VanityOrderDetailsRequest.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
    /**
     * Print log
     *
     * @return void
     */
    public function saveVoucherLog($data,$functionName='')
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/VoucherValidateAPI.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info($functionName . '=>' . print_r($data, true));
    }

    /**
     * Print log
     *
     * @return void
     */
    public function saveTalabatiLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/TalabatiDeliveryRequest.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }

    public function encodePrice($PriceStr)
    {
        $PriceStr = $PriceStr . self::SECREATE_PRICEKEY;
        $PriceStrEncode = base64_encode($PriceStr);
        $FinalPriceEncoding = str_rot13($PriceStrEncode);
        return $FinalPriceEncoding;
    }

    public function decodePrice($PriceStr)
    {
        $FinalPriceDeEncoding = str_rot13($PriceStr);
        $FinalPriceEncoding = base64_decode($FinalPriceDeEncoding);
        return $FinalPriceEncoding;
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
        $logger->info('Exception');
        $logger->info('Token Authentication Data => ' . print_r($data, true));
    }
}
