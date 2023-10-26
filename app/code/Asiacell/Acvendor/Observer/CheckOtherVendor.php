<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Acvendor
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\Acvendor\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Checkout\Model\Session;
use Asiacell\GeneralConfig\Helper\GeneralConfig;

/**
 * Asiacell Vendor CatalogProductSaveAfterObserver Observer.
 */
class CheckOtherVendor implements ObserverInterface
{
    /**
     * @var Session $checkoutSession
     */
    protected $_checkoutSession;

    /**
     * @var GeneralConfig $generalConfigHelper
     */
    protected $_generalConfigHelper;

    /**
     * @param Session $checkoutSession
     * @param GeneralConfig $generalConfigHelper
     */
    public function __construct(
        Session $checkoutSession,
        GeneralConfig $generalConfigHelper
    ) {
        $this->_checkoutSession = $checkoutSession;
        $this->_generalConfigHelper = $generalConfigHelper;
    }

    /**
     * Product save after event handler.
     *
     * @param \Magento\Framework\Event\Observer $observer
     */
    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        $isOtherVendor = false;
        $checkoutQuote = $this->_checkoutSession->getQuote();
        if ($checkoutQuote->getItemsCount() > 0) {
            $checkoutQuoteItems = $checkoutQuote->getAllItems();
            foreach ($checkoutQuoteItems as $checkoutQuoteItem) {
                $this->saveLog($checkoutQuoteItem->getProduct()->getName());
                $isVendor = $this->_generalConfigHelper->isOtherVendor($checkoutQuoteItem);
                if ($isVendor) {
                    $isOtherVendor = true;
                }
            }
        }

        setcookie("vendor_cookie_for_delivery_shop", "vendor_cookie_for_delivery_shop");
        if ($isOtherVendor) {
            setcookie("is_other_vendor", true);
        } else {
            setcookie("is_other_vendor", false);
        }
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/CheckOtherVendor.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Unlock Number On Time => ' . print_r($data, true));
    }
}
