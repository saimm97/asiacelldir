<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Observer;
 
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\DataObject\Copy as ObjectCopyService;
 
class QuoteToOrderItemAdditionalOptions implements ObserverInterface
{
    /**
     * @var ManagerInterface
     */
    private $messageManager;

    /**
     * @var ObjectCopyService
     */
    protected $_objectCopyService;

    /**
     * @param ManagerInterface $messageManager
     * @param ObjectCopyService $objectCopyService
     */
    public function __construct(
        ManagerInterface $messageManager,
        ObjectCopyService $objectCopyService
    ) {
        $this->messageManager = $messageManager;
        $this->_objectCopyService = $objectCopyService;
    }

    /**
     * @param \Magento\Framework\Event\Observer $observer
     */
    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        try {
            $quote = $observer->getQuote();
            $order = $observer->getOrder();
            $order->setData('count_attempted_reservation', $quote->getData('count_attempted_reservation'));
            $order->setData('reservation_json_response', $quote->getData('reservation_json_response'));
            $order->setData('is_success_reservation', $quote->getData('is_success_reservation'));
            $order->setData('is_failed_reservation', $quote->getData('is_failed_reservation'));
            $order->setData('failed_reservation_json_request', $quote->getData('failed_reservation_json_request'));
            $this->_objectCopyService->copyFieldsetToTarget('sales_convert_quote', 'to_order', $quote, $order);

            $quoteItems = [];
            // Map Quote Item with Quote Item Id
            foreach ($quote->getAllVisibleItems() as $quoteItem) {
                $quoteItems[$quoteItem->getId()] = $quoteItem;
            }
            foreach ($order->getAllVisibleItems() as $orderItem) {
                $quoteItemId = $orderItem->getQuoteItemId();
                if (isset($quoteItems[$quoteItemId])) {
                    $quoteItem = $quoteItems[$quoteItemId];
                    $additionalOptions = $quoteItem->getOptionByCode('additional_options');
                    
                    if (!empty($additionalOptions)) {
                        if ($additionalOptions->getValue()) {
                            // Get Order Item's other options
                            $options = $orderItem->getProductOptions();
                            // Set additional options to Order Item
                            $options['additional_options'] = json_decode($additionalOptions->getValue());
                            $orderItem->setProductOptions($options);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Additional options are not converted successfully!'));
        }
    }
}
