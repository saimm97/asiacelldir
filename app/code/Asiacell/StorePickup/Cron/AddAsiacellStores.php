<?php
/**
 * @category   Asiacell
 * @package    Asiacell_StorePickup
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\StorePickup\Cron;

use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\StorePickup\Helper\StorePickupHelper;
use Magedelight\Storepickup\Model\StorelocatorFactory;

class AddAsiacellStores
{
    /**
     * @var GeneralConfig
     */
    private $_generalConfigHelper;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var StorePickupHelper
     */
    protected $_storePickupHelper;

    /**
     * @var StorelocatorFactory
     */
    protected $_storelocatorFactory;

    /**
     * @param eneralConfig $generalConfigHelper
     * @param Json $josn
     * @param StorePickupHelper $storePickupHelper
     * @param StorelocatorFactory $storelocatorFactory 
     */
    public function __construct(
        GeneralConfig $generalConfigHelper,
        Json $josn,
        StorePickupHelper $storePickupHelper,
        StorelocatorFactory $storelocatorFactory

    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $josn;
        $this->_storePickupHelper = $storePickupHelper;
        $this->_storelocatorFactory = $storelocatorFactory;
    }

    /**
     * Generate Token every 15 minute
     *
     * @return void
     */
    public function execute()
    {
        $this->saveLog("Started Execution");
        $requestData = [];
        $responseData = [];
        $token = $this->_generalConfigHelper->getGeneratedToken();
        $authToken = "Bearer ".$token;
        $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
        $hostURL = $this->_generalConfigHelper->getHostURL();
        $shopAPI = $this->_storePickupHelper->getAsiacellShopApiUrl();
        $asiacellShopAPI = $hostURL.$shopAPI;

        $requestData['channelid'] = $this->_generalConfigHelper->getChannelId();
        $requestDataJson = $this->_json->serialize($requestData);
        $this->saveLog("Requested Data");
        $this->saveLog($requestDataJson);

        $headers = [
            'Authorization: '.$authToken,
            'x-apikey: '.$merchantApiKey,
            'Content-Type: application/json; charset=utf-8',
            'Content-Length: '.strlen($requestDataJson)
        ];

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $asiacellShopAPI,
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
        $this->saveLog('Response Data Json');
        $this->saveLog($response);
        $error = curl_error($curl);

        if ($error) {
            $this->saveLog('Response Data Error');
            $this->saveLog($error);
        }
        if ($response) {
            $responseDataDecoded = $this->_json->unserialize($response);
            $this->saveLog('Response Data Unserialized');
            $this->saveLog($responseDataDecoded);
            if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                try {
                    $model = $this->_storelocatorFactory->create();
                    $storelocatorCollection = $model->getCollection();
                    $storelocatorCollection->addFieldToSelect(['shopid']);
                    $shopIds = $storelocatorCollection->getData();
                    /* $testJson = '{
                        "resultcode": 0,
                        "resultdesc": "successfully",
                        "Id": "7601a55849b546458a63cbd8d37b63f2",
                        "Result": [
                            {"id":11020,"open":true,"name":{"ar":"متجر اسيا سليمانية","en":"ASIA store / Sulaymaniyah","ku":"ASIA store / Sulaymaniyah","sw":null},"city_id":5013,"city":{"ar":"سليمانية","en":"Sulaymaniyah","ku":"سلێمانیە","sw":null},"location":{"latitude":33.29492306856662,"longitude":44.430303764775836}},
                            {"id":10817,"open":true,"name":{"ar":"متجر اسيا بغداد","en":"ASIA store / Baghdad","ku":"ASIA store / Baghdad","sw":null},"city_id":1,"city":{"ar":"بغداد","en":"Baghdad","ku":"به غدا","sw":null},"location":{"latitude":33.29492306856662,"longitude":44.430303764775836}},
                            {"id":11015,"open":true,"name":{"ar":"متجر اسيا نجف","en":"ASIA store / Najaf","ku":"ASIA store / Najaf","sw":null},"city_id":5007,"city":{"ar":"نجف","en":"Al Najaf","ku":"نجف","sw":null},"location":{"latitude":33.29492306856662,"longitude":44.430303764775836}}
                        ]
                    }';
                    $responseDataDecoded = $this->_json->unserialize($testJson); */
                    //$this->saveLog($responseDataDecoded);
                    $storesResult = $this->prepareData($responseDataDecoded, $shopIds);
                    if (!empty($storesResult)) {
                        foreach ($storesResult as $store) {
                            $storeLocator = $this->_storelocatorFactory->create();
                            $storeLocator->loadPost($store);
                            $storeLocator->save();
                            $this->saveLog("Store has been saved.");
                            $this->saveLog($model->getData());
                        }
                    }
                } catch (LocalizedException $e) {
                    $this->saveLog("Localized Error");
                    $this->saveLog($e->getMessage());
                } catch (\Exception $e) {
                    $this->saveLog("Exception");
                    $this->saveLog($e->getMessage());
                    $this->saveLog($e);
                }
            }
        }
    }

    /**
     * Prepare data
     *
     * @param mixed $data
     * @return mixed
     * @throws \Exception
     */
    protected function prepareData($data, $shopIds)
    {
        $resultData = [];
        $this->saveLog("Response Data");
        $this->saveLog($data);
        if (isset($data['Result'])) {
            //$allShopData = $this->_json->unserialize($data['Result']);
            $allShopData = $data['Result'];
            $this->saveLog("Rsult all shop data");
            $this->saveLog($allShopData);
            foreach ($allShopData as $key => $shopData) {
                if (isset($shopData["id"])) {
                    if (!empty($shopIds)) {
                        foreach ($shopIds as $shopId) {
                            if ($shopId['shopid'] == $shopData["id"]) {
                                $this->saveLog($shopData);
                                unset($allShopData[$key]);
                            }
                        }
                    }
                }
            }

            $this->saveLog("Shop data after filter");
            $this->saveLog($allShopData);
            //exit;
            if (!empty($allShopData)) {
                foreach ($allShopData as $key => $shopData) {
                    if (isset($shopData["id"])) {
                        $resultData[$key]['shopid'] = $shopData["id"];
                    }
                    if (isset($shopData["open"])) {
                        $resultData[$key]['is_active'] = (boolean)$shopData["open"];
                    }
                    if (isset($shopData["name"])) {
                        //$storeName = $this->_json->unserialize($shopData['name']);
                        $storeName = $shopData['name'];
                        if (isset($storeName['en'])) {
                            $resultData[$key]['storename'] = $storeName['en'];
                            $resultData[$key]['address'] = $storeName['en'];
                            $urlKey = preg_replace('/\s+/', ' ', strtolower($storeName['en']));
                            $urlKey = str_replace(array( '\'', '/', '"', ',' , ';', '<', '>' ), '', $urlKey);
                            $urlKey = str_replace(" ", '-', $urlKey);
                            $urlKey = str_replace(" ", '', $urlKey);
                            $urlKey = str_replace("--", '-', $urlKey);
                            $resultData[$key]['url_key'] = $urlKey;
                            $storeEmail = str_replace("-", '', $urlKey);
                            $resultData[$key]['storeemail'] = $storeEmail."@asiacell.com";
                        }
                        if (isset($storeName['ar'])) {
                            $resultData[$key]['storename_ar'] = $storeName['ar'];
                        }
                        if (isset($storeName['ku'])) {
                            $resultData[$key]['storename_ku'] = $storeName['ku'];
                        }
                    }
                    if (isset($shopData["city"])) {
                        //$storeCity = $this->_json->unserialize($shopData['city']);
                        $storeCity = $shopData['city'];
                        if (isset($storeCity['en'])) {
                            $resultData[$key]['city'] = $storeCity['en'];
                        }
                        if (isset($storeCity['ar'])) {
                            $resultData[$key]['city_ar'] = $storeCity['ar'];
                        }
                        if (isset($storeCity['ku'])) {
                            $resultData[$key]['city_ku'] = $storeCity['ku'];
                        }
                    }
                    if (isset($shopData["city_id"])) {
                        $resultData[$key]['city_id'] = $shopData['city_id'];
                    }
                    if (isset($shopData["location"])) {
                        //$location = $this->_json->unserialize($shopData['location']);
                        $location = $shopData['location'];
                        if (isset($location['latitude'])) {
                            $resultData[$key]['latitude'] = $location['latitude'];
                        }
                        if (isset($location['longitude'])) {
                            $resultData[$key]['longitude'] = $location['longitude'];
                        }
                    }
                    $resultData[$key]['conditions_serialized'] = json_encode(array(
                        "type" => "Magento\\CatalogRule\\Model\\Rule\\Condition\\Combine",
                        "attribute" => null,
                        "operator"=> null,
                        "value" => "1",
                        "is_value_processed"=> null,
                        "aggregator" => "all"
                    ));
                    $resultData[$key]['_first_store_id'] = 0;
                    $resultData[$key]['store_code'] = "admin";
                    $resultData[$key]['store_ids'][0] = 0;
                    $resultData[$key]['country_id'] = 'IQ';
                }
                $this->saveLog("Before return result data");
                $this->saveLog($resultData);
            }
        }
        return $resultData;
    }
    
    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/AddAsiacellStoreAPI.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Add Asiacell Stores => ' . print_r($data, true));
    }
}
