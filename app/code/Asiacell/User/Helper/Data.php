<?php
/**
 * Copyright ©  All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Asiacell\User\Helper;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Http\Context as AuthContext;

class Data extends AbstractHelper
{   
    protected $authContext;
    protected $_customerSession;
    const XML_CONFIG_PATH = 'details/google/api'; 
    const CART_ITEMS = 'details/cart/items'; 
    /**
     * @param \Magento\Framework\App\Helper\Context $context
     */
    public function __construct(
        \Magento\Framework\App\Helper\Context $context,
         Session $customerSession,
        AuthContext $authContext
    ) {
        parent::__construct($context);
        $this->authContext = $authContext;
        $this->_customerSession = $customerSession;
    }

    /**
     * @return bool
     */
    public function isEnabled()
    {
        return true;
    }
    public function getConfigValue()
    {
        $configValue = $this->scopeConfig->getValue(self::XML_CONFIG_PATH,ScopeInterface::SCOPE_STORE);
        return $configValue;
    }
    public function getMaxCartItems()
    {
        $maxCartItems = $this->scopeConfig->getValue(self::CART_ITEMS,ScopeInterface::SCOPE_STORE);
        if ($maxCartItems) {
           return $maxCartItems;
        } else {
           return 10;
        }
    }
    public function getCurrentCustomer()
    {
        $isLoggedIn = $this->authContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
        if ($isLoggedIn) {
            return $this->_customerSession;
        } else {
            return false;
        }
    }
        /**
     * Retrieve the enable
     *
     * @return boolean
     */
    public function isEnable()
    {
        return true;
    }
    /**
     * Retrieve the show decimal
     *
     * @return boolean
     */
    public function showDecimal()
    {
        return true;
    }
       /**
     * Retrieve the decimal length
     *
     * @return int
     */
    public function getDecimalLength()
    {
        return 2;
    }
}
