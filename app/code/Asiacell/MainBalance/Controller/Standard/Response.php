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
 * Main Balance Response Controller Class
 */
class Response extends \Asiacell\MainBalance\Controller\MainBalanceAbstract implements CsrfAwareActionInterface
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
        $returnUrl = '';
        try
        {
            $requestData = $this->getRequest()->getParams();
            if (isset($requestData['result'])) {
                $postData = $this->_json->unserialize($requestData['result']);
                if (!empty($postData) && is_array($postData)) {
                    $this->saveLog("Post Data");
                    $this->saveLog($postData);
                    
                    // Save transaction id and balance response id in sales_order table
                    $id = $this->getOrder()->getId();
                    $_order = $this->_orderFactory->create();
                    $_order->load($id,'entity_id');
                    $_order->setMainBalanceTxnId($postData['transaction_id']);
                    $_order->setMainBalanceResponseId($postData['balance_response_id']);
                    $_order->save();
    
                    // Save all response data in main_balance table
                    $postData['available_balance_after_order'] = $postData['available_balance'] - $_order->getGrandTotal();
                    $postData['order_status'] = $_order->getStatus();
                    $mainBalancePayment = $this->_mainBalanceTxn;
                    $mainBalancePayment->setdata($postData);
                    $mainBalancePayment->save();
    
                    // Save a comment in Order for showing status and transaction ID.
                    $comment = 'Asiacell User Msisdn: '. $postData['msisdn'].' Available Balance Before Order Place: '.$postData['available_balance'];
                    $commentData = array(
                        'parent_id' => $id,
                        'is_customer_notified' => 0,
                        'is_visible_on_front' => 0,
                        'comment' => $comment,
                        'status' => 'pending',
                        'entity_name' => 'order'
                    );
    
                    $_comment = $this->_comment;
                    $_comment->setData($commentData);
                    $_comment->save();
                    
                    $returnUrl = $this->_mainBalanceHelper->getUrl('checkout/onepage/success');
    
                    $order = $this->getOrder();
                    $payment = $order->getPayment();
                    $this->saveLog("Order Payment Object");
                    $this->saveLog($payment->getData());
                    $this->_mainBalancePaymentMethod->postProcessing($order, $payment, $postData);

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
                    $this->messageManager->addSuccessMessage(__('Your order has been Placed, We will send you a confirmation mail when the order will be processed!'));
                } else {
                    $returnUrl = $this->_mainBalanceHelper->getUrl('main_balance/available/cancel');
                }
            } else {
                $returnUrl = $this->_mainBalanceHelper->getUrl('main_balance/available/cancel');
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
            $returnUrl = $this->_mainBalanceHelper->getUrl('main_balance/available/cancel');
            $this->saveLog("Localized Exception");
            $this->saveLog($e->getMessage());
            $this->saveLog($e);
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('We can\'t place the order.'));
            $returnUrl = $this->_mainBalanceHelper->getUrl('main_balance/available/cancel');
            $this->saveLog("Exception");
            $this->saveLog($e->getMessage());
            $this->saveLog($e);
        }
        $this->getResponse()->setRedirect($returnUrl);
    }

    /**
     * Print the log
     * 
     * @return void|null
     */
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/MainBalanceResponse.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Main Balance Response => ' . print_r($data, true));
    }
}
