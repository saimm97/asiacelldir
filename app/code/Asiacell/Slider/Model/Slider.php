<?php
namespace Asiacell\Slider\Model;

class Slider extends \Magento\Framework\Model\AbstractModel
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('Asiacell\Slider\Model\ResourceModel\Slider');
    }
}
?>