<?php
/**
 * Copyright ©  All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Mageplaza\SocialLogin\Block;
use Magento\Framework\View\Element\Template\Context;
use Magento\Customer\Model\Session as CustomerSession;

class Form extends \Magento\Framework\View\Element\Template
{
    /**
     * @var CustomerSession
     */
    protected $_customerSession;

    /**
     * Constructor
     *
     * @param Context $context
     * @param array $data
     * @param CustomerSession $customerSession
     */
    public function __construct(
        Context $context,
        CustomerSession $customerSession,
        array $data = []
    ) {
        $this->_customerSession = $customerSession;
        parent::__construct($context, $data);
    }

    /**
     * It will returen customer email
     * 
     * @return string
     */
    public function getCustomerEmail()
    {
        if ($this->_customerSession->isLoggedIn()) {
            return $this->_customerSession->getCustomer()->getEmail();
        } else {
            return '';
        }
    }
}
