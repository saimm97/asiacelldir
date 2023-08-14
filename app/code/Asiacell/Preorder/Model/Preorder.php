<?php

namespace Asiacell\Preorder\Model;

use Magento\Cron\Exception;
use Magento\Framework\Model\AbstractModel;

class Preorder extends AbstractModel
{
    /**
     * @var \Magento\Framework\Stdlib\DateTime
     */
    protected $_dateTime;

    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_init(\Asiacell\Preorder\Model\ResourceModel\Preorder::class);
    }
    
}