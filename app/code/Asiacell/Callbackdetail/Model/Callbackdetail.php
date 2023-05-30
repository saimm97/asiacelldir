<?php
declare(strict_types=1);

namespace Asiacell\Callbackdetail\Model;

class Callbackdetail extends \Magento\Framework\Model\AbstractModel 
{
    /**
     * Initialize resource model.
     */
    public function _construct()
    {
        $this->_init(\Asiacell\Callbackdetail\Model\ResourceModel\Callbackdetail::class);
    }
   
}


