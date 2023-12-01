<?php
/**
 * @category   Asiacell
 * @package    Asiacell_ShippingMethodRestriction
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\ShippingMethodRestriction\Plugin\Model;

/**
 * Shipping method restriction
 */
class Shipping
{
    /**
     * @var \Webkul\Marketplace\Helper\Data
     */
    private $_marketplaceHelperData;

    /**
     * @var \Magento\Checkout\Model\Session
     */
    protected $_checkoutSession;

    /**
     * Storepickup constructor.
     * @param \Webkul\Marketplace\Helper\Data $marketplaceHelperData
     * @param \Magento\Checkout\Model\Session $checkoutSession
     */
    public function __construct(
        \Webkul\Marketplace\Helper\Data $marketplaceHelperData,
        \Magento\Checkout\Model\Session $checkoutSession,
    ) {
        $this->_marketplaceHelperData = $marketplaceHelperData;
        $this->_checkoutSession = $checkoutSession;
    }

    /**
     * Filter out the shipping method based on products
     */
    public function aroundCollectCarrierRates(
        \Magento\Shipping\Model\Shipping $subject,
        \Closure $proceed,
        $carrierCode,
        $request
    )
    {
        if ($this->isOtherVendor()) {
            if ($carrierCode == 'storepickup') {
                return false;
            }
        }
        return $proceed($carrierCode, $request);
    }

    /**
     * Checked the vendor whether it is asiacell or not
     * 
     * @return bool
     */
    public function isOtherVendor()
    {
        $isSeller = false;
        $quote = $this->_checkoutSession->getQuote();
        if ($quote->getItemsCount() > 0) {
            $quoteItems = $quote->getAllVisibleItems();
			
            foreach ($quoteItems as $quoteItem) {
                if (!$isSeller) {
                    $sellerId = '';
                    $ownerId = '';
                    //$marketplaceProduct = $this->_marketplaceHelperData->getSellerProductDataByProductId($quoteItem->getProduct()->getId());
                    $sellerId = $this->_marketplaceHelperData->getSellerIdByProductId($quoteItem->getProduct()->getId());
					$pid = $quoteItem->getProduct()->getId();
					if($pid == '2481'){ $isSeller = true; break; }
                    /* $this->saveLog($marketplaceProduct->getData());
                    foreach ($marketplaceProduct as $value) {
                        $sellerId = $value['seller_id'];
                        if (isset($value['owner_id'])) {
                            $ownerId = $value['owner_id'];
                        }
                    }
                    if ($sellerId != "" && $ownerId != "") {
                        $isSeller = true;
                    } */
                    if ($sellerId != '') {
                        $isSeller = true;
                    }
                } else {
                    break;
                }
            }
        }
        return $isSeller;
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ShippingMethodRestriction.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('ShippingMethodRestriction => ' . print_r($data, true));
    }
}