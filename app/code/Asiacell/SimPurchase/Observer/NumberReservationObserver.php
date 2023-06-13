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
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\Curl;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Customer\Model\Session;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;

class NumberReservationObserver implements ObserverInterface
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
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ReservationNumbersApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('NumberReservation');
        $this->logger->debug('NumberReservation');

        $requestData = [];
        $responseData = [];
        $order = $observer->getOrder();
        try {
            foreach ($order->getItems() as $orderItem) {
                $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
                $this->logger->debug('additionalOptions');
                $this->logger->debug(print_r($additionalOptions, true));
                if (!empty($additionalOptions) && array_key_exists('selected_number', $additionalOptions) && array_key_exists('selected_number_reserve', $additionalOptions)) {
                    if (!empty($additionalOptions['selected_number']) && !empty($additionalOptions['selected_number_reserve'])) {
                        $token = $this->_generalConfigHelper->getGeneratedToken();
                        $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                        $authToken = "Bearer ".$token;
                        $hostURL = $this->_generalConfigHelper->getHostURL();
                        $reservationAPI = $this->_simPurchaseHelperData->getNumberReservationApiUrl();
                        $numberReservationAPI = "https://".$hostURL.$reservationAPI;
        
                        $requestData['msisdn'] = $this->getCustomerNumber();
                        $requestData['operation_name'] = $this->_simPurchaseHelperData->getNumberReservationOperationName();
                        $requestData['product_id'] = $this->_simPurchaseHelperData->getNumberReservationProductId();
                        $requestData['channelid'] = $this->_simPurchaseHelperData->getNumberReservationChannelId();
                        $requestData['origin_node_type'] = $this->_simPurchaseHelperData->getNumberReservationOriginNodeType();

                        $requestExtraData['sub_product_name'] = 'Silver';
                        $requestExtraData['vanity_number'] = $additionalOptions['selected_number']['value'];
                        $requestExtraData['full_paid'] = 1;
                        $requestExtraData['payment_method'] = 9;
                        $requestData['extra_data'] = $this->_json->serialize($requestExtraData);

                        $requestDataJson = $this->_json->serialize($requestData);
        
                        $headers = [
                            'Authorization: '.$authToken,
                            'x-apikey: '.$merchantApiKey,
                            'Content-Type: application/json; charset=utf-8',
                            'Content-Length: '.strlen($requestDataJson)
                        ];
                        
                        $this->_curlClient->setOption(CURLOPT_RETURNTRANSFER, 1);
                        $this->_curlClient->setOption(CURLOPT_ENCODING, "");
                        $this->_curlClient->setOption(CURLOPT_MAXREDIRS, 10);
                        $this->_curlClient->setOption(CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
                        $this->_curlClient->setTimeout(5);
                        $this->_curlClient->setHeaders($headers);
                        $this->_curlClient->post($numberReservationAPI, $requestDataJson);
                        $response = $this->_curlClient->getBody();
                        
                        if ($response) {
                            $responseDataDecoded = $this->_json->unserialize($response);
                            $logger->info($responseDataDecoded);
                            if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                                $this->messageManager->addSuccessMessage(__("Your number has been reserved suceessfully. Asiacell Team will contact you soon."));
                            } else {
                                $this->messageManager->addErrorMessage(__("Something Went Wrong. Asiacell Team will contact you soon"));
                            }
                        } else {
                            $this->messageManager->addErrorMessage(__("Something Went Wrong. Asiacell Team will contact you soon."));
                        }
                        return $this;
                    }
                }
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__("%1. Asiacell Team will contact you soon", $e->getMessage()));
            $logger->info("Number Reservation is not completed!", ['exception' => $e]);
            return $this;
        }
    }
}
