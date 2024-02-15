<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Cron;

use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\Service\InvoiceService;
use Magento\Framework\DB\Transaction;
use Magento\Sales\Model\Order\Email\Sender\InvoiceSender;
use Magento\Framework\Event\ManagerInterface;
use Asiacell\OnlinePayment\Helper\OnlinePaymentCcDc;
use Asiacell\OnlinePayment\Model\Comment;
use Asiacell\OnlinePayment\Model\OnlinePaymentCcDc as OnlinePaymentCcDcModel;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\ResourceConnection;

class CheckOrderPaymentStatus
{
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
     * @var ManagerInterface
     */
    protected $_eventManager;

    /**
     * @var OnlinePaymentCcDc
     */
    protected $_checkoutHelper;

    /**
     * @var Comment
     */
    protected $_comment;

    /**
     * @var OnlinePaymentCcDcModel
     */
    protected $_paymentMethod;

    /**
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var ResourceConnection
     */
    protected $_resourceConnection;

    /**
     * @param GeneralConfig $generalConfigHelper
     * @param CollectionFactory $orderCollectionFactory
     * @param OrderFactory $orderFactory
     * @param InvoiceService $invoiceService
     * @param Transaction $transaction
     * @param InvoiceSender $invoiceSender
     * @param ManagerInterface $eventManager
     * @param OnlinePaymentCcDc $checkoutHelper
     * @param Comment $comment
     * @param OnlinePaymentCcDcModel $onlinePaymentCcDcModel
     * @param TimezoneInterface $timezoneInterface
     * @param DateTime $date
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        GeneralConfig $generalConfigHelper,
        CollectionFactory $orderCollectionFactory,
        OrderFactory $orderFactory,
        InvoiceService $invoiceService,
        Transaction $transaction,
        InvoiceSender $invoiceSender,
        ManagerInterface $eventManager,
        OnlinePaymentCcDc $checkoutHelper,
        Comment $comment,
        OnlinePaymentCcDcModel $onlinePaymentCcDcModel,
        TimezoneInterface $timezoneInterface,
        DateTime $date,
        CustomerRepositoryInterface $customerRepositoryInterface,
        ResourceConnection $resourceConnection
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_orderCollectionFactory = $orderCollectionFactory;
        $this->_orderFactory = $orderFactory;
        $this->_invoiceService = $invoiceService;
        $this->_transaction = $transaction;
        $this->_invoiceSender = $invoiceSender;
        $this->_eventManager = $eventManager;
        $this->_checkoutHelper = $checkoutHelper;
        $this->_comment = $comment;
        $this->_paymentMethod = $onlinePaymentCcDcModel;
        $this->_timezoneInterface = $timezoneInterface;
        $this->_date = $date;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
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

        $timeAllocation = $this->_checkoutHelper->getTimeAllocationForPaymentStatusCheck();
        //$timeAllocation += 180;
        $formatedTimeAllocation = " -".$timeAllocation." minutes";
        $date = $this->_timezoneInterface->date()->format('Y-m-d H:i:s'); // current date
        $toDateTime = $this->_date->date('Y-m-d H:i:s', strtotime($date.$formatedTimeAllocation)); //before 15 minutes
        $this->saveLog("To Date Time");
        $this->saveLog($toDateTime);

        $this->saveLog("php date");
        $this->saveLog(date('Y-m-d H:i:s'));

        $timeAllocationLimit = $this->_checkoutHelper->getLimitForPaymentStatusCheckCron();
        //$timeAllocationLimit += 180;
        $toFormatedTimeAllocation = " -".$timeAllocationLimit." minutes";
        $fromDateTime = $this->_date->date('Y-m-d H:i:s', strtotime($toDateTime.$toFormatedTimeAllocation)); //before -75 minutes;
        $this->saveLog("From Date Time");
        $this->saveLog($fromDateTime);

        $connection = $this->_resourceConnection->getConnection();
        $table = $connection->getTableName('sales_order');
        $query = "select `increment_id` FROM ".$table." where status='pending' AND created_at>='".$fromDateTime."' AND created_at<='".$toDateTime."'";

        $result = $connection->fetchAll($query);
        $this->saveLog("result");
        $this->saveLog($result);
        //exit();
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
                ->addFieldToFilter('status', ['in' => ['pending']])
                ->addFieldToFilter('created_at', ['lteq' => $toDateTime])
                ->addFieldToFilter('created_at', ['gteq' => $fromDateTime]); */

            $collection->getSelect()
                ->join(
                    ["sop" => "sales_order_payment"],
                    'main_table.entity_id = sop.parent_id',
                    array('method')
                )
                ->where('sop.method = ?', 'online_payment_cc_dc');
            
