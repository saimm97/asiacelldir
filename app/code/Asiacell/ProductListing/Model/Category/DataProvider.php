<?php
namespace Asiacell\ProductListing\Model\Category;

class DataProvider extends \Magento\Catalog\Model\Category\DataProvider
{

    protected function getFieldsMap()
    {
        $fields = parent::getFieldsMap();
        $fields['content'][] = 'category_icon'; // custom image field

        return $fields;
    }
}
