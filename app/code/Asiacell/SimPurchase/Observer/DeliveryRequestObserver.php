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
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\App\RequestInterface;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Framework\Stdlib\DateTime\DateTime;

class DeliveryRequestObserver implements ObserverInterface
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
     * @var Curl
     */
    private $_curlClient;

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
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var CategoryFactory
     */
    protected $_categoryFactory;

    protected $dateTime;

    /**
     * @param Context $context
     * @param PsrLoggerInterface $logger
     * @param ManagerInterface $messageManager
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     * @param RequestInterface $request
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        Context $context,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        GeneralConfig $generalConfigHelper,
        Json $json,
        SimPurchaseData $simPurchaseHelperData,
        RequestInterface $request,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        CategoryFactory $categoryFactory,
        DateTime $dateTime
    ) {
        $this->_logger = $logger;
        $this->_messageManager = $messageManager;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_request = $request;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_categoryFactory = $categoryFactory;
        $this->dateTime = $dateTime;
    }

    /**
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/UnlockNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('UnLock Number');
        $this->_logger->debug('UnLock Number');

        $order = $observer->getOrder();
        $shippingMethod = $order->getShippingAddress()->getShippingMethod();
        if($shippingMethod==''){
            foreach ($order->getItems() as $quoteItem) {
                if ($quoteItem){
                      $qty = 1;  
                    if($quoteItem->getQtyOrdered() != "" && $quoteItem->getQtyOrdered() >= 0){ $qty = $quoteItem->getQtyOrdered();}
                    $quoteItemsData[]=array(
                        "id"=> $quoteItem->getProductId(),
                        "name"=>$quoteItem->getName(),
                        "details"=> $quoteItem->getName(),
                        "unit_price"=>$quoteItem->getPrice(),
                        "quantity"=>(int)$qty,
                        "total_price"=> $quoteItem->getPrice()*(int)$qty,
                    );
                }
            }
            $writer = new \Zend_Log_Writer_Stream(BP . '/pub/DeliveryRequestApiOrder.txt');
            $logger = new \Zend_Log();
            $logger->addWriter($writer);
            $quoteItems = json_encode($quoteItemsData);
            $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
            $objDate = $objectManager->create('\Magento\Framework\Stdlib\DateTime\DateTime');
            $date = $objDate->date('Y-m-d');
            $nextdate = $objDate->date('Y-m-d m:s', strtotime($date." +3 days"));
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
                "expected_delivery_datetime":"'.$nextdate.'",
                "reference_point":"",
                "customer_name":"'.$this->_simPurchaseHelperData->getCustomer()->getName().'",
                "customer_msisdn":"'.$msisdn.'",
                "operator_id":"077",
                "operator_name":"ASIACELL",
                "lang":"en",
                "items":'.$quoteItems.',
                "delivery_fee": '.$order->getShippingAmount().',
                "total_price":'.$order->getGrandTotal().'},
                "channelid": "ASIAMALL"
            }';
            
            $logger->info("Request Data Json");
            $logger->info('NumberReservation: => ' . print_r($requestDataJson, true));
            $logger->info('NumberReservation: => ' . $deliveryRequestAPI);
            
            
            $deliverResponse = $this->_generalConfigHelper->callAPIRequest($deliveryRequestAPI, $requestDataJson);
            $deliverResponseDecode = json_decode($deliverResponse);
            $order->setDeliveryRequestIdForTalabati($deliverResponseDecode->Id);
            $order->save();
            
            $logger->info("Response Data Json");
            $logger->info('Delivery Request: => ' . print_r($deliverResponse, true));
        }
    }
}
