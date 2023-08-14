<?php

namespace Asiacell\Preorder\Model\ResourceModel\Preorder;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * Initialize resource collection
     *
     * @return void
     */
    public function _construct()
    {
        $this->_init('Asiacell\Preorder\Model\Preorder', 'Asiacell\Preorder\Model\ResourceModel\Preorder');
    }
}