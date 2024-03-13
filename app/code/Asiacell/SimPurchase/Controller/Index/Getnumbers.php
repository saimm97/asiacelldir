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
        $responseData = [];
        try {
            if (is_array($params) && !empty($params)) {
                $this->logger->debug('params');
                $this->logger->debug(print_r($params, true));
                $hostURL = $this->_generalConfigHelper->getHostURL();
                $searchAPI = $this->_simPurchaseHelperData->getSearchAvailableNumberApiUrl();
                $searchNumberAPI = $hostURL.$searchAPI;
                $msisdn = $this->_generalConfigHelper->getCustomerNumber();
                if (isset($params['number_search']) && trim($params['number_search']) != '') {
                    if($params['number_search'] == 'null'){
                        $action = 'ODP_GET_VANITY_LIST';
                     }else{
                        $action = $this->_simPurchaseHelperData->getSearchAvailableNumberAction();
                     }
                    $api_request = '{
                        "msisdn": "'.$msisdn.'",
                        "action":  "'. $action .'",
                        "submsisdn": "'.$params['number_search'].'",
                        "classid": "'.$params['classid'].'",
                        "page": "'. $this->_simPurchaseHelperData->getSearchAvailableNumberPage() .'",
                        "limit": "'. $this->_simPurchaseHelperData->getSearchAvailableNumberLimit() .'",
                        "channelid": "'. $this->_simPurchaseHelperData->getSearchAvailableNumberChannelId() .'"
                    }';
                    $numberResponse = $this->_generalConfigHelper->callAPIRequest($searchNumberAPI, $api_request);
                    //$this->saveLog("Number Response");
                    //$this->saveLog($numberResponse);
                    $responseDataDecoded = (array)json_decode($numberResponse);
                    $this->saveLog($responseDataDecoded);
                    $result = (array)$responseDataDecoded['Result'];
                    $temp = (array)$result['s:Envelope'];
                    $temp2 = (array)$temp['s:Body']->BwfRQResponse->BwfRQResult;
                    $numData = (array)$temp2['a:RESPONSE_RESULT'];
                    $totalnumber = (array)json_decode($numData[0]);

                    // Get chargin fee api
                    $chargingFeeApi = $this->_simPurchaseHelperData->getSearchNumberChargingFeeApiUrl();
                    $chargingFeeApiUrl = $hostURL.$chargingFeeApi;
                    $chargingFeeOperationName = $this->_simPurchaseHelperData->getSearchNumberChargingFeeOperationName();
                    $chargingFeeProductId = $this->_simPurchaseHelperData->getSearchNumberChargingFeeProductId();
                    $chargingFeeChannelId = $this->_simPurchaseHelperData->getSearchNumberChargingFeeChannelId();

                    $regularSimClassIdsTemp = $this->_simPurchaseHelperData->getChargingFeeRegularClassSimIds();
                    $regularSimClassIds = (explode(",", $regularSimClassIdsTemp));
                    if (in_array($params['classid'], $regularSimClassIds)) {
                        $chargingFeeChannelId = $this->_simPurchaseHelperData->getChargingFeeChannelIdForRegularClass();
                    }
                    $chargingFeeOriginNodeType = $this->_simPurchaseHelperData->getSearchAvailableNumberChannelId();
                    $charginFeeApiRequest = '{
                        "msisdn": "'.$msisdn.'",
                        "operation_name": "'. $chargingFeeOperationName .'",
                        "product_id": "'.$chargingFeeProductId.'",
                        "channelid": "'.$chargingFeeChannelId.'",
                        "origin_node_type": "'.$chargingFeeOriginNodeType.'",
                        "extra_data": { "sub_product_name": "'.$params['classname'].'"}
                    }';
					$this->saveLog($charginFeeApiRequest);
                    $charginFeeResponse = $this->_generalConfigHelper->callAPIRequest($chargingFeeApiUrl, $charginFeeApiRequest);
                    $chFeeDataDecoded = json_decode($charginFeeResponse);
                    $this->saveLog("Charging Fee Response");
                    $this->saveLog($chFeeDataDecoded);
                    $chTemp1 = (array)$chFeeDataDecoded->Result->extra_data;
                    $chSimFullPrice = ($chTemp1[0]->purchase->fee)/1000;
                    $chSimReservationPrice = ($chTemp1[0]->reservation->fee)/1000;

                    foreach($totalnumber['Data'] as $key => $number){
                        $responseData[$key]['msisdn'] = $number->MSISDN;
                        $responseData[$key]['class_id'] = $number->CLASS_ID;
                        $SimFullPrice = '';
                        if ($chSimFullPrice !== '') {
                            $responseData[$key]['price'] = $chSimFullPrice;
                            $SimFullPrice = $chSimFullPrice;
                        } else {
                            $responseData[$key]['price'] = $number->PRICE;
                            $SimFullPrice = $number->PRICE;
                        }
                        $reservation_price = '';   
                        if ($chSimReservationPrice !== '') {
                            $responseData[$key]['reservation_price'] = $chSimReservationPrice;
                            $reservation_price = $chSimReservationPrice;
                        } else {
                            $responseData[$key]['reservation_price'] = $number->RESERVATION_FEE;
                            $reservation_price = $number->RESERVATION_FEE;
                        }
                        //echo "$number->MSISDN||$number->PRICE||$number->RESERVATION_FEE#";exit;
                        $responseData[$key]['product_session_id'] = $this->_generalConfigHelper->encodePrice("$number->MSISDN||$SimFullPrice||$reservation_price#");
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
            "Result" => []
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
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SearchNumbersApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('NumberReservation: => ' . print_r($data, true));
    }
}