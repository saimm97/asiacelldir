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
        $order = $this->getOrder();

		// Check order payment status
        try {
			$msisdn = $this->_generalConfigHelper->getCustomerNumber();
			if($msisdn == ''){   $msisdn = '9647702119995';}
            //$msisdn = '9647702119995';
            $remarks = "msisdn:".$msisdn."|eCommerce:website|product:vanitynumber";
            $requestData = '{
                "msisdn": "'.$msisdn.'",
                "orderid": "'.$order->getOnlinePaymentCcDcOrderRefNum().'",
                "remarks": "'.$remarks.'",
                "channelid": "'.$this->_generalConfigHelper->getChannelId().'"
            }';
            $requestDataJson = trim($requestData);
            $this->saveLog("Request Order Status Json");
            $this->saveLog($requestDataJson);

            $token = $this->_generalConfigHelper->getGeneratedToken();
            $authToken = "Bearer ".$token;
            $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
            $hostURL = $this->_generalConfigHelper->getHostURL();
            $orderPaymentStatusAPIURL = $hostURL."/v1/apigee/payment/apsorderstatus";

            $headers = [
                'Authorization: '.$authToken,
                'x-apikey: '.$merchantApiKey,
                'Content-Type: application/json; charset=utf-8',
                'Content-Length: '.strlen($requestDataJson)
            ];

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $orderPaymentStatusAPIURL,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $requestDataJson,
                CURLOPT_HTTPHEADER => $headers
            ));
            $response = curl_exec($curl);
            $this->saveLog('Response Order Status Data Json');
            $this->saveLog($response);
            $error = curl_error($curl);
            $this->saveLog('Response Order status Data Error');
            $this->saveLog($error);

            if ($error) {
                $this->saveLog($error);
            } else {
                if ($response) {
                    $responseDataDecoded = json_decode($response);
                    $this->saveLog($responseDataDecoded);
                    if ($responseDataDecoded->resultcode != '0') {
						$this->getOrder()->addCommentToStatusHistory(
							__('Notified customer about payment failed #%1.', $order->getId())
						)
						->setIsCustomerNotified(true)
						->save();
                        $this->getOrder()->cancel()->save();
						$this->messageManager->addErrorMessage(__('Thank you for shopping with us.However,the transaction has been declined. If your money has been deducted then it will be refunded soon. Your money is safe with us.'));
						$returnUrl = $this->_checkoutHelper->getUrl('checkout/onepage/failure');
                        $this->getResponse()->setRedirect($returnUrl);
                    }
                }
            }        
        } catch (\Exception $e) {
			$this->messageManager->addExceptionMessage($e, __('We can\'t place the order.'));
			$this->saveLog($e);
            $returnUrl = $this->_checkoutHelper->getUrl('checkout/onepage/failure');
            $this->getResponse()->setRedirect($returnUrl);
		}
		
        // If order payment success then proceed below
        try
        {
            if (isset($params['status']) && $params['status'] === 'DEPOSITED') {
                if ($order->getOnlinePaymentCcDcOrderRefNum() === $params['orderId']) {
                    // Save a comment in Order for showing status and transaction ID.
                    $comment = 'Online Payment Order Reference Id: '.$params['orderId'].' & Payment Status: '.$params['status'];
                    $_data = array(
                        'parent_id' => $order->getId(),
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