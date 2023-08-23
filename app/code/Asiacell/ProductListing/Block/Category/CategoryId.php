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
}
