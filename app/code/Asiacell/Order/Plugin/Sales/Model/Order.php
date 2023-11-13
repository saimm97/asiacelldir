<?php

namespace Asiacell\Order\Plugin\Sales\Model;

class Order
{
    public function beforegetShippingDescription(\Magento\Sales\Model\Order $subject)
    {

        $inputString = $subject->getData('shipping_description');
        if (isset($inputString) && $inputString != null) {
            if (strpos($inputString, '-') !== false) {
                $parts = explode('-', $inputString);
                $subject->setData('shipping_description', (trim($parts[0])));
            }
        }
    }

}
