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
use Magento\Framework\Message\ManagerInterface;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;

class Checknumber extends \Magento\Framework\App\Action\Action
{
    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;
    /**
     * @var PsrLoggerInterface
     */
    private $_logger;

    /**
     * @var ManagerInterface
     */
    protected $_messageManager;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @param Context $context
     * @param PsrLoggerInterface $logger
     * @param ManagerInterface $messageManager
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     * @param RequestInterface $request
     */
    public function __construct(
        Context $context,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        GeneralConfig $generalConfigHelper,
        Json $json,
        JsonFactory $resultJsonFactory,
        SimPurchaseData $simPurchaseHelperData,
        RequestInterface $request
    ) {
        $this->_logger = $logger;
        $this->_messageManager = $messageManager;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_request = $request;
        parent::__construct($context);
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data) && (isset($data['number']) &&  trim($data['number']) !== '')) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $validatePostData = $this->validatePostData($data);
        $redirectUrl = $this->_simPurchaseHelperData->getBaseUrl();

        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
       
        //if(strstr($_SERVER['HTTP_HOST'],'10.75.164.162') == true){
            //return $resultJson->setData(['is_error' => false,'message' => '' ]);
       // }
        // To unlock Number
        if ($validatePostData) {
            $this->saveLog("Check Request Data");
            $this->saveLog($data);
            try {
                $requestData = [];
                $responseData = [];

                $token = $this->_generalConfigHelper->getGeneratedToken();
                $authToken = "Bearer ".$token;
                $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                $hostURL = $this->_generalConfigHelper->getHostURL();
                $lockUnlockAPI = $this->_simPurchaseHelperData->getNumberLockUnlockApiUrl();
                $numberLockUnlockAPI = $hostURL.$lockUnlockAPI;

                $vanityMsisdn = '964'.$data['number'];
                $requestData = '{
                    "msisdn": "'.$this->_generalConfigHelper->getCustomerNumber().'",
                    "action": "'.$this->_simPurchaseHelperData->getNumberLockAction().'",
                    "extra_data": {"VANITY_MSISDN": "'.$vanityMsisdn.'"},
                    "channelid": "'.$this->_simPurchaseHelperData->getNumberLockUnlockChannelId().'"
                }';
                $requestDataJson = trim($requestData);
                $this->saveLog("Request Data Json");
                $this->saveLog($requestDataJson);

                $headers = [
                    'Authorization: '.$authToken,
                    'x-apikey: '.$merchantApiKey,
                    'Content-Type: application/json; charset=utf-8',
                    'Content-Length: '.strlen($requestDataJson)
                ];

                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => $numberLockUnlockAPI,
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
                $this->saveLog('Response Data Error');
                $this->saveLog($error);

                if ($error) {
                    $resultJson->setData(['is_error' => true,'message' => $error ]);
                } else {
                    if ($response) {
                        $responseDataDecoded = $this->_json->unserialize($response);
                        $this->saveLog($responseDataDecoded);
                        if (isset($responseDataDecoded['resultcode']) && $responseDataDecoded['resultcode'] == '0') {
                            $resultJson->setData(['is_error' => false,'message' => '' ]);
                        } else if (isset($responseDataDecoded['resultcode']) && $responseDataDecoded['resultcode'] == '3744') {
                            $resultJson->setData(['is_error' => true,'message' => $responseDataDecoded['resultdesc']]);
                        }else if (isset($responseDataDecoded['resultcode']) && $responseDataDecoded['resultcode'] == '3742') {
                            $resultJson->setData(['is_error' => true,'message' => $responseDataDecoded['resultdesc']]);
                        } else {
                            $message = __('Your selected number (%1) already locked. Please select other numbers.', $data['number']);
                            $resultJson->setData(['is_error' => true,'message' => $message ]);
                        }
                    } else {
                        $message=__("Something went wrong. Please try again later.");
                        $resultJson->setData(['is_error' => true,'message' => $message ]);
                    }
                }
            } catch (\Exception $e) {
                $this->_messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
                $this->_logger->critical('Number Lock error!');
                $this->_logger->critical($e);
                $this->saveLog('Number Lock Exception!');
                $this->saveLog($e);
                $message = __("%1. Something Went Wrong!. Please try again later.", $e->getMessage());
                $resultJson->setData(['is_error' => true,'message' => $message]);
            }
        } else {
            $message = __("Something went wrong. Please try again later.");
            $resultJson->setData(['is_error' => true,'message' => $message]);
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
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/LockNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Lock Number => ' . print_r($data, true));
    }
}
