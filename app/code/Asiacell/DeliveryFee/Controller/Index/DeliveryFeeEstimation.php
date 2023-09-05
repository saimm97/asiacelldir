<?php
/**
 * @category   Asiacell
 * @package    Asiacell_DeliveryFee
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\DeliveryFee\Controller\Index;

use Magento\Framework\App\Action\Context;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Delivery Shop
 */
class DeliveryFeeEstimation extends \Magento\Framework\App\Action\Action
{
    /**
     * Custom Date and Time format
     */
    const FORMAT_DATE_TIME = 'Y-m-d H:i';

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var ResultFactory
     */
    protected $resultFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @param Context $context
     * @param GeneralConfig $generalConfigHelper
     * @param ResultFactory $resultFactory
     * @param Json $josn
     * @param DateTime $date
     * @param TimezoneInterface $timezoneInterface
     */
    public function __construct(
        Context $context,
        GeneralConfig $generalConfigHelper,
        ResultFactory $resultFactory,
        Json $josn,
        DateTime $date,
        TimezoneInterface $timezoneInterface
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_resultFactory = $resultFactory;
        $this->_json = $josn;
        $this->_date = $date;
        $this->_timezoneInterface = $timezoneInterface;
        parent::__construct($context);
    }

    /**{
                "channelid": "ASIAMALL",
                "customer_location": {"latitude": "35.550359232327","longitude": "45.356290829614"},
                "lang": "en",
                "expected_delivery_datetime": "2023-09-01 15:20",
            }
     * Find the vanity number based on given input
     */
    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $resultJson = $this->_resultFactory->create(ResultFactory::TYPE_JSON);
        if (isset($data['latitude']) && $data['latitude'] != '' && isset($data['longitude']) && $data['longitude'] != '') {
            $language = $this->_generalConfigHelper->getLanguageCode();
            $this->saveLog("Started Execution");
            $requestData = [];
            $responseData = [];
            $date = $this->_timezoneInterface->date()->format(self::FORMAT_DATE_TIME); // current date
            $exDeliveryDataTime = $this->_date->date(self::FORMAT_DATE_TIME, strtotime($date." +3 days")); //date after 3 days

            $token = $this->_generalConfigHelper->getGeneratedToken();
            $authToken = "Bearer ".$token;
            $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
            $hostURL = $this->_generalConfigHelper->getHostURL();
            $deliveryEstimationAPI = '/v1/apigee/tbldelivery/deliveryestimation';
            $asiacellDeliveryEstimationAPI = $hostURL.$deliveryEstimationAPI;

            $requestData = '{
                "channelid": "'.$this->_generalConfigHelper->getChannelId().'",
                "extra_data": {
                    "customer_location":{"latitude": "'.$data['latitude'].'","longitude": "'.$data['longitude'].'"},
                    "lang": "'.$language.'",
                    "expected_delivery_datetime": "'.$exDeliveryDataTime.'"
                }
            }';
            $requestDataJson = trim($requestData);
            $this->saveLog("Requested Data");
            $this->saveLog($requestDataJson);

            $headers = [
                'Authorization: '.$authToken,
                'x-apikey: '.$merchantApiKey,
                'Content-Type: application/json; charset=utf-8'
            ];

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $asiacellDeliveryEstimationAPI,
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
            $this->saveLog('Response Data Json');
            $this->saveLog($response);
            $error = curl_error($curl);

            if ($error) {
                $this->saveLog('Response Data Error');
                $this->saveLog($error);
                $resultJson->setData(
                    [
                        "success" => false,
                        "message" => $error
                    ]
                );
            }
            if ($response) {
                $resultData = [];
                $responseDataDecoded = $this->_json->unserialize($response);
                $this->saveLog('Response Data Unserialized');
                $this->saveLog($responseDataDecoded);
                if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'Success') {
                    $deliveryFeeData = $responseDataDecoded['Result'];
                    if (!empty($deliveryFeeData)) {
                        $resultData['result'] = $deliveryFeeData;
                        //$resultData['delivery_fee'] = $deliveryFeeData["delivery_fee"];
                    }
                    $resultJson->setData(
                        [
                            "success" => true,
                            "message" => $resultData
                        ]
                    );
                } else {
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => "Something went wrong."
                        ]
                    );   
                }
            }
        } else {
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => "Latitude and Longitude are required to estimate delivery"
                ]
            );
        }
        
        return $resultJson;
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/DeliveryEstimatioFee.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Delivery Estimation Fee => ' . print_r($data, true));
    }
}
