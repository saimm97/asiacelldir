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
use Magento\Framework\App\Action\Context;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\App\Response\Http;
use Magento\Framework\UrlInterface;
use Magento\Checkout\Model\Session as CheckoutSession;

class NumberReservationObserver implements ObserverInterface
{
    /**
     * @var PsrLoggerInterface
     */
    private $_logger;
    
    /**
     * @var ManagerInterface
     */
    protected $_messageManager;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var CategoryFactory
     */
    protected $_categoryFactory;

    /**
     * @var RedirectInterface
     */
    protected $_redirect;

    /**
     * @var Http
     */
    protected $_httpRedirect;

    /**
     * @var UrlInterface
     */
    protected $_urlInterface;

    /**
     * @var CheckoutSession
     */
    protected $_checkoutSession;

    /**
     * @param Context $context
     * @param PsrLoggerInterface $logger
     * @param ManagerInterface $messageManager
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param CategoryFactory $categoryFactory
     * @param RedirectInterface $redirect
     * @param Http $http
     * @param UrlInterface $urlInterface
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        Context $context,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        GeneralConfig $generalConfigHelper,
        Json $json,
        SimPurchaseData $simPurchaseHelperData,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        CategoryFactory $categoryFactory,
        RedirectInterface $redirect,
        Http $httpRedirect,
        UrlInterface $urlInterface,
        CheckoutSession $checkoutSession
    ) {
        $this->_logger = $logger;
        $this->_messageManager = $messageManager;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_categoryFactory = $categoryFactory;
        $this->_redirect = $redirect;
        $this->_httpRedirect = $httpRedirect;
        $this->_urlInterface = $urlInterface;
        $this->_checkoutSession = $checkoutSession;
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

    /**
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        /*$objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $urlInterface = $objectManager->get('Magento\Framework\UrlInterface');
        $redirectURL =  $objectManager->get('Magento\Framework\App\Response\Http');*/
        $url = $this->_urlInterface->getUrl('checkout/cart');
        $quote = $observer->getQuote();
        $quoteItems = $quote->getAllItems();
        $payment = $quote->getPayment();
        if ($payment->getMethod() != 'online_payment_cc_dc') {
            try {
                $quoteItemsData=[];
                foreach ($quoteItems as $quoteItem) {
                    $categoryIds = $quoteItem->getProduct()->getCategoryIds();
                    $simPurchaseCatId = $this->_simPurchaseHelperData->getSPCatId();
                    $category = $this->_categoryFactory->create()->load($simPurchaseCatId);
                    $subCategories = $category->getChildrenCategories();
                    $quoteItemsData[]=array(
                        "id"=> $quoteItem->getProductId(),
                        "name"=>$quoteItem->getName(),
                        "details"=>$quoteItem->getProduct()->getDescription(),
                        "unit_price"=>$quoteItem->getPrice(),
                        "quantity"=>(int)$quoteItem->getQty(),
                        "total_price"=> $quoteItem->getPrice()*(int)$quoteItem->getQty(),
                    );
                    $this->saveLog('AdditionalOptions');

                    if (count($subCategories) > 0) {
                        $subCategorieIds = [];
                        foreach ($subCategories as $subCategorie) {
                            $subCategorieIds[] = $subCategorie->getId();
                        }
                        $matchValue = array_intersect($subCategorieIds, $categoryIds);
                        $this->saveLog('Match Category Ids');
                        $this->saveLog($matchValue);
                        if (!empty($matchValue)) {
                            $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                            $options = $optionCollection->getOptionsByItem($quoteItem);
                            $additionalOptions = [];
                            foreach ($options as $option) {
                                if ($option->getCode() == 'additional_options') {
                                    $additionalOptions = $this->_json->unserialize($option->getValue());
                                }
                            }
                            $this->saveLog('additionalOptions');
                            $this->saveLog($additionalOptions);
                            if (!empty($additionalOptions)) {
                                $validatePostData = $this->validatePostData($additionalOptions);
                                if ($validatePostData) {
                                    $shippingMethod = $quote->getShippingAddress()->getShippingMethod();
                                    if($shippingMethod == 'delivery_fee_delivery_fee'){
                                        //$this->deliveryReauestAPI($quote, json_encode($quoteItemsData));
                                    }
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
                                        $selectedNumberPrice = $additionalOptions['selected_number_reserve']['value'];
                                    } else {
                                        $selectedNumberPrice = $additionalOptions['selected_number_price']['value'];
                                    }
                                    $vanityClassName = $additionalOptions['selected_number_class_name']['value'];
                                    $vanityClassId = $additionalOptions['selected_number_class_id']['value'];

                                    $requestData = '{
                                        "msisdn": "'.$msisdn.'",
                                        "operation_name": "'.$this->_simPurchaseHelperData->getNumberReservationOperationName().'",
                                        "product_id": "'.$this->_simPurchaseHelperData->getNumberReservationProductId().'",
                                        "channelid": "'.$this->_simPurchaseHelperData->getNumberReservationChannelId().'",
                                        "origin_node_type": "'.$this->_simPurchaseHelperData->getNumberReservationOriginNodeType().'",
                                        "extra_data": { "sub_product_name": "Silver","vanity_number": "'.$vanityNumber.'","full_paid": 0, "payment_method": 1}
                                    }';
                                    $requestDataJson = trim($requestData);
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

                                    if ($error) {
                                        $this->_messageManager->addErrorMessage(
                                            __("Something Went Wrong. Your number has not been reserved. Please try after some time.")
                                        );
                                        header('Location: '.$url.'?errorMessage=Something Went Wrong.');
                                        exit();
                                    } else {
                                        if ($response) {
                                            //$this->deliveryReauestAPI($quote, json_encode($quoteItemsData));
                                            $responseDataDecoded = $this->_json->unserialize($response);
                                            $this->saveLog("Response Data Decoded");
                                            $this->saveLog($responseDataDecoded);
                                            if ($responseDataDecoded['resultcode'] == '0') {
                                                $this->_messageManager->addSuccessMessage(
                                                    __("Your number has been reserved suceessfully. Asiacell Team will contact you soon.")
                                                );
                                                $requestData = [
                                                    'requested_by' => $msisdn,
                                                    'vanity_number' => $vanityNumber,
                                                    'vanity_item_price' => $selectedNumberPrice,
                                                    'vanity_class_name' => $vanityClassName,
                                                    'vanity_classid' => $vanityClassId,
                                                    'order_id' => $this->_checkoutSession->getLastRealOrder(),
                                                    'order_total_amount' => $quote->getGrandTotal(),
                                                    'delivery_fee_amount' => $quote->getShippingAmount(),
                                                    'delivery_fee_flag' => 1,
                                                    'use_reservation_code_flag' => 1,
                                                    'delivery_method' => 1,
                                                    'channel' => $this->_generalConfigHelper->getChannelId()
                                                ];
                                                $this->_simPurchaseHelperData->sendOrderDetailsRequest(true, $quote, $headers, $orderDetailsRequestAPI, $requestData);
                                                return $this;
                                            } else if ($responseDataDecoded['resultcode'] == '106') {
                                                $this->_simPurchaseHelperData->unlockNumber($vanityNumber);
                                                $error = $responseDataDecoded['Result']['extra_data'][0]['esb_response_desc'];
                                                $this->_messageManager->addErrorMessage(
                                                    __($error)
                                                );
                                                header('Location: '.$url.'?errorMessage='.$error);
                                                //$this->_httpRedirect->setRedirect($url.'?errorMessage='.$error);
                                                exit();
                                            } else {
                                                $this->_simPurchaseHelperData->unlockNumber($vanityNumber);
                                                $this->_messageManager->addErrorMessage(
                                                    __($responseDataDecoded['resultdesc'])
                                                );
                                                //$this->_httpRedirect->setRedirect($url.'?errorMessage='.$responseDataDecoded['resultdesc']);
                                                header('Location: '.$url.'?errorMessage='.$responseDataDecoded['resultdesc']);
                                                exit();
                                            }
                                            $shippingMethod = $quote->getShippingAddress()->getShippingMethod();
                                            if($shippingMethod == 'delivery_fee_delivery_fee'){
                                                //$this->deliveryReauestAPI($quote, json_encode($quoteItemsData));
                                            }
                                        } else {
                                            $this->_simPurchaseHelperData->unlockNumber($vanityNumber);
                                            $this->_messageManager->addErrorMessage(
                                                __("Something Went Wrong.")
                                            );
                                            //$this->_httpRedirect->setRedirect($url.'?errorMessage=Something Went Wrong.');
                                            header('Location: '.$url.'?errorMessage=Something Went Wrong');
                                            exit();
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                $this->_messageManager->addErrorMessage(
                    __("Something Went Wrong. %1.", $e->getMessage())
                );
                $this->_logger->critical('Number Reservation error!');
                $this->_logger->critical($e);
                $this->saveLog("Number Reservation Exception");
                $this->saveLog($e);
                //$this->_httpRedirect->setRedirect($url.'?errorMessage=Something Went Wrong.');
                header('Location: '.$url.'?errorMessage=Something Went Wrong');
                exit();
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
        $logger->info('NumberReservation: => ' . print_r($data, true));
    }

    public function deliveryReauestAPI($quote, $quoteItems){
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/DeliveryRequestApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $objDate = $objectManager->create('\Magento\Framework\Stdlib\DateTime\DateTime');
        $date = $objDate->date('Y-m-d');
        $nextdate = $objDate->date('Y-m-d m:s', strtotime($date." +3 days"));
        $hostURL = $this->_generalConfigHelper->getHostURL();
        $reservationAPI = '/v1/apigee/tbldelivery/deliveryrequest';
        $deliveryRequestAPI = $hostURL.$reservationAPI;
        $msisdn = $this->_generalConfigHelper->getCustomerNumber();
        $latitude = ($quote->getShippingAddress()->getData('latitude')) ? $quote->getShippingAddress()->getData('latitude') : "";
        $longitude = ($quote->getShippingAddress()->getData('longitude')) ? $quote->getShippingAddress()->getData('longitude') : "";
        $shopId = ($quote->getDeliveryShopId()) ? $quote->getDeliveryShopId() : 10817;
        $cityId = ($quote->getDeliveryCityId()) ? $quote->getDeliveryCityId() : 1;
        $districtId = ($quote->getDeliveryDistrictId()) ? $quote->getDeliveryDistrictId() : 5002;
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
               "receipt_id":"'.rand().'",
               "city_id":'. $cityId .',
               "district_id":'.$districtId.',
               "customer_location":{"latitude":'.$latitude.',"longitude":'.$longitude.'},
               "expected_delivery_datetime":"'.$nextdate.'",
               "reference_point":"",
               "customer_name":"'.$this->_simPurchaseHelperData->getCustomer()->getName().'",
               "customer_msisdn":"'.$msisdn.'",
               "operator_id":"077",
               "operator_name":"ASIACELL",
               "lang":"en",
               "items":'.$quoteItems.',
               "delivery_fee": '.$quote->getShippingAddress()->getShippingAmount().',
               "total_price":'.$quote->getGrandTotal().'},
            "channelid": "ASIAMALL"
           }';
        
        $logger->info("Request Data Json");
        $logger->info('NumberReservation: => ' . print_r($requestDataJson, true));
        $logger->info('NumberReservation: => ' . $deliveryRequestAPI);
        
        $deliverResponse = $this->_generalConfigHelper->callAPIRequest($deliveryRequestAPI, $requestDataJson);   
        
        $logger->info("Response Data Json");
        $logger->info('NumberReservation: => ' . print_r($deliverResponse, true));
        
    }
}
