<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Cron;

use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Customer\Model\CustomerFactory;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\Service\InvoiceService;
use Magento\Framework\DB\Transaction;
use Magento\Sales\Model\Order\Email\Sender\InvoiceSender;
use Asiacell\OnlinePayment\Helper\OnlinePaymentCcDc;

class ReservationApiForFailedReservation
{
    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseData;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var CollectionFactory
     */
    protected $_orderCollectionFactory;

    /**
     * @var CustomerFactory
     */
    protected $_customerFactory;

    /**
     * @var OrderFactory
     */
    protected $_orderFactory;

    /**
     * @var InvoiceService
     */
    protected $_invoiceService;
    
    /**
     * @var Transaction
     */
    protected $_transaction;
    
    /**
     * @var InvoiceSender
     */
    protected $_invoiceSender;

    /**
     * @var OnlinePaymentCcDc
     */
    protected $_checkoutHelper;

    /**
     * @param SimPurchaseData $simPurchaseData
     * @param GeneralConfig $generalConfigHelper
     * @param CollectionFactory $orderCollectionFactory
     * @param CustomerFactory $customerFactory
     * @param OrderFactory $orderFactory
     * @param InvoiceService $invoiceService
     * @param Transaction $transaction
     * @param InvoiceSender $invoiceSender
     * @param OnlinePaymentCcDc $checkoutHelper
     */
    public function __construct(
        SimPurchaseData $simPurchaseData,
        GeneralConfig $generalConfigHelper,
        CollectionFactory $orderCollectionFactory,
        CustomerFactory $customerFactory,
        OrderFactory $orderFactory,
        InvoiceService $invoiceService,
        Transaction $transaction,
        InvoiceSender $invoiceSender,
        OnlinePaymentCcDc $checkoutHelper
    ) {
        $this->_simPurchaseData = $simPurchaseData;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_orderCollectionFactory = $orderCollectionFactory;
        $this->_customerFactory = $customerFactory;
        $this->_orderFactory = $orderFactory;
        $this->_invoiceService = $invoiceService;
        $this->_transaction = $transaction;
        $this->_invoiceSender = $invoiceSender;
        $this->_checkoutHelper = $checkoutHelper;
    }

    /**
     * Check order payment status for online payment
     *
     * @return void
     */
    public function execute()
    {
        $msisdn = '';
        $customerCountryCode = '';
        $collection = $this->_orderCollectionFactory->create()
            ->addFieldToSelect('*')
            ->addFieldToFilter('is_failed_reservation', true);
        if (count($collection) > 0) {
            foreach($collection as $order) {
                if ($order->getCustomerId()) {
                    $customerData = $this->_customerFactory->create()->getCollection()
                        ->addFieldToFilter("entity_id", ['in' => $order->getCustomerId()])
                        ->load();
                    foreach($customerData as $customer) {
                        if (isset($customer['country_code'])) {
                            $customerCountryCode = $customer['country_code'];
                        } else {
                            $customerCountryCode = '964';
                        }
                        $msisdn = $customer['mobile_number'];
                        $this->saveLog($msisdn);
                        if (@strlen($msisdn) <= 10) {
                            $msisdn = $customerCountryCode.$msisdn;
                        }
                    }
                    $this->saveLog("Order Data");
                    $this->saveLog($order->getData());

                    if ($msisdn != '') {
                        try {
                            $requestDataJson = $order->getFailedReservationJsonRequest();
                            $this->saveLog("Request Data Json");
                            $this->saveLog($requestDataJson);
            
                            $token = $this->_generalConfigHelper->getGeneratedToken();
                            $authToken = "Bearer ".$token;
                            $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                            
                            $hostURL = $this->_generalConfigHelper->getHostURL();
                            $reservationAPI = $this->_simPurchaseData->getNumberReservationApiUrl();
                            $reservationAPIURL = $hostURL.$reservationAPI;
            
                            $headers = [
                                'Authorization: '.$authToken,
                                'x-apikey: '.$merchantApiKey,
                                'Content-Type: application/json; charset=utf-8',
                                'Content-Length: '.strlen($requestDataJson)
                            ];
            
                            $curl = curl_init();
                            curl_setopt_array($curl, array(
                                CURLOPT_URL => $reservationAPIURL,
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
    
                            $currentCount = $order->getCountAttemptedReservation();
                            $order->setCountAttemptedReservation($currentCount+1);
                            $order->setReservationJsonResponse($response);
                            $order->save();
                            
                            $orderData = $this->_orderFactory->create()->loadByIncrementId($order->getIncrementId());
                            if ($error) {
                                $this->saveLog($error);
                            } else {
                                if ($response) {
                                    $responseDataDecoded = json_decode($response);
                                    $this->saveLog($responseDataDecoded);
                                    if ($responseDataDecoded->resultcode == '0') {
                                        $orderData->setIsFailedReservation(false);
                                        $orderData->save();
                                        if ($orderData->getShippingMethod() != 'storepickup_storepickup') {
                                            $this->sendOrderDetails($orderData, $msisdn);
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            $this->saveLog("Exception");
                            $this->saveLog($e->getMessage());
                            continue;
                        }
                    }
                }
            }
        }
    }

    /**
     * Send Order Details after reservation success
     */
    public function sendOrderDetails($order, $msisdn)
    {
        foreach ($order->getItems() as $orderItem) {
            $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
            $validatePostData = $this->_generalConfigHelper->validatePostData($additionalOptions);

            if ($validatePostData) {
                $vanityNumber = '964'.$additionalOptions['selected_number']['value'];
                $orderDetailsRequestAPI = $hostURL."/v1/apigee/vanity/orderdetail";

                if (isset($additionalOptions['selected_number_reserve']) && $additionalOptions['selected_number_reserve']['label'] != '') {
                    $selectedNumberLabel = strtolower($additionalOptions['selected_number_reserve']['label']);
                } else {
                    $selectedNumberLabel = strtolower($additionalOptions['selected_number_price']['label']);
                }

                // Online Payment Gateway prices update
                // unit price set 0 if online payment gateway with buy flow
                $selectedNumberPrice = 0;

                // unit price set sim purchase full price if online payment gateway with reservation flow 
                if (str_contains($selectedNumberLabel, 'reserv')){
                    $selectedNumberPrice = $additionalOptions['selected_number_price']['value'];
                }

                $vanityClassName = $additionalOptions['selected_number_class_name']['value'];
                $vanityClassId = $additionalOptions['selected_number_class_id']['value'];

                $this->_generalConfigHelper->sendOrderDetailRequestAfterSuccessfullReservation($order, $msisdn, $vanityNumber, $selectedNumberPrice, $vanityClassName, $vanityClassId);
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
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/FailedReservationCron.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('FailedReservationCron => ' . print_r($data, true));
    }
}
