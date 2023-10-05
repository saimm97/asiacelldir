<?php

namespace Asiacell\ProductListing\Block\Category;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;

class CategoryId
{

    protected $categoryCollectionFactory;
    public function __construct(CategoryCollectionFactory $categoryCollectionFactory)
    {
        $this->categoryCollectionFactory=$categoryCollectionFactory;
    }
    public function getId($name)
    {
        $categoryCollection = $this->categoryCollectionFactory->create();
        $categoryCollection->addAttributeToFilter('name', $name);
        $categoryCollection->setPageSize(1);
        return $categoryCollection->getFirstItem()->getId();
    }
    public function getTargetUrlBySku($sku,$storeCode)
    {
        if ($sku === 'online-payment-recharge') {
            if ($storeCode === 'default') {
                return 'https://www.asiacell.com/en/e-voucher';
            } elseif ($storeCode === 'ar') {
                return 'https://www.asiacell.com/e-voucher';
            } elseif ($storeCode === 'ku') {
                return 'https://www.asiacell.com/ku/e-voucher';
            }
            return 'https://www.asiacell.com/en/e-voucher';
        }

        return null;
    }
}
