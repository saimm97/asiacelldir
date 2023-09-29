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

/**
 * Delivery Shop
 */
class DeliveryDistrict extends \Magento\Framework\App\Action\Action
{
    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var ResultFactory
     */
    protected $_resultFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @param Context $context
     * @param GeneralConfig $generalConfigHelper
     * @param ResultFactory $resultFactory
     * @param Json $josn
     */
    public function __construct(
        Context $context,
        GeneralConfig $generalConfigHelper,
        ResultFactory $resultFactory,
        Json $josn,
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_resultFactory = $resultFactory;
        $this->_json = $josn;
        parent::__construct($context);
    }

    /**
     * Find the vanity number based on given input
     */
    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $resultJson = $this->_resultFactory->create(ResultFactory::TYPE_JSON);
        if (isset($data['shopId']) && $data['shopId'] != '') {
            $language = $this->_generalConfigHelper->getLanguageCode();
            $this->saveLog("Started Execution");
            $requestData = [];
            $responseData = [];
            $token = $this->_generalConfigHelper->getGeneratedToken();
            $authToken = "Bearer ".$token;
            $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
            $hostURL = $this->_generalConfigHelper->getHostURL();
            $deliveryDestrictAPI = '/v1/apigee/tbldelivery/deliverydistricts';
            $asiacellDeliveryDestrictAPI = $hostURL.$deliveryDestrictAPI;
    
            $requestData['shopid'] = $data['shopId'];
            $requestData['channelid'] = $this->_generalConfigHelper->getChannelId();
            $requestDataJson = $this->_json->serialize($requestData);
            $this->saveLog("Requested Data");
            $this->saveLog($requestDataJson);
    
            $headers = [
                'Authorization: '.$authToken,
                'x-apikey: '.$merchantApiKey,
                'Content-Type: application/json; charset=utf-8'
            ];
    
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $asiacellDeliveryDestrictAPI,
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
                $resultData[0]["district_id"] = '';
                if ($language == 'en') {
                    $resultData[0]["district_name"] = 'Select Delivery District';
                }
                if ($language == 'ar') {
                    $resultData[0]["district_name"] = 'حدد منطقة التسليم';
                }
                if ($language == 'ku') {
                    $resultData[0]["district_name"] = 'ناوچەی گەیاندن هەڵبژێرە';
                }
                $responseDataDecoded = $this->_json->unserialize($response);
                $this->saveLog('Response Data Unserialized');
                $this->saveLog($responseDataDecoded);
                if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'Success') {
                    $allDistrictData = $responseDataDecoded['Result'];
                    if (!empty($allDistrictData)) {
                        $index = 0;
                        foreach ($allDistrictData as $key => $shopData) {
                            $index++;
                            $deliveryDistrictName = $shopData['name'];
                            $deliveryDistrictLocation = $shopData['location'];
                            if ($language == 'en') {
                                $resultData[$index]['district_id'] = $shopData["id"];
                                $resultData[$index]['district_name'] = $deliveryDistrictName['en'];
                            }
                            if ($language == 'ar') {
                                $resultData[$index]['district_id'] = $shopData["id"];
                                $resultData[$index]['district_name'] = $deliveryDistrictName['ar'];
                            }
                            if ($language == 'ku') {
                                $resultData[$index]['district_id'] = $shopData["id"];
                                $resultData[$index]['district_name'] = $deliveryDistrictName['ku'];
                            }
                            $resultData[$index]['latitude'] = $deliveryDistrictLocation['latitude'];
                            $resultData[$index]['longitude'] =$deliveryDistrictLocation['longitude'];
                        }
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
                    "message" => "Delivery shopid is required"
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
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/DeliveryDestrict.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Delivery Destrict => ' . print_r($data, true));
    }
}
