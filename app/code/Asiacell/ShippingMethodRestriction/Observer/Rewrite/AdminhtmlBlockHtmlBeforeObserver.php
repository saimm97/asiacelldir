<?php
/**
 * @category   Asiacell
 * @package    Asiacell_ShippingMethodRestriction
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\ShippingMethodRestriction\Observer\Rewrite;

use Magento\Framework\Event\Observer as EventObserver;
use Magento\PricePermissions\Observer\ObserverData;

class AdminhtmlBlockHtmlBeforeObserver extends \Magento\PricePermissions\Observer\AdminhtmlBlockHtmlBeforeObserver
{
    /**
     * @param \Magento\Framework\Registry $coreRegistry
     * @param \Magento\Framework\App\RequestInterface $request
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param ObserverData $observerData
     * @param array $data
     */
    public function __construct(
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Framework\App\RequestInterface $request,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        ObserverData $observerData,
        array $data = []
    ) {
        parent::__construct($coreRegistry, $request, $storeManager, $observerData, $data);
    }

    /**
     * Handle adminhtml_block_html_before event
     *
     * @param EventObserver $observer
     * @return void
     */
    public function execute(EventObserver $observer)
    {
        /** @var $block Template */
        $block = $observer->getBlock();

        $this->_filterByBlockName($block);

        // Handle prices that are shown when admin reviews customers shopping cart
        if (@stripos($block->getNameInLayout(), 'customer_cart_') === 0) {
            if (!$this->observerData->isCanReadProductPrice()) {
                if ($block->getParentBlock()->getNameInLayout() == 'admin.customer.carts') {
                    $this->_removeColumnFromGrid($block, 'price');
                    $this->_removeColumnFromGrid($block, 'total');
                }
            }
        }
    }
}
