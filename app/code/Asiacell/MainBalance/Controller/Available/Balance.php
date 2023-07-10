<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Controller\Available;

use Magento\Framework\App\Action\Context;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Asiacell\MainBalance\Helper\MainBalanceHelper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Available Balance
 */
class Balance extends \Magento\Framework\App\Action\Action
{
    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var MainBalanceHelper
     */
    protected $_mainBalanceHelper;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var ManagerInterface
     */
    protected $_messageManager;

    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;

    /**
     * @param Context $context
     * @param GeneralConfig $generalConfig
     * @param MainBalanceHelper $mainBalanceHelper
     * @param Json $json
     * @param ManagerInterface $messageManager
     * @param JsonFactory $resultJsonFactory
     * @codeCoverageIgnore
     */
    public function __construct(
        Context $context,
        GeneralConfig $generalConfigHelper,
        MainBalanceHelper $mainBalanceHelper,
        Json $json,
        ManagerInterface $messageManager,
        JsonFactory $resultJsonFactory
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_mainBalanceHelper = $mainBalanceHelper;
        $this->_json = $json;
        $this->_messageManager = $messageManager;
        $this->_resultJsonFactory = $resultJsonFactory;
        parent::__construct($context);
    }

    /**
     * Dispatch request
     *
     * @return \Magento\Framework\Controller\ResultInterface
     * @throws Action\NotFoundException
     */
    public function execute()
    {
        try {
            $requestData = [];
            $responseData = [];

            $token = $this->_generalConfigHelper->getGeneratedToken();
            $authToken = "Bearer ".$token;
            $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
            $hostURL = $this->_generalConfigHelper->getHostURL();
            $balanceAPI = $this->_mainBalanceHelper->getMainBalanceApiUrl();
            $balanceAPIUrl = $hostURL.$balanceAPI;

            $requestData['msisdn'] = $this->_generalConfigHelper->getCustomerNumber();
            $requestData['channelid'] = $this->_mainBalanceHelper->getMainBalanceChannelId();
            $requestDataJson = $this->_json->serialize($requestData);

            $headers = [
                'Authorization: '.$authToken,
                'x-apikey: '.$merchantApiKey,
                'Content-Type: application/json; charset=utf-8',
                'Content-Length: '.strlen($requestDataJson)
            ];

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $balanceAPIUrl,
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
            $this->saveLog('Response Data Error');
            $this->saveLog($error);

            $returnData = [];
            if ($error) {
                $returnData['error'] = false;
                $returnData['balance_amount'] = (int)2902000/1000;
            } else {
                if ($response) {
                    $responseDataDecoded = $this->_json->unserialize($response);
                    $this->saveLog($responseDataDecoded);
                    if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                        $balance = $responseDataDecoded['Result']['accountValue1'];
                        $returnData['error'] = false;
                        $returnData['balance_amount'] = $balance/1000;
                    } else {
                        $this->saveLog("Response is generated but not succeed");
                        $returnData['error'] = true;
                    }
                } else {
                    $this->saveLog("Response is not generated");
                    $this->saveLog($response);
                    $returnData['error'] = true;
                }
            }
            return $this->_resultJsonFactory->create()->setData($returnData);
        } catch (\Exception $e) {
            $this->_messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
            $this->saveLog("Exception");
            $this->saveLog($e);
            return $this->_resultJsonFactory->create()->setData(array('error' => true));
        }
    }

    /**
     * @param array 
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/MainBalanceController.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Main Balance Request data model => '.print_r($data, true));
    }
}
