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
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Asiacell\OnlinePayment\Helper\OnlinePaymentCcDc;
use Magento\Customer\Model\CustomerFactory;

class Response extends \Asiacell\OnlinePayment\Controller\OnlinePaymentCcDcAbstract implements CsrfAwareActionInterface
{
	protected $_generalConfigHelper;
	
	protected $_checkoutHelper;
	
	public function __construct(
        GeneralConfig $generalConfigHelper,
        OnlinePaymentCcDc $checkoutHelper,
		CustomerFactory $customerFactory
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_checkoutHelper = $checkoutHelper;
		$this->_customerFactory = $customerFactory;
    }
	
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
		
		// Check order payment status
			     try {
							$orderId = $this->getOrder()->getId();
							$order = $this->_orderFactory->create();
							$order->load($orderId,'entity_id');
							$msisdn = '9647702119995';
							
							if ($order->getCustomerId()) {
								$customerData = $this->_customerFactory->create()->getCollection()
									->addAttributeToSelect('mobile_number')
									->addAttributeToSelect('country_code')
									->addFieldToFilter("entity_id", ['in' => $order->getCustomerId()])
									->load();
									foreach($customerData as $customer) {
										if (isset($customer['country_code'])) {
											$customerCountryCode = $customer['country_code'];
										} else {
											$customerCountryCode = '964';
										}
										$msisdn = $customer['mobile_number'];
										if (strlen($msisdn) <= 10) {
											$msisdn = $customerCountryCode.$msisdn;
										}
									}
							}	
								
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
                                        // Redirect to error
                                    }
                                }
                            }        
                      }catch (\Exception $e) {
						$this->messageManager->addExceptionMessage($e, __('We can\'t place the order.'));
						$this->saveLog($e);
					}        
		
		// 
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
