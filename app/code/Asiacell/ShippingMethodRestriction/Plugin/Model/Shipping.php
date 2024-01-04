<?php
/**
 * @category   Asiacell
 * @package    Asiacell_ShippingMethodRestriction
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\ShippingMethodRestriction\Plugin\Model;

use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;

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
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * Storepickup constructor.
     * @param \Webkul\Marketplace\Helper\Data $marketplaceHelperData
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param Json $json
     */
    public function __construct(
        \Webkul\Marketplace\Helper\Data $marketplaceHelperData,
        \Magento\Checkout\Model\Session $checkoutSession,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        Json $json
    ) {
        $this->_marketplaceHelperData = $marketplaceHelperData;
        $this->_checkoutSession = $checkoutSession;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_json = $json;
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
					if ($pid == '2481') {
                        $isSeller = true;
                        break;
                    }
                    $isOnlinePaymentSelected = $this->checkOnlinePayment($quoteItem);
                    if ($isOnlinePaymentSelected) {
                        $isSeller = true;
                        break;
                    }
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
     * Validate the params
     */
    public function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) !== '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) !== '')
            && (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
            && (isset($data['sim_payment_option_type']) && trim($data['sim_payment_option_type']['value']) == '1')
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Checked the online payment selected at sim purchase journey
     * 
     * @return boolean
     */
    public function checkOnlinePayment($quoteItem)
    {
        $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
        if ($optionCollection->getSize() > 0) {
            $options = $optionCollection->getOptionsByItem($quoteItem);
            if ($options) {
                $additionalOptions = [];
                foreach ($options as $option) {
                    if ($option->getCode() === 'additional_options') {
                        $additionalOptions = $this->_json->unserialize($option->getValue());
                    }
                }
                if (count($additionalOptions) > 0) {
                    $validatePostData = $this->validatePostData($additionalOptions);
                    if ($validatePostData) {
                        return true;
                    }
                }
            }
        }
        return false;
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