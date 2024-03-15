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
    public function getProductCategories($product)
    {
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
                'index' => $count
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

        return $items;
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
        } else {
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
        $categoryNames = $this->getProductCategories($product);
        $items = [
            'item_name' =>$product->getName(),
            'item_id' => $product->getId(),
            'price' => floatval($product->getPrice()),
            'item_brand' => $optionText ?: 'undefined',
            'item_category' => 'undefined',
            'item_category2' => 'undefined',
            'item_category3' => 'undefined',
            'item_category4' => 'undefined',
            'item_category5' => 'undefined',
            'item_variant' =>'undefined',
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
    public function getProductBrand($product)
    {
        $attr = $product->getResource()->getAttribute('brand');
        if ($attr) {
            $optionText = $attr->getSource()->getOptionText($product->getBrand());
            return $optionText;
        }
        return 'undefined';
    }
    public function getDetailPagePayload($product)
    {
        $product = $this->productRepository->get($product->getSku());
        $optionText = $this->getProductBrand($product);
        $categoryCollection = $product->getCategoryCollection();
        $categoryCollection->addAttributeToSelect('name');
        $parentCategory = $categoryCollection->getLastItem();
        $categoryNames = $this->getProductCategories($product);

        $items = [
            'item_name' =>$product->getName(),
            'item_id' => $product->getId(),
            'price' => $product->getPrice(),
            'item_brand' => $optionText ?: 'undefined',
            'item_category' => 'undefined',
            'item_category2' => 'undefined',
            'item_category3' => 'undefined',
            'item_category4' => 'undefined',
            'item_category5' => 'undefined',
            'item_variant' => 'undefined',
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
    public function getOrderData($id)
    {
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $order = $objectManager->create('\Magento\Sales\Model\OrderRepository')->get($id);
        $count = 0;
        $processedNames = [];
        $items = [];
        foreach ($order->getAllItems() as $item) {
            if ($item->getPrice() != 0) {
                $name = $item->getName();
                if (!in_array($name, $processedNames)) {
                    $processedNames[] = $name;
                    $itemData = [
                        'item_name' => $item->getName(),
                        'item_id' => $item->getID(),
                        'price' => floatval($item->getPrice()),
                        'item_brand' => $this->getItemBrand($item) ? $this->getItemBrand($item) : 'undefined',
                        'item_category' => 'undefined',
                        'item_category2' => 'undefined',
                        'item_category3' => 'undefined',
                        'item_category4' => 'undefined',
                        'item_category5' => 'undefined',
                        'item_variant'=>'undefined',
                        'quantity' => $item->getQtyOrdered(),
                        'item_list_name' => $this->getItemListName($item),
                        'item_list_id' => $this->getItemListId($item),
                        'index' => $count
                    ];
                    $count = $count + 1;
                    if ($item->getProductType() === 'configurable') {
                        $itemData["item_variant"] = $item->getSku();
                    }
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
            }
        }

        return $items;
    }
    public function getProductData($productIds)
    {
        $productsData = [];
        foreach ($productIds as $productId) {
            $product = $this->productRepository->getById($productId);
            if ($product->getTypeId() == 'configurable') {
                $price = $product->getPriceInfo()->getPrice('final_price')->getValue();
            } else {
                $price = $product->getPrice();
            }
            $categoryNames = $this->getProductCategories($product);
            $productData = [
                'item_name' => $product->getName(),
                'item_id' => $product->getId(),
                'price' => floatval($price),
                'item_brand' => $this->getProductBrand($product) ? $this->getProductBrand($product) : 'undefined',
                'item_category' => 'undefined',
                'item_category2' => 'undefined',
                'item_category3' => 'undefined',
                'item_category4' => 'undefined',
                'item_category5' => 'undefined',
                'index' => count($productsData) + 1
            ];
            foreach ($categoryNames as $index => $categoryName) {
                if ($index == 0) {
                    $productData["item_category"] = $categoryName;
                } else {
                    $productData["item_category" . ($index + 1)] = $categoryName;
                }
            }
            $productsData[] = $productData;
        }
        return $productsData;
    }
}
