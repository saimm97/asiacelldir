<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Sales\Model\Order;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Asiacell\OnlinePayment\Model\Comment;

/**
 * OnlinePaymentCcDc Helper
 */
class OnlinePaymentCcDc extends AbstractHelper
{
    const ONLINE_PAYMENT_ACTIVE = 'payment/online_payment_cc_dc/active';
    const ONLINE_PAYMENT_STATUS_CHECK_TIME = 'payment/online_payment_cc_dc/time_allocation';
    const LIMIT_FOR_PAYMENT_STATUS_CHECK_CRON = 'payment/online_payment_cc_dc/limit_for_payment_status_check_cron';
    const IS_DOMAIN_AVAILABLE = "payment/online_payment_cc_dc/is_domain_available";

    /**
     * @var \Magento\Checkout\Model\Session
     */
    protected $session;

    /**
     * @var \Magento\Quote\Model\Quote
     */
    protected $quote;

    /**
     * @var \Magento\Quote\Model\QuoteManagement
     */
    protected $quoteManagement;

    /**
     * @var StoreManagerInterface 
     */
    protected $_storeManager;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var ManagerInterface
     */
    protected $_messageManager;

    /**
     * @var PsrLoggerInterface
     */
    protected $_logger;

    /**
     * @var Comment
     */
    protected $_comment;

    /**
     * @param Context $context
     * @param \Magento\Checkout\Model\Session $session
     * @param \Magento\Quote\Model\Quote $quote
     * @param \Magento\Quote\Model\QuoteManagement $quoteManagement 
     * @param StoreManagerInterface $storeManager
     * @param GeneralConfig $generalConfigHelper
     * @param SimPurchaseData $simPurchaseHelperData
     * @param Json $json
     * @param PsrLoggerInterface $logger
     * @param ManagerInterface $messageManager
     * @param Comment $comment
     */
    public function __construct(
        Context $context,
        \Magento\Checkout\Model\Session $session,
        \Magento\Quote\Model\Quote $quote,
        \Magento\Quote\Model\QuoteManagement $quoteManagement,
        StoreManagerInterface $storeManager,
        GeneralConfig $generalConfigHelper,
        SimPurchaseData $simPurchaseHelperData,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        Json $json,
        Comment $comment
    ) {
        $this->session = $session;
        $this->quote = $quote;
        $this->quoteManagement = $quoteManagement;
        $this->_storeManager = $storeManager;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_logger = $logger;
        $this->_messageManager = $messageManager;
        $this->_json = $json;
        $this->_comment = $comment;
        parent::__construct($context);
    }

    /**
     * Cancel current order
     *
     * @param string $comment
     * @return boolean
     */
    public function cancelCurrentOrder($comment)
    {
        $order = $this->session->getLastRealOrder();
        if ($order->getId() && $order->getState() != Order::STATE_CANCELED) {
            $order->registerCancellation($comment)->save();
            return true;
        }
        return false;
    }

    /**
     * Restore quote items
     *
     * @return boolean
     */
    public function restoreQuote()
    {
        return $this->session->restoreQuote();
    }

    /**
     * get URL
     *
     * @return URL
     */
    public function getUrl($route, $params = [])
    {
        return $this->_getUrl($route, $params);
    }

    /**
     * Return configuration value
     */
    public function getConfigValue($config_path)
    {
        return $this->scopeConfig->getValue(
            $config_path,
            ScopeInterface::SCOPE_STORE,
            $this->_storeManager->getStore()->getId()
        );
    }

    /**
     * Return time in minutes
     * 
     * @return number|int
     */
    public function getTimeAllocationForPaymentStatusCheck()
    {
        return $this->scopeConfig->getValue(
            self::ONLINE_PAYMENT_STATUS_CHECK_TIME,
            ScopeInterface::SCOPE_STORE,
            $this->_storeManager->getStore()->getId()
        );
    }

    /**
     * Return time in minutes
     * 
     * @return number|int
     */
    public function getLimitForPaymentStatusCheckCron()
    {
        return $this->scopeConfig->getValue(
            self::LIMIT_FOR_PAYMENT_STATUS_CHECK_CRON,
            ScopeInterface::SCOPE_STORE,
            $this->_storeManager->getStore()->getId()
        );
    }

    /**
     * Is domain available
     * 
     * @return boolean
     */
    public function IsDomainAvailableForCallBackURL()
    {
        return $this->scopeConfig->getValue(
            self::IS_DOMAIN_AVAILABLE,
            ScopeInterface::SCOPE_STORE,
            $this->_storeManager->getStore()->getId()
        );
    }

