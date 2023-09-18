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

/**
 * OnlinePaymentCcDc Helper
 */
class OnlinePaymentCcDc extends AbstractHelper
{
    const ONLINE_PAYMENT_ACTIVE = 'payment/online_payment_cc_dc/active';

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
        Json $json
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
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) != '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) != '')
            && (
                (isset($data['selected_number_price']) && trim($data['selected_number_price']['value']) != '')
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) != '')
            )
        ) {
            $validate = true;
        }
        return $validate;
    }

    public function callReservationAPI($order)
    {
        $requestDataJson = '';
        try {
            foreach ($order->getItems() as $orderItem) {
                $this->saveLog('AdditionalOptions');
                $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
                $this->saveLog($additionalOptions);
                $validatePostData = $this->validatePostData($additionalOptions);
                if ($validatePostData) {
                    $requestData = [];
                    $responseData = [];
                    $token = $this->_generalConfigHelper->getGeneratedToken();
                    $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                    $authToken = "Bearer ".$token;
                    $hostURL = $this->_generalConfigHelper->getHostURL();
                    $reservationAPI = $this->_simPurchaseHelperData->getNumberReservationApiUrl();
                    $numberReservationAPI = $hostURL.$reservationAPI;
                    $orderDetailsRequestAPI = $hostURL."/v1/apigee/vanity/orderdetail";

                    $msisdn = $this->_generalConfigHelper->getCustomerNumber();
                    $vanityNumber = '964'.$additionalOptions['selected_number']['value'];

                    if (isset($additionalOptions['selected_number_reserve']) && $additionalOptions['selected_number_reserve']['label'] != '') {
                        $selectedNumberLabel = strtolower($additionalOptions['selected_number_reserve']['label']);
                        $selectedNumberPrice = $additionalOptions['selected_number_reserve']['value'];
                    } else {
                        $selectedNumberLabel = strtolower($additionalOptions['selected_number_price']['label']);
                        $selectedNumberPrice = $additionalOptions['selected_number_price']['value'];
                    }

                    $vanityClassName = $additionalOptions['selected_number_class_name']['value'];
                    $vanityClassId = $additionalOptions['selected_number_class_id']['value'];
                    
                    $full_paid = 1;
                    if (str_contains($selectedNumberLabel, 'reserv')){
                        $full_paid = 0;
                    }
                    $requestDataJson = '{
                        "msisdn": "'.$msisdn.'",
                        "operation_name": "'.$this->_simPurchaseHelperData->getNumberReservationOperationName().'",
                        "product_id": "'.$this->_simPurchaseHelperData->getNumberReservationProductId().'",
                        "channelid": "'.$this->_simPurchaseHelperData->getNumberReservationChannelId().'",
                        "origin_node_type": "'.$this->_simPurchaseHelperData->getNumberReservationOriginNodeType().'",
                        "extra_data": { "sub_product_name": "Silver","vanity_number": "'.$vanityNumber.'","full_paid": "'.$full_paid.'", "payment_method": 9}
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
                                $this->_messageManager->addSuccessMessage(__("Your number has been reserved suceessfully. Asiacell Team will contact you soon."));
                                $requestData = [
                                    'requested_by' => $msisdn,
                                    'vanity_number' => $vanityNumber,
                                    'vanity_item_price' => $selectedNumberPrice,
                                    'vanity_class_name' => $vanityClassName,
                                    'vanity_classid' => $vanityClassId,
                                    'order_id' => $order->getIncrementId(),
                                    'order_total_amount' => $order->getGrandTotal(),
                                    'delivery_fee_amount' => $order->getShippingAmount(),
                                    'delivery_fee_flag' => 1,
                                    'use_reservation_code_flag' => 1,
                                    'delivery_method' => 1,
                                    'channel' => $this->_generalConfigHelper->getChannelId()
                                ];
                                $this->_simPurchaseHelperData->sendOrderDetailsRequest(false, $order, $headers, $orderDetailsRequestAPI, $requestData);
                                return $this;
                            } else {
                                $this->_messageManager->addErrorMessage(__("Something Went Wrong. Your number has not been reserved. Please try after some time."));
                                $isFailed = true;
                            }
                        } else {
                            $this->_messageManager->addErrorMessage(__("Something Went Wrong. Your number has not been reserved. Please try after some time."));
                            $isFailed = true;
                        }
                    }

                    if ($isFailed) {
                        $order->setFailedReservationJsonRequest($requestDataJson);
                        $order->setIsFailedReservation(true);
                        $order->save();
                        return $this;
                    }
                }
            }
        } catch (\Exception $e) {
            $this->_messageManager->addErrorMessage(__("%1. Asiacell Team will contact you soon", $e->getMessage()));
            $this->_logger->critical('Number Reservation error!');
            $this->_logger->critical($e);
            $this->saveLog("Number Reservation Exception");
            $this->saveLog($e);
            return $this;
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
