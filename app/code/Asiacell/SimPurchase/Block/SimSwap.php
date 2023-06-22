<?php

namespace Asiacell\SimPurchase\Block;

use Magento\Framework\View\Element\Template;

class SimSwap extends Template
{
    private $customerSession;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Customer\Model\Session $customerSession
    ){
        $this->customerSession = $customerSession;
        parent::__construct($context);
    }

    protected function _prepareLayout()
    {
        parent::_prepareLayout();
    }

    public function isCustomerLoggedIn()
    {
        if($this->customerSession->isLoggedIn()) {
            return true;
        } else {
            return false;
        }
    }

    public function getCustomerId(){
        if($this->isCustomerLoggedIn()) {
            return $this->customerSession->getCustomer()->getId();
        } else{
            return null;
        }
    }

    public function getCustomerData(){
        if($this->isCustomerLoggedIn()) {
            return $this->customerSession->getCustomer()->getData();
        } else{
            return null;
        }
    }
}
