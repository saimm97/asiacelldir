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
class DeliveryShop extends \Magento\Framework\App\Action\Action
{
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
        $resultJson = $this->_resultFactory->create(ResultFactory::TYPE_JSON);
        $language = $this->_generalConfigHelper->getLanguageCode();
        $data = $this->getRequest()->getPost();
        $this->saveLog("Started Execution");
        $requestData = [];
        $responseData = [];
        $token = $this->_generalConfigHelper->getGeneratedToken();
        //$authToken = "Bearer ".$token;
        $authToken = "Bearer AfQloZDwmxoeQ7PANXC0pN7LvQ9z";
        $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
        $hostURL = $this->_generalConfigHelper->getHostURL();
        $deliveryShopAPI = '/v1/apigee/tbldelivery/deliveryshop';
        $asiacellDeliveryShopAPI = $hostURL.$deliveryShopAPI;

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
            CURLOPT_URL => $asiacellDeliveryShopAPI,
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
            $resultData[0]["shop_id"] = '';
            if ($language == 'en') {
                $resultData[0]["delivery_shop_name"] = 'Select Delivery Shop';
            }
            if ($language == 'ar') {
                $resultData[0]["delivery_shop_name"] = 'حدد محل التسليم';
            }
            if ($language == 'ku') {
                $resultData[0]["delivery_shop_name"] = 'کۆگای گەیاندن هەڵبژێرە';
            }
            $responseDataDecoded = $this->_json->unserialize($response);
            $this->saveLog('Response Data Unserialized');
            $this->saveLog($responseDataDecoded);
            if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'Success') {
                $allShopData = $responseDataDecoded['Result'];
                if (!empty($allShopData)) {
                    $index = 0;
                    foreach ($allShopData as $key => $shopData) {
                        $index++;
                        $deliveryShopName = $shopData['name'];
                        if ($language == 'en') {
                            $resultData[$index]['shop_id'] = $shopData["id"];
                            $resultData[$index]['delivery_shop_name'] = $deliveryShopName['en'];
                        }
                        if ($language == 'ar') {
                            $resultData[$index]['shop_id'] = $shopData["id"];
                            $resultData[$index]['delivery_shop_name'] = $deliveryShopName['ar'];
                        }
                        if ($language == 'ku') {
                            $resultData[$index]['shop_id'] = $shopData["id"];
                            $resultData[$index]['delivery_shop_name'] = $deliveryShopName['ku'];
                        }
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
        return $resultJson;
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/DeliveryShop.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Delivery Shop => ' . print_r($data, true));
    }
}