<?php

namespace Asiacell\Customcheckout\Plugin;

use Magento\Quote\Model\Quote\Item;
use Magento\Store\Model\StoreManagerInterface;
use Asiacell\Onboarding\Helper\Data;

class DefaultItem
{
    private $helperData;

    private $categoryFactory;

    private $storeManager;

    private $onboardingHelper;

    public function __construct(
        \Magento\Catalog\Model\CategoryFactory $categoryFactory,
        StoreManagerInterface $storeManager,
        Data $onboardingHelper
    ) {
        $this->categoryFactory = $categoryFactory;
        $this->storeManager = $storeManager;
        $this->onboardingHelper = $onboardingHelper;
    }

    public function aroundGetItemData(
        $subject,
        \Closure $proceed,
        Item $item
    ) {
        $data = $proceed($item);
        $outstandingBillProductId = $this->onboardingHelper->getConfigValue(Data::DISCOVERY_API_OUTSTANDINGBILLPRODUCTID);
        $product = $item->getProduct();
        $allowDeleteItem = 1;
        if ($product->getId() == $outstandingBillProductId) {
            $allowDeleteItem = 0;
        }
        
        $cats = $product->getCategoryIds(); 
        $pcat = current($cats); 
        $category = $this->categoryFactory->create()->load($pcat);
        $productCategory = $category ? $category->getName() : '';
        $productPrice = $product->getFinalPrice();
        $discount = $item->getDiscountAmount();
        $itemQty = $item->getQty();

        $productAttrSetId = $product->getAttributeSetId();
       
        $attr = [
            "is_allow_delete_item" => $allowDeleteItem,
            "productCategory" => $productCategory,
            "productPrice" => $productPrice,
            "productDiscount" => $discount,
            "productQty" => $itemQty
        ];

        return array_merge($data, $attr);
    }
}
