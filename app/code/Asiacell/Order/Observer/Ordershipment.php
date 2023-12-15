<?php
namespace Asiacell\Order\Observer;
use Magento\Framework\ObjectManager\ObjectManager;

class Ordershipment implements \Magento\Framework\Event\ObserverInterface 
{
	 /**
	 * @var \Magento\Framework\ObjectManager\ObjectManager
	 */
	protected $_objectManager;
	protected $_orderFactory;	
    protected $helper;
    protected $messageManager;
    public function __construct(        
   
        \Magento\Sales\Model\OrderFactory $orderFactory,
        \Asiacell\Order\Helper\Data $helperData,
        \Magento\Framework\Message\ManagerInterface $messageManager,
        \Magento\Framework\ObjectManager\ObjectManager $objectManager
    ) {
        $this->_objectManager = $objectManager;        
        $this->_orderFactory = $orderFactory;
        $this->helper = $helperData;  
        $this->messageManager = $messageManager;      
    }
    /**
     *
     * @param \Magento\Framework\Event\Observer $observer
     * @return $this
     */
	 public function execute(\Magento\Framework\Event\Observer $observer)
	    {
        $shipment = $observer->getEvent()->getShipment();
        /** @var \Magento\Sales\Model\Order $order */
        $order = $shipment->getOrder();
        $orderId = $order->getEntityId();
        try {
            $storeId=$order->getStoreId();
            $customerId = $order->getCustomerId();
            $om = \Magento\Framework\App\ObjectManager::getInstance();
            $customer = $om->create('Magento\Customer\Model\Customer')->load($customerId);
            if ($customer) {
                $reciver=$customer->getCountryCode().$customer->getMobileNumber();
                if ($reciver) {
                    $message= $this->helper->getOrderDeliveryStore($storeId); 
                    $language= $this->helper->getLanguageNumber($storeId);
                    $this->saveLog('Order Shipment Result');
                    $result=$this->helper->sendOrderMessage($reciver, $message, $language);
                    $this->saveLog($result);
                    if ($result['error'] == true) {
                        $message = "Your Order Shipment Successfully Completed Order ".$result['message'];
                       $this->messageManager->addError($message);
                    } else {
                       $message = "Your Order Shipment Successfully Completed "; 
                       $this->messageManager->addSuccess(__($message)); 
                    }
                } 
                
            }
        } catch (Exception $e) {
            $this->saveLog($e->getMessage());
        }
        return $this;
	    }
        /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ordershipmentsms.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('order Ship=> ' . print_r($data, true));
    }
}