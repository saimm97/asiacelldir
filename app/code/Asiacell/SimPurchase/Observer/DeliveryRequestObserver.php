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
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Asiacell\OnlinePayment\Model\Comment;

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
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @var Comment
     */
    protected $_comment;

    /**
     * @param GeneralConfig $generalConfigHelper
     * @param SimPurchaseData $simPurchaseHelperData
     * @param DateTime $dateTime
     * @param TimezoneInterface $timezoneInterface
     * @param Comment $comment
     */
    public function __construct(
        GeneralConfig $generalConfigHelper,
        SimPurchaseData $simPurchaseHelperData,
        DateTime $dateTime,
        TimezoneInterface $timezoneInterface,
        Comment $comment
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_dateTime = $dateTime;
        $this->_timezoneInterface = $timezoneInterface;
        $this->_comment = $comment;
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
        $orderSubTotal = 0;
        $orderSubTotalForVanity = 0;
        $isTelecomProduct = false;
        $isOtherVendorSuper = true;
        $simSwapProductNumber = '';
        $this->saveLog("prepareTalabatiApiRequest");
        $this->saveLog("Order Id");
        $this->saveLog($order->getIncrementId());
        $this->saveLog("shipping method");
        $this->saveLog($shippingMethod);
        if($shippingMethod=='delivery_fee_delivery_fee' && $order->getIsSuccessReservation()){
            $_comment = $this->_comment;
            $commentMessage = "Reservation has been completed successfully for order #".$order->getIncrementId()."and attempted count - ".$order->getCountAttemptedReservation();
            $this->_generalConfigHelper->addCommentToOrder($order, $_comment, $commentMessage);
            foreach ($order->getAllVisibleItems() as $quoteItem) {
                $this->saveLog("quote item");
                $isOtherVendor = $this->_generalConfigHelper->isOtherVendor($quoteItem);
                if (!$isOtherVendor) {
                    $isOtherVendorSuper = false;
                    $this->saveLog("Pass the vendor");
                    $additionalOptions = $quoteItem->getProductOptionByCode('additional_options');
                    $validatePostData = $this->_generalConfigHelper->validatePostData($additionalOptions);
                    if (!empty($additionalOptions) && isset($additionalOptions['asiacell_swap_number']) && $additionalOptions['asiacell_swap_number']['value'] != '') {
                        $simSwapProductNumber = $additionalOptions['asiacell_swap_number']['value'];
                    }
                    if ($validatePostData) {
                        $this->saveLog("validate post data");
                        $isTelecomProduct = true;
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
                            $unit_price = $additionalOptions['selected_number_full_price']['value'];
                            //$unit_price = $quoteItem->getPrice();
                        }

                        // Online Payment Gateway prices update
                        if ($payment->getMethod() == 'online_payment_cc_dc') {
                            // unit price set 0 if online payment gateway with buy flow
                            $unit_price = 0;
                            // unit price set sim purchase full price if online payment gateway with reservation flow
                            if (str_contains($selectedNumberLabel, 'reserv')){
                                $unit_price = $additionalOptions['selected_number_full_price']['value'];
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
                            $orderSubTotal += $unit_price*(int)$qty;
                            $orderSubTotalForVanity += $unit_price*(int)$qty;
                            $this->saveLog("Quote Item Data");
                            $this->saveLog($quoteItemsData);
                        }
                    } else {
                        if ($quoteItem){
                            $qty = 1;
                            if($quoteItem->getQtyOrdered() != "" && $quoteItem->getQtyOrdered() >= 0){
                                $qty = $quoteItem->getQtyOrdered();
                            }

                            $unit_price = 0;
                            if ($payment->getMethod() != 'online_payment_cc_dc') {
                                $unit_price = $quoteItem->getPrice();
                            }

                            $quoteItemsData[]=array(
                                "id"=> $quoteItem->getProductId(),
                                "name"=>$quoteItem->getName(),
                                "details"=> $quoteItem->getName(),
                                "unit_price"=>$unit_price,
                                "quantity"=>(int)$qty,
                                "total_price"=> $unit_price*(int)$qty,
                            );
                            $orderSubTotal+= $unit_price*(int)$qty;
                            $this->saveLog("Quote Item Data");
                            $this->saveLog($quoteItemsData);
                        }
                    }
                }
            }

            if ($shippingMethod=='delivery_fee_delivery_fee'){
                $this->saveLog("delivery_fee_delivery_fee");
                if (!$isOtherVendorSuper) {
                    $this->saveLog("isOtherVendor");
                    if ($isTelecomProduct) {
                        $this->saveLog("isTelecomProduct");
                        if (!$order->getIsFailedReservation()) {
                            $this->saveLog("getIsFailedReservation");
                            $this->talabatiApiRequst($quoteItemsData, $order, $orderSubTotal, $orderSubTotalForVanity, $simSwapProductNumber);
                        }
                    } else {
                        $this->talabatiApiRequst($quoteItemsData, $order, $orderSubTotal, $orderSubTotalForVanity, $simSwapProductNumber);
                    }
                }
            }
        }
    }

    /**
     * Talabati API Request
     */
    public function talabatiApiRequst($quoteItemsData, $order, $orderSubTotal, $orderSubTotalForVanity, $simSwapProductNumber)
    {
        $simSwapProductId = '';
        if (isset($quoteItemsData[0]['id'])) {
            $simSwapProductId = $quoteItemsData[0]['id'];
        }
        $quoteItems = json_encode($quoteItemsData);
        $expected_delivery = $this->expectedDeliveryDate();
        $this->saveLog("expected_delivery".$expected_delivery);
        $hostURL = $this->_generalConfigHelper->getHostURL();
        $reservationAPI = '/v1/apigee/tbldelivery/deliveryrequest';
        $deliveryRequestAPI = $hostURL.$reservationAPI;
        if ($simSwapProductId != '' && $simSwapProductId == $this->_generalConfigHelper->getSimSwapProductId()) {
            $msisdn = '964'.$simSwapProductNumber;
        } else {
            $msisdn = $this->_generalConfigHelper->getCustomerNumber();
        }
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

        $customerName = $this->_generalConfigHelper->getCustomerName();
        if ($customerName != '') {
            $shippingAddress = $order->getShippingAddress();
            $firstName = $shippingAddress->getFirstname();
            $lastName = $shippingAddress->getLastname();
            if ($firstName == '' || $firstName == 'Asiacell Firstname') {
                $firstName = $order->getBillingAddress()->getFirstName();
            }
            if ($lastName == '' || $lastName == 'Asiacell Lastname') {
                $lastName = $order->getBillingAddress()->getLastName();
            }

            $customerName = $firstName . ' ' . $lastName;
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
            "customer_name":"'.$customerName.'",
            "customer_msisdn":"'.$msisdn.'",
            "operator_id":"077",
            "operator_name":"ASIACELL",
            "lang":"en",
            "items":'.$quoteItems.',
            "delivery_fee": '.$order->getShippingAmount().',
            "total_price":'.$orderSubTotal+$order->getShippingAmount().'},
            "channelid": "ASIAMALL"
        }';

        $orderTotal = $orderSubTotal+$order->getShippingAmount();
        $orderSubTotalForVanity = $orderSubTotalForVanity+$order->getShippingAmount();

        $this->saveLog("Request Data Json");
        $this->saveLog($requestDataJson);
        $this->saveLog("Request API");
        $this->saveLog($deliveryRequestAPI);

        try {
            $deliverResponse = $this->_generalConfigHelper->callAPIRequest($deliveryRequestAPI, $requestDataJson);
            $this->saveLog("Response Data Json");
            $this->saveLog($deliverResponse);
    
            if ($deliverResponse) {
                $responseDataDecoded = json_decode($deliverResponse);
                if ($responseDataDecoded->resultcode == '0') {
                    $order->addCommentToStatusHistory(
                        __('Talabati Request Successfull(id: %1) for order #%2.', $responseDataDecoded->Result->id, $order->getIncrementId())
                    );
                    $order->setDeliveryRequestIdForTalabati($responseDataDecoded->Result->id);
                    $order->save();
                    $this->sendOrderDetails($order, $orderSubTotalForVanity);
                } else {
                    $order->addCommentToStatusHistory(
                        __('Talabati Request Failed for order #%1.', $order->getIncrementId())
                    );
                    $order->save();
                }
            } else {
                $order->addCommentToStatusHistory(
                    __('Talabati Request Failed due to empty response for order #%1.', $order->getIncrementId())
                );
                $order->save();
            }
        } catch (\Exception $e) {
            $order->addCommentToStatusHistory(
                __('Talabati Request Failed due to unexcepted response for order #%1.', $order->getIncrementId())
            );
            $order->save();
            $this->saveLog("Exception");
            $this->saveLog("Talabati Failed due to unexcepted response from talabati api");
        }
    }

    /**
     * Send Order Details after reservation success
     */
    public function sendOrderDetails($order, $orderSubTotalForVanity)
    {
        $this->saveLogDelivery("sendOrderDetails");
        $payment = $order->getPayment();
        foreach ($order->getAllVisibleItems() as $orderItem) {
            $this->saveLogDelivery("orderItem");
            $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
            $validatePostData = $this->_generalConfigHelper->validatePostData($additionalOptions);
            $hostURL = $this->_generalConfigHelper->getHostURL();

            $this->saveLogDelivery("additionalOptions");
            $this->saveLogDelivery($additionalOptions);

            if ($validatePostData) {
                $this->saveLogDelivery("validatePostData");
                $msisdn = $this->_generalConfigHelper->getCustomerNumber();
                $vanityNumber = '964'.$additionalOptions['selected_number']['value'];
                $orderDetailsRequestAPI = $hostURL."/v1/apigee/vanity/orderdetail";

                if (isset($additionalOptions['selected_number_reserve']) && $additionalOptions['selected_number_reserve']['label'] != '') {
                    $selectedNumberLabel = strtolower($additionalOptions['selected_number_reserve']['label']);
                } else {
                    $selectedNumberLabel = strtolower($additionalOptions['selected_number_price']['label']);
                }

                $selectedNumberPrice = 0;
                // COD prices update
                if ($payment->getMethod() != 'online_payment_cc_dc' && $payment->getMethod() != 'al_qula') {
                    // unit price set sim purchase full price in both case (Reservation & Buy now)
                    $selectedNumberPrice = $additionalOptions['selected_number_full_price']['value'];
                    //$selectedNumberPrice = $orderItem->getPrice();
                }

                // Online Payment Gateway prices update
                if ($payment->getMethod() == 'online_payment_cc_dc') {
                    // unit price set 0 if online payment gateway with buy flow
                    $selectedNumberPrice = 0;
                    // unit price set sim purchase full price if online payment gateway with reservation flow
                    if (str_contains($selectedNumberLabel, 'reserv')){
                        $selectedNumberPrice = $additionalOptions['selected_number_full_price']['value'];
                    }
                }

                $vanityClassName = $additionalOptions['selected_number_class_name']['value'];
                $vanityClassId = $additionalOptions['selected_number_class_id']['value'];

                $this->saveLogDelivery("sendOrderDetailRequestAfterSuccessfullReservation");
                $this->_generalConfigHelper->sendOrderDetailRequestAfterSuccessfullReservation($order, $msisdn, $vanityNumber, $selectedNumberPrice, $vanityClassName, $vanityClassId, $orderSubTotalForVanity);
            }
        }
        return $this;
    }

    /**
     * talabty date format
     *
     */
    public function expectedDeliveryDate()
    {
        $currentHour = $this->_timezoneInterface->date()->format('H');
        $currentDateAndTime = $this->_timezoneInterface->date()->format('Y-m-d H:i');
        if ($currentHour > 22) {
            $expectedDeliveryDateTime = $this->_dateTime->date('Y-m-d H:i', strtotime($currentDateAndTime." tomorrow 10:00"));
        } else if ($currentHour <= 8) {
            $expectedDeliveryDateTime = $this->_dateTime->date('Y-m-d H:i', strtotime($currentDateAndTime."today 10:00"));
        } else {
            $expectedDeliveryDateTime = $currentDateAndTime;
        }
        return $expectedDeliveryDateTime;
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

    /**
     * Print log
     *
     * @return void
     */
    public function saveLogDelivery($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/VanityOrderDetailsRequest.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
}
