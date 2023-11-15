<?php

namespace Asiacell\Order\Plugin\Block\Items;
class AbstractItems
{
    public function beforegetItemHtml(\Magento\Sales\Block\Items\AbstractItems $subject, $item)
    {
        $itemData = $item->getData();
        if (isset($itemData['product_options']) && $itemData['product_options']){
           $optionsArray = $item->getData('product_options');
           $additionalOptions = $optionsArray['additional_options'] ?? [];
           if (!empty($additionalOptions)) {foreach ($additionalOptions as $key => &$options) {
               if ($options['label'] == 'Sim Cat Id' || $options['label'] == 'Class Id' || $options['label'] == 'Class Name') {
                   unset($additionalOptions[$key]);
               } else {
                   $options['label'] = __($options['label']);
                   $options['value'] = __($options['value']);
               }
           }
           $optionsArray['additional_options'] = $additionalOptions;
               $item->setData('product_options', $optionsArray);
           }
       }
    }
}
