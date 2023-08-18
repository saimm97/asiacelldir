<?php

namespace Asiacell\User\Controller\Rewrite\Cart;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;

class UpdatePost extends \Magento\Checkout\Controller\Cart\UpdatePost implements CsrfAwareActionInterface
{   
	/**
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException 
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

	public function execute()
	{
        if ($this->getRequest()) { 
            $updateAction = (string)$this->getRequest()->getParam('update_cart_action');

            switch ($updateAction) {
                case 'empty_cart':
                    $this->_emptyShoppingCart();
                    break;
                case 'update_qty':
                    $this->_updateShoppingCart();
                    break;
                default:
                    $this->_updateShoppingCart();
            }
        }
        return $this->_goBack("/checkout/cart");
	}
}