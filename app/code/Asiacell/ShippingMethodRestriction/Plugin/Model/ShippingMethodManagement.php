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
class ShippingMethodManagement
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
     * Estimate by address
     */
    public function afterEstimateByExtendedAddress($shippingMethodManagement, $output)
    {
        return $this->filterOutput($output);
    }

    /**
     * Filter out the shipping method based on products
     */
    private function filterOutput($output)
    {
        $allowedShipping = [];
        foreach ($output as $shippingMethod) {
            if ($this->isOtherVendor()) {
                if ($shippingMethod->getCarrierCode() !== 'storepickup' && $shippingMethod->getMethodCode() !== 'storepickup') {
                    $allowedShipping[] = $shippingMethod;
                }
            }
        }
        if ($allowedShipping) {
            return $allowedShipping;
        }
        return $output;
    }

    /**
     * Checked the vendor whether it is asiacell or not
     * 
     * @return bool
     */
    private function isOtherVendor() {
        $isSeller = false;
        $quote = $this->_checkoutSession->getQuote();
        if ($quote->getItemsCount() > 0) {
            $quoteItems = $quote->getAllVisibleItems();
            foreach ($quoteItems as $quoteItem) {
                if (!$isSeller) {
                    $seller_id = '';
                    $marketplaceProduct = $this->_marketplaceHelperData->getSellerProductDataByProductId($quoteItem->getProduct()->getId());
                    foreach ($marketplaceProduct as $value) {
                        $seller_id = $value['seller_id'];
                    }
                    if ($seller_id !== "") {
                        $isSeller = true;
                    }
                } else {
                    break;
                }
            }
        }
        return $isSeller;
    }
}