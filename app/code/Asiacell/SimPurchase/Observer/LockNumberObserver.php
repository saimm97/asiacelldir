<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\SimPurchase\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\App\Action\Context;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\HTTP\Client\Curl;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\App\RequestInterface;

class LockNumberObserver implements ObserverInterface
{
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
     * @param Curl $curlClient
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     * @param RequestInterface $request
     */
    public function __construct(
        Context $context,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        Curl $curlClient,
        GeneralConfig $generalConfigHelper,
        Json $json,
        SimPurchaseData $simPurchaseHelperData,
        RequestInterface $request
    ) {
        $this->logger = $logger;
        $this->messageManager = $messageManager;
        $this->_curlClient = $curlClient;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_request = $request;
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']) !== '')
            && (isset($data['number']) &&  trim($data['number']) !== '')
            && (
                (isset($data['number_price']) && trim($data['number_price']) !== '')
                || (isset($data['reservation_price']) && trim($data['reservation_price']) !== '')
            )
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/LockNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('NumberLock');
        $this->logger->debug('NumberLock');

        $data = $this->_request->getParams();
        $validatePostData = $this->validatePostData($data);

        if ($validatePostData) {
            $logger->info('Number Lock Request Data');
            $logger->info(print_r($data, true));
            try {
                $requestData = [];
                $responseData = [];
                
                $token = $this->_generalConfigHelper->getGeneratedToken();
                $authToken = "Bearer ".$token;
                $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                $hostURL = $this->_generalConfigHelper->getHostURL();
                $lockUnlockAPI = $this->_simPurchaseHelperData->getNumberLockUnlockApiUrl();
                $numberLockUnlockAPI = $hostURL.$lockUnlockAPI;

                $requestData['msisdn'] = $this->_simPurchaseHelperData->getCustomerNumber();
                $requestData['channelid'] = $this->_simPurchaseHelperData->getNumberLockUnlockChannelId();
                $requestData['action'] = $this->_simPurchaseHelperData->getNumberLockAction();

                $requestExtraData['VANITY_MSISDN'] = $data['number'];
                $requestData['extra_data'] = $this->_json->serialize($requestExtraData);
                $requestDataJson = $this->_json->serialize($requestData);

                $headers = [
                    'Authorization: '.$authToken,
                    'x-apikey: '.$merchantApiKey,
                    'Content-Type: application/json; charset=utf-8',
                    'Content-Length: '.strlen($requestDataJson)
                ];
                
                /* $this->_curlClient->setOption(CURLOPT_RETURNTRANSFER, 1);
                $this->_curlClient->setOption(CURLOPT_ENCODING, "");
                $this->_curlClient->setOption(CURLOPT_MAXREDIRS, 10);
                $this->_curlClient->setOption(CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
                $this->_curlClient->setTimeout(1);
                $this->_curlClient->setHeaders($headers);
                $this->_curlClient->post($numberLockUnlockAPI, $requestDataJson);
                $response = $this->_curlClient->getBody();
                $logger->info(print_r($response, true)); */

                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => $numberLockUnlockAPI,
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
                $logger->info('Response Data Json');
                $logger->info(print_r($response, true));
                $error = curl_error($curl);
                $logger->info('Response Data Error');
                $logger->info(print_r($error, true));
                
                if ($error) {
                    return $this;
                } else {
                    if ($response) {
                        $responseDataDecoded = $this->_json->unserialize($response);
                        $logger->info($responseDataDecoded);
                        if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                            $this->messageManager->addSuccessMessage(__("Your selected number (%1) has been added suceessfully.", $data['number']));
                            //return $this;
                        } else {
                            $this->messageManager->addErrorMessage(__("Something Went Wrong. Please try again later."));
                            //exit();
                        }
                    } else {
                        $this->messageManager->addErrorMessage(__("Something Went Wrong. Please try again later."));
                        //exit();
                    }
                    return $this;
                }
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
                $this->logger->critical('Number Lock error!');
                $this->logger->critical($e);
                $logger->info('Number Lock error!', ['exception' => $e]);
                //exit();
                return $this;
            }
        }
    }
}
