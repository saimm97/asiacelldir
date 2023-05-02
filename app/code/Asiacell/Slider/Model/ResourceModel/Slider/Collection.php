<?php

namespace Asiacell\Slider\Model\ResourceModel\Slider;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{

    /**
     * Define resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('Asiacell\Slider\Model\Slider', 'Asiacell\Slider\Model\ResourceModel\Slider');
        $this->_map['fields']['id'] = 'main_table.id';
    }

}
?>