<?php

namespace Asiacell\User\Block;

class Poupup extends \Magento\Framework\View\Element\Template
{

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context
    ) {     
        parent::__construct($context);
    }
    public function getPosition(){
        return 0;
    }
    public function getPopuptype(){
        return 0;
    }
}