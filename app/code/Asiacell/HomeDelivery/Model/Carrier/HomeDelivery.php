<?php
/**
 * @category   Asiacell
 * @package    Asiacell_HomeDelivery
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Asiacell\HomeDelivery\Model\Carrier;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Psr\Log\LoggerInterface;
use Asiacell\HomeDelivery\Helper\HomeDeliveryData;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\DateTime\DateTimeFormatterInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Home delivery shipping method
 */
class HomeDelivery extends AbstractCarrier implements CarrierInterface
{
    /**
     * Custom Date and Time format
     */
    const FORMAT_DATE_TIME = 'Y-m-d H:i';

    /**
     * @var string
     */
    protected $_code = 'home_delivery';

    /**
     * @var bool
     */
    protected $_isFixed = true;

    /**
     * @var ResultFactory
     */
    protected $_rateResultFactory;

    /** 
     * @var MethodFactory 
     */
    protected $_rateMethodFactory;

    /** 
     * @var HomeDeliveryData 
     */
    protected $_homeDeliveryData;

    /** 
     * @var GeneralConfig 
     */
    protected $_generalConfigHelper;

    /**
     * @var ManagerInterface
     */
    protected $_messageManager;

    /**
     * @var Curl
     */
    private $_curlClient;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var DateTimeFormatterInterface
     */
    protected $_dateTimeFormatterInterface;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @param ScopeConfigInterface $scopeConfig,
     * @param ErrorFactory $rateErrorFactory
     * @param LoggerInterface $logger
     * @param ResultFactory $rateResultFactory
     * @param MethodFactory $rateMethodFactory
     * @param HomeDeliveryData $homeDeliveryData
     * @param GeneralConfig $generalConfigHelper
     * @param ManagerInterface $messageManager
     * @param Curl $curlClient
     * @param Json $json
     * @param DateTimeFormatterInterface $dateTimeFormatterInterface
     * @param DateTime $date
     * @param TimezoneInterface $timezoneInterface
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        ResultFactory $rateResultFactory,
        MethodFactory $rateMethodFactory,
        HomeDeliveryData $homeDeliveryData,
        GeneralConfig $generalConfigHelper,
        ManagerInterface $messageManager,
        Curl $curlClient,
        Json $json,
        DateTimeFormatterInterface $dateTimeFormatterInterface,
        DateTime $date,
        TimezoneInterface $timezoneInterface,
        array $data = []
    ) {
        $this->_rateResultFactory = $rateResultFactory;
        $this->_rateMethodFactory = $rateMethodFactory;
        $this->_homeDeliveryData = $homeDeliveryData;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_messageManager = $messageManager;
        $this->_curlClient = $curlClient;
        $this->_json = $json;
        $this->_dateTimeFormatterInterface = $dateTimeFormatterInterface;
        $this->_date = $date;
        $this->_timezoneInterface = $timezoneInterface;
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $data);
    }

    /**
     * Custom Shipping Rates Collector
     *
     * @param RateRequest $request
     * @return \Magento\Shipping\Model\Rate\Result|bool
     */
    public function collectRates(RateRequest $request)
    {
        if (!$this->getConfigFlag('active')) {
            return false;
        }

        $data = $this->getEstimatedDeliveryFee();
        if (!isset($data['isAvailable']) || !$data['isAvailable']) {
            return false;
        }

        if (!isset($data['shipping_cost']) || $data['shipping_cost'] === '') {
            return false;
        }

        /** @var Method $method */
        $method = $this->_rateMethodFactory->create();

        $method->setCarrier($this->_code);
        $method->setCarrierTitle($this->getConfigData('title'));

        $method->setMethod($this->_code);
        $method->setMethodTitle($this->getConfigData('name'));
        $shippingCost = $data['shipping_cost'];
        $method->setPrice($shippingCost);
        $method->setCost($shippingCost);

        /** @var Result $result */
        $result = $this->_rateResultFactory->create();
        $result->append($method);

        return $result;
    }

    /**
     * Get allowed shipping methods
     *
     * @return array
     */
    public function getAllowedMethods()
    {
        return [$this->_code => $this->getConfigData('name')];
    }

    /**
     * Get estimated delivery cost
     * 
     * @return null|float
     */
    public function getEstimatedDeliveryFee()
    {
        $this->saveLog('Home Delivery Api');
        $returnData['isAvailable'] = true;
        $returnData['shipping_cost'] = 50;
        try {
            $requestData = [];
            $responseData = [];
            
            $token = $this->_generalConfigHelper->getGeneratedToken();
            $authToken = "Bearer ".$token;
            $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
            $hostURL = $this->_generalConfigHelper->getHostURL();
            $deliveryApi = $this->_homeDeliveryData->getHomeDeliveryApiUrl();
            $homeDeliveryApi = $hostURL.$deliveryApi;
            $language = $this->_homeDeliveryData->getCurrentStoreLanguage();

            $requestData['channelid'] = $this->_homeDeliveryData->getHomeDeliveryChannelId();
            $requestCustomerLocation['latitude'] = 33.31777665765339;
            $requestCustomerLocation['longitude'] = 44.363944572642886;
            $requestData['customer_location'] = $this->_json->serialize($requestCustomerLocation);
            $requestData['lang'] = $language;
            $date = $this->_timezoneInterface->date()->format(self::FORMAT_DATE_TIME); // current date
            $exDeliveryDataTime = $this->_date->date(self::FORMAT_DATE_TIME, strtotime($date." +7 days")); //date after 7 days
            $this->saveLog($exDeliveryDataTime);
            $requestData['expected_delivery_datetime'] = $exDeliveryDataTime;
            $requestDataJson = $this->_json->serialize($requestData);
            $this->saveLog('Requested Data');
            $this->saveLog($requestDataJson);

            $headers = [
                'Authorization: '.$authToken,
                'x-apikey: '.$merchantApiKey,
                'Content-Type: application/json; charset=utf-8',
                'Content-Length: '.strlen($requestDataJson)
            ];

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $homeDeliveryApi,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 1,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $requestDataJson,
                CURLOPT_HTTPHEADER => $headers
            ));
            $response = curl_exec($curl);
            $this->saveLog("Response");
            $this->saveLog($response);
            $error = curl_error($curl);
            $this->saveLog("Error");
            $this->saveLog($error);
            
            if ($error) {
                return $returnData;
            } else {
                if ($response) {
                    $responseDataDecoded = $this->_json->unserialize($response);
                    $this->saveLog("Response Decoded");
                    $this->saveLog($responseDataDecoded);
                    if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                        $returnData['isAvailable'] = true;
                        $returnData['shipping_cost'] = $responseDataDecoded['resultcode']['Result']['delivery_fee'];
                        return $returnData;
                    } else {
                        return $returnData;
                    }
                } else {
                    return $returnData;
                }
            }
        } catch (\Exception $e) {
            $this->saveLog("Home Delivery Api Exception");
            $this->saveLog($e);
            return $returnData;
        }
    }

    /**
     * Print log
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/HomeDeliveryApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Request data model => '.print_r($data, true));
    }
}
