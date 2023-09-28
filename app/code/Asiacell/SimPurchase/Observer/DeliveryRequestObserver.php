<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\Stdlib\DateTime\DateTime;

class DeliveryRequestObserver implements ObserverInterface
{
    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @var DateTime
     */
    protected $_dateTime;

    /**
     * @param GeneralConfig $generalConfigHelper
     * @param SimPurchaseData $simPurchaseHelperData
     * @param DateTime $dateTime
     */
    public function __construct(
        GeneralConfig $generalConfigHelper,
        SimPurchaseData $simPurchaseHelperData,
        DateTime $dateTime
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_dateTime = $dateTime;
    }

    /**
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        $order = $observer->getOrder();
        $payment = $order->getPayment();
        $shippingMethod = $order->getShippingMethod();
        if($shippingMethod=='delivery_fee_delivery_fee'){
            foreach ($order->getItems() as $quoteItem) {
                $additionalOptions = $quoteItem->getProductOptionByCode('additional_options');
                $validatePostData = $this->_generalConfigHelper->validatePostData($additionalOptions);
                if ($validatePostData) {
                    $productName = $quoteItem->getName();
                    if (isset($additionalOptions['selected_number_reserve']) && $additionalOptions['selected_number_reserve']['label'] != '') {
                        $selectedNumberLabel = strtolower($additionalOptions['selected_number_reserve']['label']);
                    } else {
                        $selectedNumberLabel = strtolower($additionalOptions['selected_number_price']['label']);
                    }

                    if (isset($additionalOptions['sim_type']) && $additionalOptions['sim_type']['value'] != '') {
                        $productName = $additionalOptions['sim_type']['value'];
                    }

                    $unit_price = 0;
                    // COD prices update
                    if ($payment->getMethod() != 'online_payment_cc_dc' && $payment->getMethod() != 'al_qula') {
                        // unit price set sim purchase full price in both case (Reservation & Buy now)
                        //$unit_price = $additionalOptions['selected_number_full_price']['value'];
                        $unit_price = $quoteItem->getPrice();
                    }

                    // Online Payment Gateway prices update
                    if ($payment->getMethod() == 'online_payment_cc_dc') {
                        // unit price set 0 if online payment gateway with buy flow
                        $unit_price = 0;
                        // unit price set sim purchase full price if online payment gateway with reservation flow 
                        if (str_contains($selectedNumberLabel, 'reserv')){
                            $unit_price = $additionalOptions['selected_number_price']['value'];
                        }
                    }
                    /*if (str_contains($selectedNumberLabel, 'reserv')){
                        $unit_price = $quoteItem->getPrice();
                    }*/
                    if ($quoteItem){
                        $qty = 1;  
                        if($quoteItem->getQtyOrdered() != "" && $quoteItem->getQtyOrdered() >= 0){ 
                            $qty = $quoteItem->getQtyOrdered();
                        }
                        $quoteItemsData[]=array(
                            "id"=> $quoteItem->getProductId(),
                            "name"=>$productName,
                            "details"=> $productName,
                            "unit_price"=>$unit_price,
                            "quantity"=>(int)$qty,
                            "total_price"=> $unit_price*(int)$qty,
                        );
                    }
                }
            }

            $quoteItems = json_encode($quoteItemsData);
            $date = $this->_dateTime->date('Y-m-d');
            $nextdate = $this->_dateTime->date('Y-m-d m:s', strtotime($date." +3 days"));
            $expected_delivery = $this->expectedDeliveryDate($nextdate);
            $hostURL = $this->_generalConfigHelper->getHostURL();
            $reservationAPI = '/v1/apigee/tbldelivery/deliveryrequest';
            $deliveryRequestAPI = $hostURL.$reservationAPI;
            $msisdn = $this->_generalConfigHelper->getCustomerNumber();
            $latitude = ($order->getShippingAddress()->getData('latitude')) ? $order->getShippingAddress()->getData('latitude') : "";
            $longitude = ($order->getShippingAddress()->getData('longitude')) ? $order->getShippingAddress()->getData('longitude') : "";
            $shopId = ($order->getDeliveryShopId()) ? $order->getDeliveryShopId() : 10817;
            $cityId = ($order->getDeliveryCityId()) ? $order->getDeliveryCityId() : 1;
            $districtId = ($order->getDeliveryDistrictId()) ? $order->getDeliveryDistrictId() : 5002;

            if($latitude==''){
                $latitude = '33.373370';
            }
            if($longitude==''){
                $longitude = '44.365250';
            }

            $requestDataJson = '{
                "msisdn": "'.$msisdn.'",
                "orderdetail": {
                "shop_id":'. $shopId .',
                "receipt_id":"'. $order->getId() .'",
                "city_id":'. $cityId .',
                "district_id":'.$districtId.',
                "customer_location":{"latitude":'.$latitude.',"longitude":'.$longitude.'},
                "expected_delivery_datetime":"'.$expected_delivery.'",
                "reference_point":"",
                "customer_name":"'.$this->_simPurchaseHelperData->getCustomerName().'",
                "customer_msisdn":"'.$msisdn.'",
                "operator_id":"077",
                "operator_name":"ASIACELL",
                "lang":"en",
                "items":'.$quoteItems.',
                "delivery_fee": '.$order->getShippingAmount().',
                "total_price":'.$order->getGrandTotal().'},
                "channelid": "ASIAMALL"
            }';
            $this->saveLog("Request Data Json");
            $this->saveLog($requestDataJson);
            $this->saveLog("Request API");
            $this->saveLog($deliveryRequestAPI);
            
            $deliverResponse = $this->_generalConfigHelper->callAPIRequest($deliveryRequestAPI, $requestDataJson);
            $this->saveLog("Response Data Json");
            $this->saveLog($deliverResponse);

            if ($deliverResponse) {
                $responseDataDecoded = json_decode($deliverResponse);
                if ($responseDataDecoded->resultcode == '0') {
                    $order->setDeliveryRequestIdForTalabati($responseDataDecoded->Result->id);
                    $order->save();
                }
            }
            if ($order->getShippingMethod() == 'delivery_fee_delivery_fee') {
                $this->sendOrderDetails($order);
            }
        }
    }

    /**
     * Send Order Details after reservation success
     */
    public function sendOrderDetails($order)
    {
        $payment = $order->getPayment();
        if ($payment->getMethod() != 'online_payment_cc_dc' && $payment->getMethod() != 'al_qula') {
            foreach ($order->getItems() as $orderItem) {
                $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
                $validatePostData = $this->_generalConfigHelper->validatePostData($additionalOptions);
                $hostURL = $this->_generalConfigHelper->getHostURL();
                
                if ($validatePostData) {
                    $msisdn = $this->_generalConfigHelper->getCustomerNumber();
                    $vanityNumber = '964'.$additionalOptions['selected_number']['value'];
                    $orderDetailsRequestAPI = $hostURL."/v1/apigee/vanity/orderdetail";

                    $selectedNumberPrice = $orderItem->getPrice();

                    $vanityClassName = $additionalOptions['selected_number_class_name']['value'];
                    $vanityClassId = $additionalOptions['selected_number_class_id']['value'];

                    $this->_generalConfigHelper->sendOrderDetailRequestAfterSuccessfullReservation($order, $msisdn, $vanityNumber, $selectedNumberPrice, $vanityClassName, $vanityClassId);
                }
            }
        }
        return $this;
    }

    /**
     * talabty data format
     * 
     */
    public function expectedDeliveryDate($date) {
        $formatDateFromTlbt = $date;
        $now = new \DateTime();
        if ($now->format('H') > 22) {
            // Add a day at 10am
            $now->add(new \DateInterval('P1D'));
            $now->setTime(10, 0);
        } elseif ($now->format('H') <= 8) {
            $now->setTime(10, 0);
        }
        $now->format($formatDateFromTlbt);
        return $now->format("Y-M-d H:m");
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/TalabatiDeliveryRequest.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
}
