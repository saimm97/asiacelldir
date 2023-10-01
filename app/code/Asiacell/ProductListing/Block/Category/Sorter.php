<?php

namespace Asiacell\ProductListing\Block\Category;

class Sorter extends \Magento\Catalog\Block\Product\ListProduct
{
    public function customPriceSort($product1, $product2,$ascending): int
    {
        $price1 = $product1->getData()['price'];
        $price2 = $product2->getData()['price'];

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



        if (isset($_GET['product_list_dir']) && $_GET['product_list_dir'] === 'asc') {
            $collectionArray = $collection->getItems();
            usort($collectionArray, function ($product1, $product2) {
                return $this->customPriceSort($product1, $product2, true);
            });
            $collection->removeAllItems();
            foreach ($collectionArray as $item) {
                $collection->addItem($item);
            }
        } elseif (isset($_GET['product_list_dir']) && $_GET['product_list_dir'] === 'desc') {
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
