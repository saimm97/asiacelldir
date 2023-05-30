<?php

namespace Asiacell\Callbackdetail\Model\ResourceModel\Callbackdetail;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * Define resource model
     *
     * @return void
     */
    public function _construct()
    {
        $this->_init(
            \Asiacell\Callbackdetail\Model\Callbackdetail::class,
            \Asiacell\Callbackdetail\Model\ResourceModel\Callbackdetail::class
        );
        $this->_map['fields']['asiacell_checkoutcallbackdetail'] = 'main_table.asiacell_checkoutcallbackdetail';
    }
}
