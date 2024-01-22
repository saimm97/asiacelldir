<?php
namespace Asiacell\Order\Observer;
use Magento\Framework\ObjectManager\ObjectManager;

class Checkoutordersuccess implements \Magento\Framework\Event\ObserverInterface
{
    /**
     * @var \Magento\Framework\ObjectManager\ObjectManager
     */
    protected $_objectManager;
    protected $_orderFactory;
    protected $_checkoutSession;
    protected $helper;
    protected $customer;
    protected $messageManager;
    protected $resultRedirectFactory;
    protected $_customerRepositoryInterface;
    public $couponConfiguration;
    public function __construct(
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Sales\Model\OrderFactory $orderFactory,
        \Asiacell\Order\Helper\Data $helperData,
        \Magento\Framework\ObjectManager\ObjectManager $objectManager,
        \Magento\Framework\Message\ManagerInterface $messageManager,
        \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        \Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface,
        \Asiacell\User\Helper\Coupon $couponConfiguration
    ) {
        $this->_objectManager = $objectManager;
        $this->_orderFactory = $orderFactory;
        $this->_checkoutSession = $checkoutSession;
        $this->helper = $helperData;
        $this->messageManager = $messageManager;
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->couponConfiguration = $couponConfiguration;
    }

    /**
     * This is the method that fires when the event runs.
     *
     * @param \Magento\Framework\Event\Observer $observer
     */
    public function execute(\Magento\Framework\Event\Observer $observer )
    {
        $orderIds = $observer->getEvent()->getOrderIds();
        if (count($orderIds)) {
            $orderId = $orderIds[0];  $this->saveLog('Order Placed '.$orderId);
            $order = $this->_orderFactory->create()->load($orderId); $this->saveLog($order->getData());
            $this->couponConfiguration->deleteCoupon($order->getCouponCode());
            $storeId=$order->getStoreId();
            $customerId = $order->getCustomerId();
            $om = \Magento\Framework\App\ObjectManager::getInstance();
            $customer = $om->create('Magento\Customer\Model\Customer')->load($customerId);
            if ($customer) {
               $reciver=$customer->getCountryCode().$customer->getMobileNumber();
                if ($reciver) {
                    $message= $this->helper->getOrderSmsStore($storeId);
                    $language= $this->helper->getLanguageNumber($storeId);
                    $this->saveLog($reciver.$message.$language);
                    $result=$this->helper->sendOrderMessage($reciver, $message, $language);
                    $this->saveLog($result);
                    if ($result['error'] == true) {
                        $message = "Your Order Placed Successfully And Order Message ".$result['message'];
                       $this->messageManager->addError($message);
                    } else {
                       $message = "Your Order Placed Successfully And Order Message will be sent soon";
                       $this->messageManager->addSuccess(__($message));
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
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ordersucesssms.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('order placed => ' . print_r($data, true));
    }
    public function getCustomerData($id)
    {
      return $this->_customerRepositoryInterface->getById($id);
    }
}
