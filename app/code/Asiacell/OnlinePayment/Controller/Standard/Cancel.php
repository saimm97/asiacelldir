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
        $redirectUrl = $this->getCheckoutHelper()->getUrl('checkout/onepage/failure');
        try {
            $orderData = $this->getOrder()->getData();
            $this->saveLog($orderData);
            if(isset($orderData) && count($orderData)>0) {
                $orderId = $orderData['entity_id'];
                $order = $this->_orderFactory->create();
                $order->load($orderId,'entity_id');
                $order->setOnlinePaymentCcDcTxnId('Order cancelled by user');
                $order->save();
                $this->getOrder()->cancel()->save();
                $this->messageManager->addErrorMessage(__('Your order has been can cancelled'));
                $this->getResponse()->setRedirect($redirectUrl);
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
            $this->getResponse()->setRedirect($redirectUrl);
        }
    }

    /*
     * @param array
     * 
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/onlinePaymentCancel.log');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Cancel data => ' . print_r($data, true));
    }
}
