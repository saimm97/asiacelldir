<?php

namespace Asiacell\Preorder\Ui\Component\Listing\Columns;

use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Class Actions
 */
class Productdetails extends Column
{
    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {   
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as & $item) {
                if (!empty($item['selected_options'])) {
                 $productDetails=json_decode($item['selected_options']);
                 $proData=[];
                 foreach ($productDetails as $key => $value) {
                    $proData[] =  $key.' '.$value;
                 }
                 $item['selected_options']=  $proData;
                } else {
                   $proData='';
                }
                

            }
        }
        return  $dataSource;
    }
}
