<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Controller\Standard;

use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;

/**
 * Main Balance Cancel Order Class
 */
class Cancel extends \Asiacell\MainBalance\Controller\MainBalanceAbstract implements CsrfAwareActionInterface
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
        $redirectUrl = $this->_mainBalanceHelper->getUrl('checkout/onepage/failure');
        try {
            $orderData = $this->getOrder()->getData();
            $this->saveLog($orderData);
            if(isset($orderData) && count($orderData)>0) {
                $orderId = $orderData['entity_id'];
                $order = $this->_orderFactory->create();
                $order->load($orderId,'entity_id');
                $order->setMainBalanceTxnId('Order cancelled by system');
                $order->setMainBalanceResponseId('Order cancelled by system');
                $order->save();
                $this->getOrder()->cancel()->save();
                $this->messageManager->addErrorMessage(__('Your order has been can cancelled'));
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
            $this->saveLog("Exception");
            $this->saveLog($e->getMessage());
            $this->saveLog($e);
        }
        $this->getResponse()->setRedirect($redirectUrl);
    }

    /**
     * Print the log
     * 
     * @return void|null
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/MainBalanceCancel.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Main Balance Cancel => ' . print_r($data, true));
    }
}
