<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Cron;

use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Customer\Model\CustomerFactory;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\Service\InvoiceService;
use Magento\Framework\DB\Transaction;
use Magento\Sales\Model\Order\Email\Sender\InvoiceSender;
use Magento\Framework\Event\ManagerInterface;
use Asiacell\OnlinePayment\Helper\OnlinePaymentCcDc;

class CheckOrderPaymentStatus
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
     * @var ManagerInterface
     */
    protected $_eventManager;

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
     * @param ManagerInterface $eventManager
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
        ManagerInterface $eventManager,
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
        $this->_eventManager = $eventManager;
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
            ->addFieldToFilter('status', ['in' => ['pending']]);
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
    
                            if ($error) {
                                $this->saveLog($error);
                            } else {
                                if ($response) {
                                    $orderData = $this->_orderFactory->create()->loadByIncrementId($order->getIncrementId());
                                    $responseDataDecoded = json_decode($response);
                                    $this->saveLog($responseDataDecoded);
                                    if ($responseDataDecoded->resultcode == '0') {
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
                                        $this->_checkoutHelper->callReservationAPI($orderData);
                                    } else {       
                                        $orderData->cancel()->save();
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
