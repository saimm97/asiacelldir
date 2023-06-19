<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Controller\Index;

use Magento\Framework\App\Action\Context;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\Curl;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Customer\Model\Session;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;

/**
 * Search Vanity Number
 */
class Getnumbers extends \Magento\Framework\App\Action\Action
{
    /**
     * @var ResultFactory 
     */
    protected $resultFactory;

    /**
     * @var PsrLoggerInterface
     */
    private $logger;
    
    /**
     * @var ManagerInterface
     */
    protected $messageManager;

    /**
     * @var Curl
     */
    private $_curlClient;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var Session
     */
    protected $_customerSession;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @param Context $context
     * @param ResultFactory $resultFactory,
     * @param PsrLoggerInterface $logger,
     * @param ManagerInterface $messageManager,
     * @param Curl $curlClient
     * @param GeneralConfig $generalConfigHelper,
     * @param Session $customerSession
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     */
    public function __construct(
        Context $context,
        ResultFactory $resultFactory,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        Curl $curlClient,
        GeneralConfig $generalConfigHelper,
        Session $customerSession,
        Json $json,
        SimPurchaseData $simPurchaseHelperData
    ) {
        $this->resultFactory = $resultFactory;
        $this->logger = $logger;
        $this->messageManager = $messageManager;
        $this->_curlClient = $curlClient;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_customerSession = $customerSession;
        $this->_json = $json;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        parent::__construct($context);
    }

