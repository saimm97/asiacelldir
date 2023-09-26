<?php

namespace Asiacell\ProductListing\Block\Category;

class Sorter extends \Magento\Catalog\Block\Product\ListProduct
{
    public function customPriceSort($product1, $product2, $ascending = true): int
    {
        $price1 = $product1->getPrice();
        $price2 = $product2->getPrice();

        $price1 = floatval($price1);
        $price2 = floatval($price2);

        if ($price1 == $price2) {
            return 0;
        }

        if ($ascending) {
            return ($price1 < $price2) ? -1 : 1;
        } else {
            return ($price1 > $price2) ? -1 : 1;
        }
    }
    public function getLoadedProductCollection()
    {
        $collection = parent::getLoadedProductCollection();
        $collection->clear();
        $currentUrl = $this->getUrl('*/*/*', ['_current' => true, '_use_rewrite' => true]);
        $queryParams = [];
        parse_str(parse_url($currentUrl, PHP_URL_QUERY), $queryParams);

        if (isset($queryParams['product_list_dir']) && $queryParams['product_list_dir'] === 'asc') {
            $collectionArray = $collection->getItems();
            usort($collectionArray, function ($product1, $product2) {
                return $this->customPriceSort($product1, $product2, true);
            });
            $collection->removeAllItems();
            foreach ($collectionArray as $item) {
                $collection->addItem($item);
            }
        } elseif (isset($queryParams['product_list_dir']) && $queryParams['product_list_dir'] === 'desc') {
            $collectionArray = $collection->getItems();
            usort($collectionArray, function ($product1, $product2) {
                return $this->customPriceSort($product1, $product2, false);
            });
            $collection->removeAllItems();
            foreach ($collectionArray as $item) {
                $collection->addItem($item);
            }
        }

        return $collection;
    }
}
