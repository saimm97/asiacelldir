<?php

namespace Asiacell\Registration\Block;

use Magento\Framework\View\Element\Template;

class Index extends Template
{
    protected $customer;

    protected $objectManager;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
    ) {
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
