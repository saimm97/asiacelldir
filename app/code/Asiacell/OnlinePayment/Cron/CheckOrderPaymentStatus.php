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
use Magento\Customer\Model\CustomerFactory;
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
     * @param GeneralConfig $generalConfigHelper
     * @param CollectionFactory $orderCollectionFactory
     * @param CustomerFactory $customerFactory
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
     */
    public function __construct(
        GeneralConfig $generalConfigHelper,
        CollectionFactory $orderCollectionFactory,
        CustomerFactory $customerFactory,
        OrderFactory $orderFactory,
        InvoiceService $invoiceService,
        Transaction $transaction,
        InvoiceSender $invoiceSender,
        ManagerInterface $eventManager,
        OnlinePaymentCcDc $checkoutHelper,
        Comment $comment,
        OnlinePaymentCcDcModel $onlinePaymentCcDcModel,
        TimezoneInterface $timezoneInterface,
        DateTime $date
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_orderCollectionFactory = $orderCollectionFactory;
        $this->_customerFactory = $customerFactory;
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

        $timeAllocation = $this->_checkoutHelper->getTimeAllocationForPaymentStatusCheck();
        $formatedTimeAllocation = " -".$timeAllocation." minutes";
        $date = $this->_timezoneInterface->date()->format('Y-m-d H:i:s'); // current date
        $fromDateTime = $this->_date->date('Y-m-d H:i:s', strtotime($date.$formatedTimeAllocation)); //before 15 minutes        $this->saveLog('fromDateTime');
        $this->saveLog($fromDateTime);
        $collection = $this->_orderCollectionFactory->create()
            ->addFieldToSelect('*')
            ->addFieldToFilter('status', ['in' => ['pending']])
            ->addFieldToFilter('created_at', ['lteq' => $fromDateTime]);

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
                    $customerData = $this->_customerFactory->create()->getCollection()
                        ->addAttributeToSelect('mobile_number')
                        ->addAttributeToSelect('country_code')
                        ->addFieldToFilter("entity_id", ['in' => $order->getCustomerId()])
                        ->load();
                    foreach($customerData as $customer) {
                        if (isset($customer['country_code'])) {
                            $customerCountryCode = $customer['country_code'];
                        } else {
                            $customerCountryCode = '964';
                        }
                        $msisdn = $customer['mobile_number'];
                        if (strlen($msisdn) <= 10) {
                            $msisdn = $customerCountryCode.$msisdn;
                        }
                    }
                    //$this->saveLog("Order Data");
                    //$this->saveLog($order->getData());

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

                            $_comment = $this->_comment;    
                            if ($error) {
                                $this->saveLog($error);
                            } else {
                                if ($response) {
                                    $orderData = $this->_orderFactory->create()->loadByIncrementId($order->getIncrementId());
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
                                        $this->_generalConfigHelper->addCommentToOrder($orderData, 'DEPOSITED', $_comment);
                                        $this->_checkoutHelper->callReservationAPI($orderData, true, $msisdn);
                                    } else {
                                        $orderData->cancel()->save();
                                        $this->_generalConfigHelper->addCommentToOrder($orderData, 'DECLINED', $_comment);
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
