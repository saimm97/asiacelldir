<?php

namespace Asiacell\Callbackdetail\Model\ResourceModel;

class Callbackdetail extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    public function _construct()
    {
        $this->_init('asiacell_checkoutcallbackdetail', 'checkoutcallback_id');
    }
   
}
