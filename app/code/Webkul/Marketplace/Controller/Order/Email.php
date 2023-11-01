<?php
/**
 * Webkul Software.
 *
 * @category  Webkul
 * @package   Webkul_Marketplace
 * @author    Webkul
 * @copyright Copyright (c) Webkul Software Private Limited (https://webkul.com)
 * @license   https://store.webkul.com/license.html
 */

namespace Webkul\Marketplace\Controller\Order;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\App\RequestInterface;

/**
 * Webkul Marketplace Order Email Controller.
 */
class Email extends \Webkul\Marketplace\Controller\Order
{
	protected $_formKeyValidator;
    /**
     * Marketplace send order email to buyer controller.
     *
     * @return \Magento\Framework\Controller\Result\RedirectFactory
     */
	 
	/*public function __construct(
        Context $context,
        FormKeyValidator $formKeyValidator
    ) {
        $this->_formKeyValidator = $formKeyValidator;
        parent::__construct($context);
    }*/
	
    public function execute()
    {
        $formKeyValidator = \Magento\Framework\App\ObjectManager::getInstance()->get('Magento\Framework\Data\Form\FormKey\Validator');
		$params = $this->getRequest()->getParams('form_key');
        $form_key = isset($params['form_key'])?$params['form_key']:"";
        $oid = isset($params['id'])?$params['id']:"";
        $form_key2 = isset($_GET['form_key'])?$_GET['form_key']:"";
        if (!$formKeyValidator->validate($this->getRequest())  || ($form_key2 != md5($form_key)) || $oid == "") {
			echo "Invalid request";
            exit;
        }
        $helper = $this->helper;
        $isPartner = $helper->isSeller();
        if ($isPartner == 1) {
            if ($order = $this->_initOrder()) {
                try {
                    $this->_orderManagement->notify($order->getEntityId());
                    $this->messageManager->addSuccess(
                        __('You sent the order email.')
                    );
                } catch (\Magento\Framework\Exception\LocalizedException $e) {
                    $this->messageManager->addError($e->getMessage());
                } catch (\Exception $e) {
                    $this->helper->logDataInLogger(
                        "Controller_Order_Email execute : ".$e->getMessage()
                    );
                    $this->messageManager->addError(
                        __('We can\'t send the email order right now.')
                    );
                }

                return $this->resultRedirectFactory->create()->setPath(
                    '*/*/view',
                    [
                        'id' => $order->getEntityId(),
                        '_secure' => $this->getRequest()->isSecure(),
                    ]
                );
            } else {
                return $this->resultRedirectFactory->create()->setPath(
                    '*/*/history',
                    ['_secure' => $this->getRequest()->isSecure()]
                );
            }
        } else {
            return $this->resultRedirectFactory->create()->setPath(
                'marketplace/account/becomeseller',
                ['_secure' => $this->getRequest()->isSecure()]
            );
        }
    }
}
