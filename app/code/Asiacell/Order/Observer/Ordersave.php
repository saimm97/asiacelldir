<?php
namespace Asiacell\Order\Observer;
use Magento\Framework\ObjectManager\ObjectManager;

class Ordersave implements \Magento\Framework\Event\ObserverInterface 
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
    \Magento\Framework\Message\ManagerInterface $messageManager,
    \Asiacell\Order\Helper\Data $helperData,
    \Magento\Framework\ObjectManager\ObjectManager $objectManager
        ) {
        $this->_objectManager = $objectManager;        
        $this->_orderFactory = $orderFactory;
        $this->messageManager = $messageManager;
        $this->helper = $helperData;        
    }
	 public function execute(\Magento\Framework\Event\Observer $observer)
	    {
        $order = $observer->getEvent()->getOrder();
        $orderId = $order->getEntityId();
        //echo "<pre>"; dd($order->getData()); exit;
        try {
            if ($order) { $this->saveLog('Order Deliver SMS '); //$this->saveLog($order->getData());
               if ($order->getState() == 'processing') {
                $storeId=$order->getStoreId();
                $customerId = $order->getCustomerId();
                $om = \Magento\Framework\App\ObjectManager::getInstance();
                $customer = $om->create('Magento\Customer\Model\Customer')->load($customerId);  
                if ($customer) {
                   $reciver=$customer->getCountryCode().$customer->getMobileNumber(); 
                    if ($reciver) {
                        $message= $this->helper->getOrderDeliveryStore($storeId); 
                        $language= $this->helper->getLanguageNumber($storeId);
                        $this->saveLog($reciver.$message.$language);
                        $result=$this->helper->sendOrderMessage($reciver, $message, $language);
                        $this->saveLog($result);
                        if ($result['error'] == true) {
                            $message = "Order Delivered Successfully And Order Message ".$result['message'];
                           $this->messageManager->addError($message);
                        } else {
                           $message = "Order Delivered Successfully "; 
                           $this->messageManager->addSuccess(__($message)); 
                        }
                        
                    }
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
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/orderstatuschangesms.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('order Delivery SMS=> ' . print_r($data, true));
    }
}