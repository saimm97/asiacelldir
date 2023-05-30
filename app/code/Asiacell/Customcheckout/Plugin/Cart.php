<?php

namespace Asiacell\Customcheckout\Plugin;

use Magento\Quote\Api\CartItemRepositoryInterface;
use Asiacell\Onboarding\Helper\Data;
use Asiacell\Onboarding\ViewModel\SimOnboarding;

class Cart
{
    private $cartItemRepository;

    private $helperData;

    private $simonboarding;

    public function __construct(
        CartItemRepositoryInterface $cartItemRepository,
        Data $helperData,
        SimOnboarding $simOnboarding
    ) {
        $this->cartItemRepository = $cartItemRepository;
        $this->helperData = $helperData;
        $this->simonboarding = $simOnboarding;
    }

    public function afterRemoveItem(
        $subject,
        $result,
        $itemId
    ) {
        $outstandingBillProductId = $this->helperData->getConfigValue(Data::DISCOVERY_API_OUTSTANDINGBILLPRODUCTID);
        $quote = $result->getQuote();
        $quoteItem = $quote->getItemById($itemId);
        if ($quoteItem && $quoteItem->getProductId()) {
            $productId = $quoteItem->getProductId();
            if ($quoteItem->getData()) {
                $options = $quoteItem->getOptionByCode('additional_options');
                if ($options && $options != '') {
                    $row = $options->getData();
                    if (isset($row['value'])) {
                        $addition_data = json_decode($row['value'], true);
                        if (isset($addition_data['selected_plan_id'])) {
                            $productId = $addition_data['selected_plan_id']['value'];
                        }
                    }
                }
            }
            
        }

        return $result;
    }
}
