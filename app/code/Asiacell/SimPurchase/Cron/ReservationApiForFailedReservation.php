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
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\Service\InvoiceService;
use Magento\Framework\DB\Transaction;
use Magento\Sales\Model\Order\Email\Sender\InvoiceSender;
use Asiacell\OnlinePayment\Helper\OnlinePaymentCcDc;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Asiacell\OnlinePayment\Model\Comment;
use Magento\Framework\App\ResourceConnection;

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
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var Comment
     */
    protected $_comment;

    /**
     * @var ResourceConnection
     */
    protected $_resourceConnection;

    /**
     * @param SimPurchaseData $simPurchaseData
     * @param GeneralConfig $generalConfigHelper
     * @param CollectionFactory $orderCollectionFactory
     * @param OrderFactory $orderFactory
     * @param InvoiceService $invoiceService
     * @param Transaction $transaction
     * @param InvoiceSender $invoiceSender
     * @param OnlinePaymentCcDc $checkoutHelper
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param TimezoneInterface $timezoneInterface
     * @param DateTime $date
     * @param Comment $comment
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        SimPurchaseData $simPurchaseData,
        GeneralConfig $generalConfigHelper,
        CollectionFactory $orderCollectionFactory,
        OrderFactory $orderFactory,
        InvoiceService $invoiceService,
        Transaction $transaction,
        InvoiceSender $invoiceSender,
        OnlinePaymentCcDc $checkoutHelper,
        CustomerRepositoryInterface $customerRepositoryInterface,
        TimezoneInterface $timezoneInterface,
        DateTime $date,
        Comment $comment,
        ResourceConnection $resourceConnection
    ) {
        $this->_simPurchaseData = $simPurchaseData;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_orderCollectionFactory = $orderCollectionFactory;
        $this->_orderFactory = $orderFactory;
        $this->_invoiceService = $invoiceService;
        $this->_transaction = $transaction;
        $this->_invoiceSender = $invoiceSender;
        $this->_checkoutHelper = $checkoutHelper;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->_timezoneInterface = $timezoneInterface;
        $this->_date = $date;
        $this->_comment = $comment;
        $this->_resourceConnection = $resourceConnection;
    }

    /**
     * Check order payment status for online payment
     *
     * @return void
     */
    public function execute()
    {
        date_default_timezone_set('Asia/Baghdad');
        $msisdn = '';
        $customerCountryCode = '';
        $timeAllocation = $this->_simPurchaseData->getTimeAllocationForFailedReservation();
        $formatedTimeAllocation = " -".$timeAllocation." minutes";
        $date = $this->_timezoneInterface->date()->format('Y-m-d H:i:s'); // current date
        $toDateTime = $this->_date->date('Y-m-d H:i:s', strtotime($date.$formatedTimeAllocation)); //before 15 minutes
        $this->saveLog("To Date Time");
        $this->saveLog($toDateTime);
        
        $timeAllocationLimit = $this->_simPurchaseData->getLimitForFailedReservationCron();
        $toFormatedTimeAllocation = " -".$timeAllocationLimit." minutes";
        $fromDateTime = $this->_date->date('Y-m-d H:i:s', strtotime($toDateTime.$toFormatedTimeAllocation)); //before -75sss minutes;
        $this->saveLog("From Date Time");
        $this->saveLog($fromDateTime);

        $connection = $this->_resourceConnection->getConnection();
        $table = $connection->getTableName('sales_order');
        $query = "select `increment_id` FROM ".$table." where status='processing' AND is_failed_reservation=1 created_at>='".$fromDateTime."' AND created_at<='".$toDateTime."'";
        $result = $connection->fetchAll($query);
        $this->saveLog("result");
        $this->saveLog($result);

        $incrementIds = [];
        foreach($result as $value) {
            $incrementIds[] = $value['increment_id'];
        }
        $this->saveLog("incrementIds");
        $this->saveLog($incrementIds);

        if (count($incrementIds) > 0) {
            $collection = $this->_orderCollectionFactory->create()
                ->addFieldToSelect('*')
                ->addFieldToFilter('increment_id', ['in' => $incrementIds]);

            /* $collection = $this->_orderCollectionFactory->create()
                ->addFieldToSelect('*')
                ->addFieldToFilter('is_failed_reservation', true)
                ->addFieldToFilter('status', ['in' => ['processing']])
                ->addFieldToFilter('created_at', ['lteq' => $toDateTime])
                ->addFieldToFilter('created_at', ['gt' => $fromDateTime]); */

            $collection->getSelect()
                ->join(
                    ["sop" => "sales_order_payment"],
                    'main_table.entity_id = sop.parent_id',
                    array('method')
                )
                ->where('sop.method = ?', 'online_payment_cc_dc');

            if (count($collection) > 0) {
                foreach($collection as $order) {
                    if ($order->getCustomerId()) {
                        $customerData = $this->_customerRepositoryInterface->getById($order->getCustomerId());
                        
                        $customerCountryCode = '';
                        $msisdn = '';
                        if ($customerData->getCustomAttribute('country_code')) {
                            $customerCountryCode = $customerData->getCustomAttribute('country_code')->getValue();
                        }
                        if ($customerData->getCustomAttribute('mobile_number')) {
                            $msisdn = $customerData->getCustomAttribute('mobile_number')->getValue();
                        }
                        
                        if ($customerCountryCode == '' || $customerCountryCode != '964') {
                            $customerCountryCode = '964';
                        }
                        if (@strlen($msisdn) == 10) {
                            $msisdn = $customerCountryCode.$msisdn;
                        } else {
                            $msisdn = '';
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

                                $_comment = $this->_comment;
                                $commentMessage = "Retry-reservation for order increment id - ".$order->getIncrementId()."and attempted count - ".$order->getCountAttemptedReservation();
                                $this->_generalConfigHelper->addCommentToOrder($order, 'DEPOSITED', $_comment, $commentMessage);

                                
                                if ($error) {
                                    $this->saveLog($error);
                                } else {
                                    if ($response) {
                                        $responseDataDecoded = json_decode($response);
                                        $this->saveLog($responseDataDecoded);
                                        if ($responseDataDecoded->resultcode == '0') {
                                            $order->setIsFailedReservation(false);
                                            $order->save();
                                            $this->saveLog("Calling Talabati");
                                            $this->_generalConfigHelper->prepareTalabatiApiRequest($order, $msisdn);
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
                    $selectedNumberPrice = $orderItem->getPrice();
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
