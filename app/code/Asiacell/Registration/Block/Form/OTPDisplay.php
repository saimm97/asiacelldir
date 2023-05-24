<?php

namespace Asiacell\Registration\Block\Form;

use Magento\Framework\View\Element\Template;

class OTPDisplay extends Template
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