            $this->saveLog("collection");
            if (count($collection) > 0) {
                $this->saveLog("count");
                $this->saveLog(count($collection));
                foreach($collection as $order) {
                    $orderData = $this->_orderFactory->create()->loadByIncrementId($order->getIncrementId());
                    $_comment = $this->_comment;
                    $this->saveLog("order");
                    $this->saveLog($order->getIncrementId());
                    if ($order->getCustomerId()) {
                        $this->saveLog("customerId");
                        $this->saveLog($order->getCustomerId());
                        $customerData = $this->_customerRepositoryInterface->getById($order->getCustomerId());
                        $this->saveLog("customerData");
                        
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
                        //$this->saveLog("Order Data");
                        //$this->saveLog($order->getData());

                        //$this->saveLog($msisdn);

                        if ($msisdn != '' && $order->getOnlinePaymentCcDcOrderRefNum() != '') {
                            try {
                                $remarks = "msisdn:".$msisdn."|eCommerce:website|product:vanitynumber";
                                $requestData = '{
                                    "msisdn": "'.$msisdn.'",
                                    "orderid": "'.$order->getOnlinePaymentCcDcOrderRefNum().'",
                                    "remarks": "'.$remarks.'",
                                    "channelid": "'.$this->_generalConfigHelper->getChannelId().'"
                                }';
                                $requestDataJson = trim($requestData);
                                $this->saveLog("Request Data Json");
                                $this->saveLog($requestDataJson);
                
                                $token = $this->_generalConfigHelper->getGeneratedToken();
                                $authToken = "Bearer ".$token;
                                $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                                $hostURL = $this->_generalConfigHelper->getHostURL();
                                $orderPaymentStatusAPIURL = $hostURL."/v1/apigee/payment/apsorderstatus";
                
                                $headers = [
                                    'Authorization: '.$authToken,
                                    'x-apikey: '.$merchantApiKey,
                                    'Content-Type: application/json; charset=utf-8',
                                    'Content-Length: '.strlen($requestDataJson)
                                ];
                
                                $curl = curl_init();
                                curl_setopt_array($curl, array(
                                    CURLOPT_URL => $orderPaymentStatusAPIURL,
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
                                    $this->saveLog($error);
                                } else {
                                    if ($response) {
                                        $responseDataDecoded = json_decode($response);
                                        $this->saveLog($responseDataDecoded);
                                        if ($responseDataDecoded->Result->ErrorCode == '0' && $responseDataDecoded->Result->OrderStatus == '2') {
                                            $payment = $orderData->getPayment();
                                            $params['orderId'] = $orderData->getOnlinePaymentCcDcOrderRefNum();
                                            $this->_paymentMethod->postProcessing($orderData, $payment, $params);

                                            if ($orderData->canInvoice()) {
                                                $invoice = $this->_invoiceService->prepareInvoice($orderData);
                                                $invoice->register();
                                                $invoice->save();
                                                $transactionSave = $this->_transaction->addObject(
                                                    $invoice
                                                )->addObject(
                                                    $invoice->getOrder()
                                                );
                                                $transactionSave->save();
                                                $this->_invoiceSender->send($invoice);
                        
                                                //send notification code
                                                $orderData->addCommentToStatusHistory(
                                                    __('Notified customer about invoice #%1.', $invoice->getId())
                                                )
                                                ->setIsCustomerNotified(true)
                                                ->save();
                                            }
                                            
                                            if ($orderData->getStatus() == 'processing') {
                                                $commentMessage = $responseDataDecoded->Result->ErrorMessage;
                                                $this->_generalConfigHelper->addCommentToOrder($orderData, 'DEPOSITED', $_comment, $commentMessage);
                                                $this->_checkoutHelper->callReservationAPI($orderData, true, $msisdn);
                                            }
                                        } else {
                                            $orderData->cancel()->save();
                                            $commentMessage = $responseDataDecoded->Result->ErrorMessage;
                                            $this->_generalConfigHelper->addCommentToOrder($orderData, 'DECLINED', $_comment, $commentMessage);
                                        }
                                    }
                                }
                            } catch (\Exception $e) {
                                $this->saveLog("Exception");
                                $this->saveLog($e->getMessage());
                                continue;
                            }
                        } else {
                            $this->saveLog("Order Reference id is not available");
                            $orderData->cancel()->save();
                            $commentMessage = "Order Reference id is not available";
                            $this->_generalConfigHelper->addCommentToOrder($orderData, 'DECLINED', $_comment, $commentMessage);
                        }
                    } else {
                        $this->saveLog("Customer id is not available");
                        $orderData->cancel()->save();
                        $commentMessage = "Customer id is not available";
                        $this->_generalConfigHelper->addCommentToOrder($orderData, 'DECLINED', $_comment, $commentMessage);
                    }
                }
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
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OrderPaymentStatus.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('OrderPaymentStatus => ' . print_r($data, true));
    }
}