    /**
     * Find the vanity number based on given input
     */
    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $validatePostData = $this->_validatePostData($data);
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if ($this->getRequest()->isPost() && $validatePostData) {
                try {
                    $response = [];
                    $requestData = $this->getRequest()->getParams();
                    $response = $this->getAvailableNumbers($requestData);
                    $resultJson->setData(
                        [
                            "success" => true,
                            "message" => $response
                        ]
                    );
                } catch (LocalizedException $e) {
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                } catch (\Exception $e) {
                    $this->logger->critical('Aisacell GetNumbers error');
                    $this->logger->critical($e);
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                }
        } else {
            $message = __('Something went wrong with your request. Please try again later.');
            $this->messageManager->addErrorMessage($message);
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => $message
                ]
            );
        }

        return $resultJson;
    }

    /**
     * Validate post data with required params
     * 
     * @return boolean
     */
    protected function _validatePostData($data)
    {
        $validate = true;
        if (isset($data['number_type']) && trim($data['number_type']) === '') {
            $validate = false;
        }
        if (isset($data['product_id']) && trim($data['product_id']) === '') {
            $validate = false;
        }
        if (isset($data['number_search']) && trim($data['number_search']) === '') {
            $validate = false;
        }
        return $validate;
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
        }
        return $msisdn;
    }

    /**
     * Get available numbers
     */
    public function getAvailableNumbers($params = [])
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SearchNumbersApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('getAvailableNumbers');
        $this->logger->debug('getAvailableNumbers');

        $result = [];
        $requestData = [];
        $responseData = [];
        try {
            if (is_array($params) && !empty($params)) {
                $this->logger->debug('params');
                $this->logger->debug(print_r($params, true));
                if (isset($params['number_search']) && trim($params['number_search']) != '') {
                    $token = $this->_generalConfigHelper->getGeneratedToken();
                    $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                    $authToken = "Bearer ".$token;
                    $hostURL = $this->_generalConfigHelper->getHostURL();
                    $searchAPI = $this->_simPurchaseHelperData->getSearchAvailableNumberApiUrl();
                    $searchNumberAPI = $hostURL.$searchAPI;
    
                    $requestData['msisdn'] = $this->getCustomerNumber();
                    $requestData['action'] = $this->_simPurchaseHelperData->getSearchAvailableNumberAction();
                    $requestData['submsisdn'] = $params['number_search'];
                    $requestData['classid'] = "null";
                    $requestData['page'] = $this->_simPurchaseHelperData->getSearchAvailableNumberPage();
                    $requestData['limit'] = $this->_simPurchaseHelperData->getSearchAvailableNumberLimit();
                    $requestData['channelid'] = $this->_simPurchaseHelperData->getSearchAvailableNumberChannelId();
                    $requestDataJson = $this->_json->serialize($requestData);
    
                    $headers = [
                        'Authorization: '.$authToken,
                        'x-apikey: '.$merchantApiKey,
                        'Content-Type: application/json; charset=utf-8',
                        'Content-Length: '.strlen($this->_json->serialize($requestDataJson))
                    ];
                    
                    $this->_curlClient->setOption(CURLOPT_RETURNTRANSFER, 1);
                    $this->_curlClient->setOption(CURLOPT_ENCODING, "");
                    $this->_curlClient->setOption(CURLOPT_MAXREDIRS, 10);
                    $this->_curlClient->setOption(CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
                    $this->_curlClient->setTimeout(1);
                    $this->_curlClient->setHeaders($headers);
                    $this->_curlClient->post($searchNumberAPI, $requestDataJson);
                    $response = $this->_curlClient->getBody();
                    $logger->info($response);
                    $responseDataDecoded = $this->_json->unserialize($requestData);
                    $logger->info($responseDataDecoded);
                    if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                        foreach ($responseDataDecoded['Result'] as $key => $availableNumber) {
                            $responseData[$key]['CLASS_ID'] = $availableNumber['CLASS_ID'];
                            $responseData[$key]['CLASS_NAME'] = $availableNumber['CLASS_NAME'];
                            $responseData[$key]['CLASS_NAME_EN'] = $availableNumber['CLASS_NAME_EN'];
                            $responseData[$key]['CLASS_NAME_AR'] = $availableNumber['CLASS_NAME_AR'];
                            $responseData[$key]['CLASS_NAME_KU'] = $availableNumber['CLASS_NAME_KU'];
                            $responseData[$key]['msisdn'] = $availableNumber['msisdn'];
                        }
                    }
                }
            }
            $logger->info($responseData);
            return $responseData;
        } catch (\Exception $e) {
            $this->logger->critical('getAvailableNumbers Error message', ['exception' => $e]);
            $logger->info("getAvailableNumbers Error message", ['exception' => $e]);
        }
        $availableNumbers = [
            "Result" => [
                ["CLASS_ID" => 6.0, "CLASS_NAME" => "Regular-Normal", "CLASS_NAME_EN" => "Regular Line", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021391"],
                ["CLASS_ID" => 209.0, "CLASS_NAME" => "Gold", "CLASS_NAME_EN" => "Gold", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021392"],
                ["CLASS_ID" => 768.0, "CLASS_NAME" => "Platinum", "CLASS_NAME_EN" => "Platinum", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021393"],
                ["CLASS_ID" => 211.0, "CLASS_NAME" => "Yakoot", "CLASS_NAME_EN" => "Yakoot", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021394"],
                ["CLASS_ID" => 8.0, "CLASS_NAME" => "YoozRegular", "CLASS_NAME_EN" => "Yooz", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021395"],
                ["CLASS_ID" => 9.0, "CLASS_NAME" => "YoozSilver", "CLASS_NAME_EN" => "Silver YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021396"],
                ["CLASS_ID" => 10.0, "CLASS_NAME" => "Gold", "CLASS_NAME_EN" => "Gold YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021397"],
                ["CLASS_ID" => 11.0, "CLASS_NAME" => "YoozGold+", "CLASS_NAME_EN" => "Gold+ YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021398"],
                ["CLASS_ID" => 12.0, "CLASS_NAME" => "YoozPlatinum", "CLASS_NAME_EN" => "Platinum YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021399"],
                ["CLASS_ID" => 13.0, "CLASS_NAME" => "YoozPlatinum+", "CLASS_NAME_EN" => "Platinum+ YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021491"],
                ["CLASS_ID" => 14.0, "CLASS_NAME" => "YoozYaqoot", "CLASS_NAME_EN" => "Yaqoot YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021492"],
                ["CLASS_ID" => 15.0, "CLASS_NAME" => "YoozYaqoot+", "CLASS_NAME_EN" => "Yaqoot+ YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021493"],
                ["CLASS_ID" => 16.0, "CLASS_NAME" => "YoozYaqoot++", "CLASS_NAME_EN" => "Yaqoot++ YOOZ", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021494"],
                ["CLASS_ID" => 13600.0, "CLASS_NAME" => "EliteRegular", "CLASS_NAME_EN" => "EliteRegular", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021495"],
                ["CLASS_ID" => 13601.0, "CLASS_NAME" => "EliteSilver", "CLASS_NAME_EN" => "EliteSilver", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021496"],
                ["CLASS_ID" => 13602.0, "CLASS_NAME" => "EliteGold", "CLASS_NAME_EN" => "EliteGold", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021497"],
                ["CLASS_ID" => 13603.0, "CLASS_NAME" => "EliteGold+", "CLASS_NAME_EN" => "EliteGold+", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021498"],
                ["CLASS_ID" => 13604.0, "CLASS_NAME" => "ElitePlatinum", "CLASS_NAME_EN" => "ElitePlatinum", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021499"],
                ["CLASS_ID" => 13605.0, "CLASS_NAME" => "ElitePlatinum+", "CLASS_NAME_EN" => "ElitePlatinum+", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021500"],
                ["CLASS_ID" => 13609.0, "CLASS_NAME" => "EliteUpfrontPlatinum", "CLASS_NAME_EN" => "EliteUpfrontPlatinum", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021501"],
                ["CLASS_ID" => 13606.0, "CLASS_NAME" => "EliteYakoot", "CLASS_NAME_EN" => "EliteYakoot", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021502"],
                ["CLASS_ID" => 13607.0, "CLASS_NAME" => "EliteYakoot+", "CLASS_NAME_EN" => "EliteYakoot+", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021503"],
                ["CLASS_ID" => 13608.0, "CLASS_NAME" => "EliteYakoot++", "CLASS_NAME_EN" => "EliteYakoot++", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021504"],
                ["CLASS_ID" => 13611.0, "CLASS_NAME" => "EliteUpfrontYaqoot", "CLASS_NAME_EN" => "Elite 120 yearly Yaqoot", "CLASS_NAME_AR" => "", "CLASS_NAME_KU" => "", "msisdn" => "60021505"],
            ]
        ];
        if (isset($availableNumbers['Result']) && !empty($availableNumbers['Result'])) {
            foreach ($availableNumbers['Result'] as $key => $availableNumber) {
                $responseData[$key]['CLASS_ID'] = $availableNumber['CLASS_ID'];
                $responseData[$key]['CLASS_NAME'] = $availableNumber['CLASS_NAME'];
                $responseData[$key]['CLASS_NAME_EN'] = $availableNumber['CLASS_NAME_EN'];
                $responseData[$key]['CLASS_NAME_AR'] = $availableNumber['CLASS_NAME_AR'];
                $responseData[$key]['CLASS_NAME_KU'] = $availableNumber['CLASS_NAME_KU'];
                $responseData[$key]['msisdn'] = $availableNumber['msisdn'];
            }
        }
        return $responseData;
        
            /*$apiUrl = '';
            $xml_post_string = '';
            /* if (isset($params['number_search']) && trim($params['number_search']) != '') {
                $queryParam = "MNM_MOBILE_NUMBER LIKE '%".$params['number_search']."%'";
                $xml = new \SimpleXMLElement($xml_post_string);
                $nmOpts = $xml->getNamespaces(true);
                $xml->registerXPathNamespace('ser', $nmOpts['ser']);
                $child = $xml->xpath('//ser:getAvailableNumbersBeanIn')[0]->addChild('ser:QUERY_PATTERN', $queryParam);
                $xml_post_string = $xml->asXML();
            } */
            /*try {
                $response = '';
                $logger->info('apiUrl');
                $logger->info($apiUrl);
                $logger->info('xml_post_string');
                $logger->info($xml_post_string);
                /* $this->curlClient->addHeader("Content-Type", "text/xml");
                $this->curlClient->post($apiUrl, $xml_post_string);
                $response = $this->curlClient->getBody(); */
                /*$logger->info('response');
                $logger->info($response);
                    $response = '<env:Envelope xmlns:env="http://schemas.xmlsoap.org/soap/envelope/">
                        <env:Header/>
                        <env:Body>
                            <GetAvailableNumbersResponse xmlns="http://services.nil.wataniya.com/">
                                <getAvailableNumbers>
                                    <listOfAvailableNumbers>
                                        <AvailableNumbers MSISDN="60021391" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="60026753" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="65589831" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="66904132" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="67016775" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="67019730" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649391" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649392" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649393" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649394" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649395" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649396" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649397" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649398" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649399" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649490" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649491" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649492" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649493" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649494" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649495" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649496" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649497" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649498" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649499" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649590" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649591" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649592" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649593" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649594" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649595" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649596" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649597" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649598" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649599" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649690" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649691" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649692" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649693" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649694" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649695" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649696" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649697" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649698" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649699" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <Status>SUCCESS</Status>
                                        <ErrorCode>NIL1001</ErrorCode>
                                        <ErrorMessage>Positive NMS Response - Order(s) can be processed sucessfully.</ErrorMessage>
                                    </listOfAvailableNumbers>
                                </getAvailableNumbers>
                            </GetAvailableNumbersResponse>
                        </env:Body>
                    </env:Envelope>';

                if ($response != '') {
                    $doc = new \DOMDocument();
                    $doc->loadXML($response);
                    $availableNumbers = $doc->getElementsByTagName("AvailableNumbers");
                    $i = 0;
                    foreach ($availableNumbers as $availableNumber) {
                        $result[$i]['msisdn'] = $availableNumber->getAttribute('MSISDN');
                        $result[$i]['price'] = $availableNumber->getAttribute('PRICE');
                        $i++;
                    }
                    shuffle($result);
                }
                $logger->info('reserveRandomNumber: '.$reserveRandomNumber);
                if (is_array($result) && !empty($result) && $reserveRandomNumber && $routerProduct) {
                    $s = 1;
                    $selectedNumber = '';
                    foreach ($result as $availableNumber) {
                        $reserveNumResponse = '';
                        $logger->info('availableNumber');
                        $logger->info('availableNumber: '.$availableNumber['msisdn']);
                        $logger->info('s: '.$s);
                        if ($s <= 1) {
                            $params['additional_number'] = $availableNumber['msisdn'];
                            $reserveNumResponse = $this->getAdditionalReservednumber($params);
                            $logger->info('reserveNumResponse');
                            $logger->info(print_r($reserveNumResponse, 1));
                            if (is_array($reserveNumResponse) && !empty($reserveNumResponse) && isset($reserveNumResponse['status']) && $reserveNumResponse['status'] != 'FAILED') {
                                $selectedNumber = $availableNumber['msisdn'];
                                $s++;
                            }
                        } else {
                            break;
                        }
                    }
                    $logger->info('selectedNumber == '.$selectedNumber);
                    if (trim($selectedNumber) != '') {
                        $result['reserved_number'] = $selectedNumber;
                    }
                }
            } catch (\Exception $e) {
                $this->logger->critical('getAvailableNumbers Error message', ['exception' => $e]);
                $logger->info('getAvailableNumbers Error message', ['exception' => $e]);
            }
        }
        $logger->info('+++++++++++++++++++++++++++++++++++++');

        return $result;*/
    }
}