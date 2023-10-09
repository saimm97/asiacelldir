<?php
namespace Asiacell\Customcheckout\Observer;

use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\Event\ObserverInterface;

class PayNowLaterObserver implements ObserverInterface
{
    /**
     * @var \Magento\Framework\ObjectManagerInterface
     */
    protected $quoteRepository;
    
    protected $_orderExtensionFactory;

    /**
     * @param \Magento\Framework\ObjectManagerInterface $objectmanager
     */
    public function __construct(
        \Magento\Quote\Model\QuoteRepository $quoteRepository,
        \Magento\Sales\Api\Data\OrderExtensionFactory $orderExtensionFactory
    )
    {
        $this->quoteRepository = $quoteRepository;
        $this->_orderExtensionFactory = $orderExtensionFactory;
    }

    public function execute(EventObserver $observer)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/custom.log');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $order = $observer->getOrder();
        $quote = $this->quoteRepository->get($order->getQuoteId());
        $logger->info('payNow:-'.$quote->getPaynowAmount());
        $logger->info('payLater:-'.$quote->getPaylaterAmount());
        $order->setPaynowAmount( $quote->getPaynowAmount() );
        $order->setPaylaterAmount( $quote->getPaylaterAmount() );
        
        return $this;
    }
}