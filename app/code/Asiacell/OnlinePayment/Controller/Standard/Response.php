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
        try
        {
            $params = $this->getRequest()->getParams();
            $this->saveLog("Response Params: ".$params);
            $returnUrl = $this->_checkoutHelper->getUrl('checkout');
            if (isset($params['status']) && $params['status'] === 'SUCCESS') {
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

        /*try
        {
            $unseriallizedPostData = $this->getRequest()->getParams();
            if (!is_array($unseriallizedPostData)) {
                $this->saveLog(json_decode($unseriallizedPostData));
            }

            if (is_array($unseriallizedPostData)) {
                $unseriallizedPostData['payment_response_data']['resultcode'] = 0;
                $unseriallizedPostData['payment_response_data']['Id'] = "7601a55849b546458a63cbd8d37b63f2";
                $unseriallizedPostData['payment_response_data']['resultdesc'] = "successfully";
                $unseriallizedPostData['payment_response_data']['Result'] = '{"errorCode":0,"orderId":"5954ad63-ff27-40df-b5a2-21f3ba0dc3c8","formUrl":"https://ecommerce.aps.iq:4443/epg/merchants/ASIACELLCOMMUNICATIONS/payment_en.html?mdOrder=5954ad63-ff27-40df-b5a2-21f3ba0dc3c8"}';
                $this->saveLog($unseriallizedPostData);
            } else {
                $unseriallizedPostData = json_decode($unseriallizedPostData);
                $this->saveLog($unseriallizedPostData);
            }

            if (isset($unseriallizedPostData['payment_response_data']) && $this->getOrder()->getId() != '') {
                if ($unseriallizedPostData['payment_response_data']['resultcode'] === 0 && $unseriallizedPostData['payment_response_data']['resultdesc'] === 'successfully') {
                    try
                    {
                        // Save transaction Id in sales_order table
                        $id = $this->getOrder()->getId();
                        $_order = $this->_orderFactory->create();
                        $_order->load($id,'entity_id');
                        $this->saveLog("Unseriallized Post Data");
                        $this->saveLog($unseriallizedPostData);
                        $_order->setOnlinePaymentCcDcTxnId($unseriallizedPostData['payment_response_data']['Id']);
                        $_order->save();

                        // Save all response data in online payment cc dc table
                        $paymentData = $this->generateTransactionData($_order);
                        //$this->saveLog($unseriallizedPostData);
                        $onlinePaymentCcDc = $this->_onlinePaymentTxn;
                        $onlinePaymentCcDc->setdata($paymentData);
                        $onlinePaymentCcDc->save();

                        // Save a comment in Order for showing status and transaction ID.
                        $comment = 'Transaction Tracking Id: '.$paymentData['transaction_id'].' & Payment Status: '.$paymentData['order_status'];
                        $_data = array(
                            'parent_id' => $id,
                            'is_customer_notified' => 0,
                            'is_visible_on_front' => 0,
                            'comment' => $comment,
                            'status' => 'pending',
                            'entit@param  : array_name' => 'order'
                        );

                        $_comment = $this->comment;
                        $_comment->setData($_data);
                        $_comment->save();

                        if ($_order->getStatus()==="Aborted") {
                            $this->messageManager->addExceptionMessage($this->localizedException, __('Your transaction has been declined!'));    
                        }
                    } catch (\Magento\Framework\Exception\LocalizedException $e) {
                        $this->saveLog("Online Payment Exception");
                        $this->saveLog($e);
                        $this->messageManager->addExceptionMessage($e, 'Your order has been Placed, We will send you a confirmation mail when the order will be processed!');
                    }
                } else {                    
                    // Save transaction Id in sales_order table
                    $id = $this->getOrder()->getId();
                    $_order = $this->_orderFactory->create();
                    $_order->load($id,'entity_id');
                    $_order->setOnlinePaymentCcDcTxnId($unseriallizedPostData['payment_response_data']['Id']);
                    $_order->save();

                    // Save all response data in online payment cc dc table
                    $paymentData = $this->generateTransactionData($_order);
                    $onlinePaymentCcDc = $this->_onlinePaymentTxn;
                    $onlinePaymentCcDc->setdata($paymentData);
                    $onlinePaymentCcDc->save();
                    $this->messageManager->addExceptionMessage($this->localizedException, __('Thank you for shopping with us. However,the transaction has been declined.'));
                }
            } else {

                $this->messageManager->addExceptionMessage($this->localizedException, __('Requested page is invalid, Please Go to homepage or check your order history for the orders'));
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
        }

        $returnUrl = $this->_checkoutHelper->getUrl('checkout');
        try {
            $paymentMethod = $this->_paymentMethod;
            $params = $this->getRequest()->getParams(); 

            if ($unseriallizedPostData['payment_response_data']['resultdesc'] === "successfully") {
                $returnUrl = $this->_checkoutHelper->getUrl('checkout/onepage/success');
                $order = $this->getOrder();
                $payment = $order->getPayment();
                $paymentMethod->postProcessing($order, $payment, $params);
            } else {
                $this->getOrder()->cancel()->save();
                $this->messageManager->addErrorMessage(__('Payment failed. Please try again or choose a different payment method'));
                $returnUrl = $this->_checkoutHelper->getUrl('checkout/onepage/failure');
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('We can\'t place the order.'));
        }
        $this->getResponse()->setRedirect($returnUrl); */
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

    /**
     * Return the payment data
     * 
     * @return array
     */
    public function generateTransactionData($_order)
    {
        $paymentTableData = [];

        $unseriallizedPostData = $this->getRequest()->getParams();
        if (is_array($unseriallizedPostData)) {
            $unseriallizedPostData['payment_response_data']['resultcode'] = 0;
            $unseriallizedPostData['payment_response_data']['Id'] = "7601a55849b546458a63cbd8d37b63f2";
            $unseriallizedPostData['payment_response_data']['resultdesc'] = "successfully";
            $unseriallizedPostData['payment_response_data']['Result'] = '{"errorCode":0,"orderId":"5954ad63-ff27-40df-b5a2-21f3ba0dc3c8","formUrl":"https://ecommerce.aps.iq:4443/epg/merchants/ASIACELLCOMMUNICATIONS/payment_en.html?mdOrder=5954ad63-ff27-40df-b5a2-21f3ba0dc3c8"}';
            //$this->saveLog($unseriallizedPostData);
        } else {
            $unseriallizedPostData = json_decode($unseriallizedPostData);
            //$this->saveLog($unseriallizedPostData);
        }
        
        $paymentTableData['order_id'] = $_order->getIncrementId();
        $paymentTableData['order_reference_number'] = $unseriallizedPostData['payment_response_data']['Id'];
        $paymentTableData['transaction_id'] = $unseriallizedPostData['payment_response_data']['Id'];
        $paymentTableData['tracking_id'] = '';
        $paymentTableData['order_status'] = $unseriallizedPostData['payment_response_data']['resultdesc'];
        $paymentTableData['currency'] =  $_order->getOrderCurrencyCode();
        $paymentTableData['amount'] =  $_order->getBaseGrandTotal();
        $billing_address = $_order->getBillingAddress();
        $paymentTableData['billing_name'] = $billing_address->getFirstName()." ".$billing_address->getLastname();
        $paymentTableData['billing_address'] = implode('', $billing_address->getStreet());
        $paymentTableData['billing_city'] = $billing_address->getCity();
        $paymentTableData['billing_state'] = $billing_address->getRegion();
        $paymentTableData['billing_zip'] = $billing_address->getPostcode();
        $paymentTableData['billing_country'] = $this->_countryFactory->create()->loadByCode($billing_address->getCountryId())->getName();
        $paymentTableData['billing_tel'] = $billing_address->getTelephone();
        $paymentTableData['billing_email'] = $_order->getCustomerEmail();
        $paymentTableData['response_code'] = $unseriallizedPostData['payment_response_data']['resultcode'];
        $paymentTableData['billing_notes'] = $unseriallizedPostData['payment_response_data']['resultdesc'];
        $paymentTableData['payment_result'] = $unseriallizedPostData['payment_response_data']['Result'];
        return $paymentTableData;
    }
}
