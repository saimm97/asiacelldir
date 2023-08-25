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
                if (isset($params['number_search']) && trim($params['number_search']) != '') {
                    $api_request = '{
                        "msisdn": "9647702119995",
                        "action":  "'. $this->_simPurchaseHelperData->getSearchAvailableNumberAction() .'",
                        "submsisdn": "'.$params['number_search'].'",
                        "classid": "'.$params['classid'].'",
                        "page": "'. $this->_simPurchaseHelperData->getSearchAvailableNumberPage() .'",
                        "limit": "'. $this->_simPurchaseHelperData->getSearchAvailableNumberLimit() .'",
                        "channelid": "'. $this->_simPurchaseHelperData->getSearchAvailableNumberChannelId() .'"
                    }';
                    $numberResponse = $this->_generalConfigHelper->callAPIRequest($searchNumberAPI, $api_request);
                    $responseDataDecoded = (array)json_decode($numberResponse);
                    $result = (array)$responseDataDecoded['Result'];
                    $temp = (array)$result['s:Envelope'];
                    $temp2 = (array)$temp['s:Body']->BwfRQResponse->BwfRQResult;
                    $numData = (array)$temp2['a:RESPONSE_RESULT'];
                    $totalnumber = (array)json_decode($numData[0]);
                    foreach($totalnumber['Data'] as $key => $number){
                        $responseData[$key]['msisdn'] = $number->MSISDN;
                        $responseData[$key]['class_id'] = $number->CLASS_ID;
                        $responseData[$key]['price'] = $number->PRICE;
                        $responseData[$key]['reservation_price'] = $number->RESERVATION_FEE;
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
    }
}