    public function callReservationAPI($order, $isPaymetStatusCron, $msisdn)
    {
        $_comment = $this->_comment;
        $requestDataJson = '';
        if (!$order->getIsSuccessReservation()) {
            try {
                foreach ($order->getAllVisibleItems() as $orderItem) {
                    $this->saveLog('AdditionalOptions');
                    $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
                    $this->saveLog($additionalOptions);
                    $validatePostData = $this->_generalConfigHelper->validatePostData($additionalOptions);
                    if ($validatePostData) {
                        $requestData = [];
                        $responseData = [];
                        $token = $this->_generalConfigHelper->getGeneratedToken();
                        $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                        $authToken = "Bearer ".$token;
                        $hostURL = $this->_generalConfigHelper->getHostURL();
                        $reservationAPI = $this->_simPurchaseHelperData->getNumberReservationApiUrl();
                        $numberReservationAPI = $hostURL.$reservationAPI;

                        $vanityNumber = '964'.$additionalOptions['selected_number']['value'];

                        if (isset($additionalOptions['selected_number_reserve']) && $additionalOptions['selected_number_reserve']['label'] != '') {
                            $selectedNumberLabel = strtolower($additionalOptions['selected_number_reserve']['label']);
                        } else {
                            $selectedNumberLabel = strtolower($additionalOptions['selected_number_price']['label']);
                        }

                        $vanityClassName = $additionalOptions['selected_number_class_name']['value'];
                        $vanityClassId = $additionalOptions['selected_number_class_id']['value'];
                        
                        $full_paid = 1;
                        if (str_contains($selectedNumberLabel, 'reserv')){
                            $full_paid = 0;
                        }

                        // Online Payment Gateway prices update
                        // unit price set 0 if online payment gateway with buy flow
                        $selectedNumberPrice = 0;

                        // unit price set sim purchase full price if online payment gateway with reservation flow 
                        if (str_contains($selectedNumberLabel, 'reserv')){
                            $selectedNumberPrice = $orderItem->getPrice();
                        }
                        
                        $requestDataJson = '{
                            "msisdn": "'.$msisdn.'",
                            "operation_name": "'.$this->_simPurchaseHelperData->getNumberReservationOperationName().'",
                            "product_id": "'.$this->_simPurchaseHelperData->getNumberReservationProductId().'",
                            "channelid": "'.$this->_simPurchaseHelperData->getNumberReservationChannelId().'",
                            "origin_node_type": "'.$this->_simPurchaseHelperData->getNumberReservationOriginNodeType().'",
                            "extra_data": { "sub_product_name": "'.$vanityClassName.'","vanity_number": "'.$vanityNumber.'","full_paid": "'.$full_paid.'", "payment_method": 9}
                        }';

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
                            CURLOPT_URL => $numberReservationAPI,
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
                        $this->saveLog("Response Data Json");
                        $this->saveLog($response);
                        $error = curl_error($curl);
                        $this->saveLog('Response Data Error');
                        $this->saveLog($error);

                        $currentCount = $order->getCountAttemptedReservation();
                        $order->setCountAttemptedReservation($currentCount+1);
                        $order->setReservationJsonResponse($response);
                        $order->save();

                        $isFailed = false;
                        if ($error) {
                            $this->_messageManager->addErrorMessage(__("Something Went Wrong. Your number has not been reserved. Please try after some time."));
                            $isFailed = true;
                        } else {
                            if ($response) {
                                $responseDataDecoded = $this->_json->unserialize($response);
                                $this->saveLog("Response Data Decoded");
                                $this->saveLog($responseDataDecoded);
                                if ($responseDataDecoded['resultcode'] == '0') {
                                    $order->setIsSuccessReservation(true);
                                    $order->save();
                                    $commentMessage = "Reservation has been completed successfully for order increment id - ".$order->getIncrementId()."and attempted count - ".$order->getCountAttemptedReservation();
                                    $this->_generalConfigHelper->addCommentToOrder($order, $_comment, $commentMessage);
                                    $this->_messageManager->addSuccessMessage(__("Your number has been reserved suceessfully. Asiacell Team will contact you soon."));
                                    if ($isPaymetStatusCron) {
                                        $this->_generalConfigHelper->prepareTalabatiApiRequest($order, $msisdn);
                                    }
                                    return $this;
                                } else {
                                    $isFailed = true;
                                }
                            } else {
                                $isFailed = true;
                            }
                        }

                        if ($isFailed) {
                            $order->setFailedReservationJsonRequest($requestDataJson);
                            $order->setIsFailedReservation(true);
                            $order->save();
                            $commentMessage = "Reservation has been failed for order increment id - ".$order->getIncrementId()."and attempted count - ".$order->getCountAttemptedReservation();
                            $this->_generalConfigHelper->addCommentToOrder($order, $_comment, $commentMessage);
                            $this->_messageManager->addErrorMessage(__("Something Went Wrong. Your number has not been reserved. Please try after some time."));
                            return $this;
                        }
                    }
                }
            } catch (\Exception $e) {
                $order->setFailedReservationJsonRequest($requestDataJson);
                $order->setIsFailedReservation(true);
                $order->save();
                $commentMessage = "Reservation has been failed due to unexcepted response for order increment id - ".$order->getIncrementId()."and attempted count - ".$order->getCountAttemptedReservation();
                $this->_generalConfigHelper->addCommentToOrder($order, $_comment, $commentMessage);
                $this->_messageManager->addErrorMessage(__("%1. Asiacell Team will contact you soon", $e->getMessage()));
                $this->_logger->critical('Number Reservation error!');
                $this->_logger->critical($e);
                $this->saveLog("Number Reservation Exception");
                $this->saveLog($e);
                return $this;
            }
        }
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ReservationNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('NumberReservationHelper: => ' . print_r($data, true));
    }
}
