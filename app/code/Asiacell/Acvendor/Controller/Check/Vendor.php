<?php

namespace Asiacell\Acvendor\Controller\Check;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use \Magento\Checkout\Model\Session as CheckoutSession;
use \Webkul\Marketplace\Helper\Data as MarketplaceHelperData;

class Vendor extends Action
{
    /**
     * @var ResultFactory
     */
    protected $_resultFactory;

    /**
     * @var CheckoutSession
     */
    protected $_checkoutSession;

    /**
     * @var MarketplaceHelperData
     */
    protected $_marketplaceHelperData;

    /**
     * @param Context $context
     * @param ResultFactory $resultFactory
     * @param CheckoutSession $checkoutSession
     * @param MarketplaceHelperData $marketplaceHelperData
     */
    public function __construct(
        Context $context,
        ResultFactory $resultFactory,
        CheckoutSession $checkoutSession,
        MarketplaceHelperData $marketplaceHelperData
    ) {
        $this->_resultFactory = $resultFactory;
        $this->_checkoutSession = $checkoutSession;
        $this->_marketplaceHelperData = $marketplaceHelperData;
        parent::__construct($context);
    }

    /**
     * Checked the vendor whether it is asiacell or not
     *
     * @return \Magento\Framework\Controller\Result\RedirectFactory
     */
    public function execute()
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
                    if ($sellerId != "") {
                        $isSeller = true;
                    }
                } else {
                    break;
                }
            }
        }
        $resultJson = $this->_resultFactory->create(ResultFactory::TYPE_JSON);
        $resultJson->setData(
            [
                "isSeller" => $isSeller
            ]
        ); 
        return $resultJson;
    }
}
