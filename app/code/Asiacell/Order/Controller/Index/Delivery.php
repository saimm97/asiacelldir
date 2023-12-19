<?php
namespace Asiacell\Order\Controller\Index;
use Magento\Sales\Model\Order;
use Magento\Framework\App\Http\Context as HttpContext;
use Webkul\Marketplace\Model\OrdersFactory;

class Delivery extends \Magento\Framework\App\Action\Action
{
	protected $_pageFactory;
    protected $layoutFactory;
    protected $orderRepository;
    protected $order;
    	   /**
     * @var HttpContext
     */
    private HttpContext $httpContext;
        /**
     * @var OrdersFactory
     */
    protected $ordersFactory;
	public function __construct(
		\Magento\Framework\App\Action\Context $context,
		\Magento\Framework\View\Result\PageFactory $pageFactory,
		\Magento\Framework\View\LayoutFactory $layoutFactory,
		\Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
		HttpContext $httpContext,
		OrdersFactory $ordersFactory = null,
	     Order $order)
	{
		$this->_pageFactory = $pageFactory;
		$this->layoutFactory = $layoutFactory;
		$this->orderRepository = $orderRepository;
		$this->order = $order;
		$this->httpContext = $httpContext;
		$this->ordersFactory = $ordersFactory ?: \Magento\Framework\App\ObjectManager::getInstance()
            ->create(OrdersFactory::class);
		return parent::__construct($context);
	}

	public function execute()
	{   
       $order_id=$this->getRequest()->getParam('id');
       $order = $this->order->load($order_id);
       $sellerId= $this->getCusId();
       $marketplaceOrders = $this->ordersFactory->create()->getCollection()->addFieldToFilter('order_id', $order_id)->addFieldToFilter('seller_id', $sellerId)->getFirstItem();
       $coll=$marketplaceOrders->getData();
       if ($order) { 
       	//echo "<pre>"; print_r($order->getData()); exit();
            try {
            	if (!empty($coll)) {
		        $vendorOrder=$this->ordersFactory->create()->load($coll['entity_id']);
		         if ($vendorOrder->getOrderStatus() == 'complete') {
		          	$vendorOrder->setOrderStatus('delivered')->save();
		          } 
		        }
                $order->setStatus("delivered")->setState("delivered");
                $order->save();
                /* Order Ship SMS */
                $storeId=$order->getStoreId();
                $customerId = $order->getCustomerId();
                $customer = $this->_objectManager->create('Magento\Customer\Model\Customer')->load($customerId);  
                if ($customer) {
                $reciver=$customer->getCountryCode().$customer->getMobileNumber(); 
                    if ($reciver) {
                        $message= $this->_objectManager->create('Asiacell\Order\Helper\Data')->getOrderDeliveryStore($storeId); 
                        $language= $this->_objectManager->create('Asiacell\Order\Helper\Data')->getLanguageNumber($storeId);
                        $this->saveLog($reciver.$message.$language);
                        $result=$this->_objectManager->create('Asiacell\Order\Helper\Data')->sendOrderMessage($reciver, $message, $language);
                        $this->saveLog($result);
                        if ($result['error'] == true) {
                            $message = "Order Delivery not Successfull due to .".$result['message'];
                           $this->messageManager->addError($message);
                        } else {
                           $message = "Order Delivered Successfully "; 
                           $this->messageManager->addSuccess(__($message)); 
                        }
                        
                    }
                }
                /* Ends */
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage(__('You Order Not Delivered'));
            } 
        }    
            
        return $this->resultRedirectFactory->create()->setPath(
            'marketplace/order/view',
            [
                'id' => $order->getEntityId(),
                '_secure' => $this->getRequest()->isSecure(),
            ]
        );
		
	}
	public function getCusId()
    {
     return	 $this->httpContext->getValue('customer_id');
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
        $logger->info('order Delivery vendorSMS=> ' . print_r($data, true));
    }

}
