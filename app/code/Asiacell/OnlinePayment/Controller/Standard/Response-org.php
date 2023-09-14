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

class Response extends \Asiacell\OnlinePayment\Controller\OnlinePaymentCcDcAbstract implements CsrfAwareActionInterface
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
     * standerd checkout response
     *
     * @return redirected URL
     * @return exception
     */
    public function execute()
    {
        $params = $this->getRequest()->getParams();
        $this->saveLog("Response Params:");
        $this->saveLog($params);
        $returnUrl = $this->_checkoutHelper->getUrl('checkout');
        try
        {
            if (isset($params['status']) && $params['status'] === 'DEPOSITED') {
                $orderId = $this->getOrder()->getId();
                $order = $this->_orderFactory->create();
                $order->load($orderId,'entity_id');
                if ($order->getOnlinePaymentCcDcOrderRefNum() === $params['orderId']) {
                    // Save a comment in Order for showing status and transaction ID.
                    $comment = 'Online Payment Order Reference Id: '.$params['orderId'].' & Payment Status: '.$params['status'];
                    $_data = array(
                        'parent_id' => $orderId,
                        'is_customer_notified' => 0,
                        'is_visible_on_front' => 0,
                        'comment' => $comment,
                        'status' => 'pending',
                        'entity_name' => 'order'
                    );

                    $_comment = $this->comment;
                    $_comment->setData($_data);
                    $_comment->save();
                    
                    $returnUrl = $this->_checkoutHelper->getUrl('checkout/onepage/success');
                    $order = $this->getOrder();
                    $payment = $order->getPayment();
                    $this->_paymentMethod->postProcessing($order, $payment, $params);

                    if ($order->canInvoice()) {
                        $invoice = $this->_invoiceService->prepareInvoice($order);
                        $invoice->register();
                        $invoice->save();
                        $transactionSave = $this->_transaction->addObject(
                            $invoice
                        )->addObject(
                            $invoice->getOrder()
                        );
                        $transactionSave->save();
                        $this->_invoiceSender->send($invoice);

                        //send notification code
                        $order->addCommentToStatusHistory(
                            __('Notified customer about invoice #%1.', $invoice->getId())
                        )
                        ->setIsCustomerNotified(true)
                        ->save();
                    }

                    $this->_checkoutHelper->callReservationAPI($order);
                    $this->messageManager->addSuccessMessage(__('Your order has been Placed, We will send you a confirmation mail when the order will be processed!'));
                } else {
                    $this->getOrder()->cancel()->save();
                    $this->messageManager->addErrorMessage(__('Thank you for shopping with us.However,the transaction has been declined. If your money has been deducted then it will be refunded soon. Your money is safe with us.'));
                    $returnUrl = $this->_checkoutHelper->getUrl('checkout/onepage/failure');
                }
            } else {
                $this->getOrder()->cancel()->save();
                $this->messageManager->addErrorMessage(__('Thank you for shopping with us.However,the transaction has been declined. If your money has been deducted then it will be refunded soon. Your money is safe with us.'));
                $returnUrl = $this->_checkoutHelper->getUrl('checkout/onepage/failure');
            }
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('We can\'t place the order.'));
            $this->saveLog($e);
        }
        $this->getResponse()->setRedirect($returnUrl);
    }

    /**
     * Print Log
     * 
     * @return void|null
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OnlinePaymentResponse.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Response data => ' . print_r($data, true));
    }
}
