<?php

namespace Asiacell\GeneralConfig\Helper;

use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ProductRepository;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;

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
    ) {
        parent::__construct($context);
        $this->productRepository = $productRepository;
        $this->quote = $checkoutSession->getQuote();
        $this->categoryFactory = $categoryFactory;
    }

    public function getCurrency()
    {
        return 'IQD';
    }

    public function getTotals()
    {
        return floatval($this->quote->getData('grand_total'));
    }

    public function getItemsCount()
    {
        return $this->quote->getVisibleItems();
    }

    public function getItemName($item)
    {
        return $item->getName();
    }

    public function getItemId($item)
    {
        return $item->getId();
    }

    public function getItemPrice($item)
    {
        return $item->getPrice();
    }

    public function getItemBrand($item)
    {
        $product = $item->getProduct();
        $product = $this->productRepository->get($product->getSku());
        $optionText = '';
        $attr = $product->getResource()->getAttribute('brand');
        if ($attr) {
            $optionText = $attr->getSource()->getOptionText($product->getBrand());
            return $optionText;
        } else {
            return 'undefined';
        }
    }

    public function getItemCategories($item)
    {
        $categoryNames = [];
        $product = $item->getProduct();
        $categoryIds = $product->getCategoryIds();

        foreach ($categoryIds as $categoryId) {
            $category = $this->categoryFactory->create()->load($categoryId);
            $categoryNames[] = $category->getName();
        }

        return $categoryNames;
    }

    public function isConfigurable($item)
    {
        $product = $item->getProduct();
        if ($product->getData('type_id')=='configurable') {
            return true;
        } else {
            return false;
        }
    }

    public function getItemVariant($item)
    {
        if ($this->isConfigurable($item)) {
            return $item->getSku();
        } else {
            return 'undefined';
        }
    }

    public function getItemQuantity($item)
    {
        return $item->getQty();
    }
    public function getAnalyticsData()
    {
        $items = [];

        foreach ($this->quote->getAllVisibleItems() as $count => $item) {
            $itemData = [
                'item_name' => $this->getItemName($item),
                'item_id' => $this->getItemId($item),
                'price' => floatval($this->getItemPrice($item)),
                'item_brand' => $this->getItemBrand($item) ?: "undefined",
                'item_category' => 'undefined',
                'item_category2' => 'undefined',
                'item_category3' => 'undefined',
                'item_category4' => 'undefined',
                'item_category5' => 'undefined',
                'item_variant' => $this->getItemVariant($item),
                'quantity' => $this->getItemQuantity($item),
                'item_list_name' => $this->getItemListName($item),
                'item_list_id' => $this->getItemListId($item),
                'index' => $count // Assuming $count starts from 0
            ];
            $categoryNames = $this->getItemCategories($item);
            foreach ($categoryNames as $index => $categoryName) {
                if ($index == 0) {
                    $itemData["item_category"] = $categoryName;
                } else {
                    $itemData["item_category" . ($index + 1)] = $categoryName;
                }
            }

            $items[] = $itemData;
        }

        return $items; // Return the encoded items array
    }
    public function getProuctFromQuote($id)
    {
        $items = $this->quote->getAllVisibleItems();
        foreach ($items as $item) {
            if ($item->getProduct()->getId() === $id) {
                return $item;
            }
        }

        return false;
    }
    public function getItemFromQuote($id)
    {
        $items = $this->quote->getAllVisibleItems();
        foreach ($items as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }

        return false;
    }

    public function getAddtoCartPayload($id, $quantity)
    {
        if ($quantity!=1) {
            $item= $this->getProuctFromQuote($id);
        }
        else{
            $item = $this->getItemFromQuote($id);
        }
        $itemData = [
            'item_name' => $this->getItemName($item),
            'item_id' => $this->getItemId($item),
            'price' => floatval($this->getItemPrice($item)),
            'item_brand' => $this->getItemBrand($item) ?: "undefined",
            'item_category' => 'undefined',
            'item_category2' => 'undefined',
            'item_category3' => 'undefined',
            'item_category4' => 'undefined',
            'item_category5' => 'undefined',
            'item_variant' => $this->getItemVariant($item),
            'quantity' => $this->getItemQuantity($item),
            'item_list_name' => $this->getItemListName($item),
            'item_list_id' => $this->getItemListId($item),
            'index' => 'undefined'
        ];
        $categoryNames = $this->getItemCategories($item);
        foreach ($categoryNames as $index => $categoryName) {
            if ($index == 0) {
                $itemData["item_category"] = $categoryName;
            } else {
                $itemData["item_category" . ($index + 1)] = $categoryName;
            }
        }
        return $itemData;
    }
    public function getProductClickPayload($id)
    {
        $product = $this->productRepository->getById($id);
        $optionText = '';
        $attr = $product->getResource()->getAttribute('brand');
        if ($attr) {
            $optionText = $attr->getSource()->getOptionText($product->getBrand());
        }
        $categoryCollection = $product->getCategoryCollection();
        $categoryCollection->addAttributeToSelect('name');
        $parentCategory = $categoryCollection->getLastItem();
        $categoryIds = $product->getCategoryIds();
        foreach ($categoryIds as $categoryId) {
            $category = $this->categoryFactory->create()->load($categoryId);
            $categoryNames[] = $category->getName();
        }
        $productTypeInstance = $product->getTypeInstance();
        $childProducts = $productTypeInstance->getUsedProducts($product);
        $items = [
            'item_name' =>$product->getName(),
            'item_id' => $product->getId(),
            'price' => floatval($childProducts[0]->getPrice()),
            'item_brand' => $optionText ?: 'undefined',
            'item_category' => 'undefined',
            'item_category2' => 'undefined',
            'item_category3' => 'undefined',
            'item_category4' => 'undefined',
            'item_category5' => 'undefined',
            'item_variant' => $childProducts[0]->getSku(),
            'item_list_name' =>  $parentCategory->getName(),
            'item_list_id' => $parentCategory->getID(),
            'index' => 'undefined',
        ];
        foreach ($categoryNames as $index => $categoryName) {
            if ($index == 0) {
                $items["item_category"] = $categoryName;
            } else {
                $items["item_category" . ($index + 1)] = $categoryName;
            }
        }

        return $items;
    }

    public function getItemListName($item)
    {
        $product = $item->getProduct();
        $categoryCollection = $product->getCategoryCollection();
        $categoryCollection->addAttributeToSelect('name');
        $parentCategory = $categoryCollection->getLastItem();
        return $parentCategory->getName();
    }

    public function getItemListId($item)
    {
        $product = $item->getProduct();
        $categoryCollection = $product->getCategoryCollection();
        $categoryCollection->addAttributeToSelect('name');
        $parentCategory = $categoryCollection->getLastItem();
        $parentCategoryId = $parentCategory->getId();
        return $parentCategoryId;
    }
    public function getDetailPagePayload($product)
    {
        $product = $this->productRepository->get($product->getSku());
        $optionText = '';
        $attr = $product->getResource()->getAttribute('brand');
        if ($attr) {
            $optionText = $attr->getSource()->getOptionText($product->getBrand());
        }
        $categoryCollection = $product->getCategoryCollection();
        $categoryCollection->addAttributeToSelect('name');
        $parentCategory = $categoryCollection->getLastItem();
        $categoryIds = $product->getCategoryIds();
        foreach ($categoryIds as $categoryId) {
            $category = $this->categoryFactory->create()->load($categoryId);
            $categoryNames[] = $category->getName();
        }
        $productTypeInstance = $product->getTypeInstance();
        $childProducts = $productTypeInstance->getUsedProducts($product);
        $items = [
                'item_name' =>$product->getName(),
                'item_id' => $product->getId(),
                'price' => floatval($childProducts[0]->getPrice()),
                'item_brand' => $optionText ?: 'undefined',
                'item_category' => 'undefined',
                'item_category2' => 'undefined',
                'item_category3' => 'undefined',
                'item_category4' => 'undefined',
                'item_category5' => 'undefined',
                'item_variant' => $childProducts[0]->getSku(),
                'item_list_name' =>  $parentCategory->getName(),
                'item_list_id' => $parentCategory->getID(),
                'index' => 'undefined',
    ];
        foreach ($categoryNames as $index => $categoryName) {
            if ($index == 0) {
                $items["item_category"] = $categoryName;
            } else {
                $items["item_category" . ($index + 1)] = $categoryName;
            }
        }

        return $items;
    }
}
