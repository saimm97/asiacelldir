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
 
class QuoteToOrderItemAdditionalOptions implements ObserverInterface
{
    /**
     * @var ManagerInterface
     */
    private $messageManager;

    /**
     * @param ManagerInterface $messageManager,
     */
    public function __construct(
        ManagerInterface $messageManager,
    ) {
        $this->messageManager = $messageManager;
    }

    /**
     * @param \Magento\Framework\Event\Observer $observer
     */
    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        try {
            $quote = $observer->getQuote();
            $order = $observer->getOrder();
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
