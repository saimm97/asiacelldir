<?php

namespace AsiaCell\Registration\Block;

use Magento\Framework\View\Element\Template;

class Display extends Template
{
    public function __construct(\Magento\Framework\View\Element\Template\Context $context)
    {
        parent::__construct($context);
    }

    public function _sayHello()
    {
        return __('Hello World');
    }

    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        // Additional block preparation code here
    }
}
