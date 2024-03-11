<?php

namespace Asiacell\GeneralConfig\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Catalog\Model\ProductRepository;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Catalog\Model\CategoryFactory;

class GoogleAnalyticHelper extends AbstractHelper
{
    /**
     * @var ProductRepository
     */
    protected $productRepository;

    /**
     * @var CheckoutSession
     */
    protected $checkoutSession;

    /**
     * Constructor
     *
     * @param Context $context
     * @param ProductRepository $productRepository
     * @param CheckoutSession $checkoutSession
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        Context           $context,
        ProductRepository $productRepository,
        CheckoutSession $checkoutSession,
        CategoryFactory   $categoryFactory
    )
    {
        parent::__construct($context);
        $this->productRepository = $productRepository;
        $this->quote = $checkoutSession->getQuote();
        $this->categoryFactory = $categoryFactory;
    }

    public function getCurrency(){
        return 'USD helper';
    }

    public function getTotals(){
        return $this->quote->getData('grand_totals');
    }

    public function getItemsCount(){
        return $this->quote->getVisibleItems();
    }

    public function getItemName($item){
        return $item->getName();
    }

    public function getItemId($item){
        return $item->getId();
    }

    public function getItemPrice($item){
        return $item->getPrice();
    }

    public function getItemBrand($item){
        $product = $item->getProduct();
        $product = $this->productRepository->get($product->getSku());
        $optionText = ''; $attr = $product->getResource()->getAttribute('brand');
        if ($attr) {
            $optionText = $attr->getSource()->getOptionText($product->getBrand());
            return $optionText;
        }else{
            return 'undefined';
        }
    }

    public function getItemCategories($item){
        $categoryNames = [];
        $product = $item->getProduct();
        $categoryIds = $product->getCategoryIds();

        foreach ($categoryIds as $categoryId) {
            $category = $this->categoryFactory->create()->load($categoryId);
            $categoryNames[] = $category->getName();
        }

        return $categoryNames;
    }

    public function isConfigurable($item){
        $product = $item->getProduct();
        if($product->getData('type_id')=='configurable') {
            return true;
        }else{
            return false;
        }
    }

    public function getItemVariant($item){
        if($this->isConfigurable($item)){
            return $item->getSku();
        }else{
            return 'undefined';
        }
    }

    public function getItemQuantity($item){
        return $item->getQty();
    }

    public function getItemListName($item){
        $product = $item->getProduct();
        $categoryCollection = $product->getCategoryCollection();
        $categoryCollection->addAttributeToSelect('name');
        $parentCategory = $categoryCollection->getLastItem();
        return $parentCategory->getName();
    }

    public function getItemListId($item){
        $product = $item->getProduct();
        $categoryCollection = $product->getCategoryCollection();
        $categoryCollection->addAttributeToSelect('name');
        $parentCategory = $categoryCollection->getLastItem();
        $parentCategoryId = $parentCategory->getId();
        return $parentCategoryId;
    }

}
