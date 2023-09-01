<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Controller\Standard;

use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;

/**
 * Cancel Payment
 */
class Cancel extends \Asiacell\OnlinePayment\Controller\OnlinePaymentCcDcAbstract implements CsrfAwareActionInterface
{
    /** 
     * @inheritDoc
     */
    public function createCsrfValidationException(
        RequestInterface $request 
    ): ?InvalidRequestException {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
    
    /**
     * standerd checkout cancel operation
     *
     * @return redirected URL
     */
    public function execute()
    {
        $redirectUrl = $this->_checkoutHelper->getUrl('checkout/onepage/failure');
        $params = $this->getRequest()->getParams();
        try {
            $orderData = $this->getOrder()->getData();
            $this->saveLog($orderData);
            if (isset($params['status']) && $params['status'] === 'DECLINED') {
                if(isset($orderData) && count($orderData)>0) {
                    $this->getOrder()->cancel()->save();
                    $this->_eventManager->dispatch('order_cancel_after', ['order' => $this->getOrder()]);
                    $this->messageManager->addErrorMessage(__('Your order has been can cancelled'));
                    $this->getResponse()->setRedirect($redirectUrl);
                }
            } else {
                if(isset($orderData) && count($orderData)>0) {
                    $this->getOrder()->cancel()->save();
                    $this->_eventManager->dispatch('order_cancel_after', ['order' => $this->getOrder()]);
                    $this->messageManager->addErrorMessage(__('Your order has been can cancelled'));
                    $this->getResponse()->setRedirect($redirectUrl);
                }
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
            $this->getResponse()->setRedirect($redirectUrl);
        }
    }

    /**
     * Print Log
     * 
     * @return void|null
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OnlinePaymentCancel.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Cancel data => ' . print_r($data, true));
    }
}
