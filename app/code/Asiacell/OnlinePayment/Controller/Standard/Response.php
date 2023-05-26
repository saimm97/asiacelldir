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

class Response extends \Asiacell\OnlinePayment\Controller\OnlinePaymentCcDcAbstract implements CsrfAwareActionInterface {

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
    public function execute() {
        try
        {
            if (isset($_POST["encResp"]) && $this->getOrder()->getId() != '') {
                $encResponse   = $_POST["encResp"];
                //$workingKey = $this->scopeConfigInterface->getValue('payment/ccavenue/working_key', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
                $workingKey = '1234567890';
                if (isset($workingKey) && $workingKey != "") {
                    $workingKey = $this->encryptorInterface->decrypt($workingKey);
                    $rcvdString    = $this->decrypt($encResponse,$workingKey);
                    $order_status  = "";
                    $decryptValues = explode('&', $rcvdString);
                    $dataSize      =sizeof($decryptValues);
                    
                    for ($i = 0; $i < $dataSize; $i++) {
                        $information = explode('=',$decryptValues[$i]);
                        if($i==3)   $order_status=$information[1];
                    }

                    if ($order_status==="Success" || $order_status==="Aborted") {
                        $data = array();
                        for($i = 0; $i < $dataSize; $i++) 
                        {
                            $information=explode('=',$decryptValues[$i]);
                            $data[$information[0]] = $information[1];
                        }
                        $this->saveLog($data);
                        try{
                            // Save transaction Id in sales_order table
                            $id = $this->getOrder()->getId();
                            $_order = $this->_orderFactory->create();
                            $_order->load($id,'entity_id');
                            $_order->setOnlinePaymentCcDcTxnId($data['tracking_id']);
                            $_order->save();

                            // Save all response data in online payment cc dc table
                            $onlinePaymentCcDc = $this->_onlinePaymentTxn;
                            $onlinePaymentCcDc->setdata($data);
                            $onlinePaymentCcDc->save();

                            // Save a comment in Order for showing status and transaction ID.
                            $comment = 'tracking Id: '.$data['tracking_id'].' & Payment Status: '.$data['order_status'];
                            $_data = array(
                                'parent_id' => $id,
                                'is_customer_notified' => 0,
                                'is_visible_on_front' => 0,
                                'comment' => $comment,
                                'status' => 'pending',
                                'entity_name' => 'order'
                            );

                            $_comment = $this->comment;
                            $_comment->setData($_data);
                            $_comment->save();

                            if($order_status==="Aborted") {
                                $this->messageManager->addExceptionMessage($this->localizedException, __('Your transaction has been declined!'));    
                            }
                        } catch (\Magento\Framework\Exception\LocalizedException $e) {
                            $this->messageManager->addExceptionMessage($e, 'Your order has been Placed, We will send you a confirmation mail when the order will be processed!');
                        }
                    } else if($order_status==="Failure") {
                        $data = array();
                        for ($i = 0; $i < $dataSize; $i++) {
                            $information=explode('=',$decryptValues[$i]);
                            $data[$information[0]] = $information[1];
                        }
                        $this->saveLog($data);
                        
                        // Save transaction Id in sales_order table
                        $id = $this->getOrder()->getId();
                        $_order = $this->_orderFactory->create();
                        $_order->load($id,'entity_id');
                        $_order->setOnlinePaymentCcDcTxnId($data['tracking_id']);
                        $_order->save();

                        // Save all response data in online payment cc dc table
                        $onlinePaymentCcDc = $this->_onlinePaymentTxn;
                        $onlinePaymentCcDc->setdata($data);
                        $onlinePaymentCcDc->save();
                        $this->messageManager->addExceptionMessage($this->localizedException, __('Thank you for shopping with us. However,the transaction has been declined.'));
                    } else {
                        $this->messageManager->addExceptionMessage($this->localizedException, __('Thank you for shopping with us. However,the transaction has been declined.'));
                    }
                } else {
                    $this->messageManager->addExceptionMessage($this->localizedException, __('Error in fetching security keys, Please contact system administrator!'));
                }
            } else {
                $this->messageManager->addExceptionMessage($this->localizedException, __('Requested page is invalid, Please Go to homepage or check your order history for the orders'));
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
        }

        $returnUrl = $this->getCheckoutHelper()->getUrl('checkout');

        try {
            $paymentMethod = $this->getPaymentMethod();
            $params = $this->getRequest()->getParams();

            if ($paymentMethod->validateResponse($params) && $order_status==="Success") {
                $returnUrl = $this->getCheckoutHelper()->getUrl('checkout/onepage/success');
                $order = $this->getOrder();
                $payment = $order->getPayment();
                $paymentMethod->postProcessing($order, $payment, $params);
            } else {
                $this->getOrder()->cancel()->save();
                $this->messageManager->addErrorMessage(__('Payment failed. Please try again or choose a different payment method'));
                $returnUrl = $this->getCheckoutHelper()->getUrl('checkout/onepage/failure');
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addExceptionMessage($e, $e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('We can\'t place the order.'));
        }
        $this->getResponse()->setRedirect($returnUrl);
    }


    /*
    * @param  : array
    * 
    */
    public function saveLog($data)
    {
        /*$writer = new \Zend\Log\Writer\Stream(BP . '/var/log/ccavenue.log');
        $logger = new \Zend\Log\Logger();
        $logger->addWriter($writer);
        $logger->info("Response data => ".json_encode($data));*/
    }


    /*
    * @param1 : Encrypted String
    * @param2 : Working key provided by CCAvenue
    * @return : Plain String
    */
    public function decrypt($encryptedText,$key)
    {
        $key = $this->hextobin(md5($key));
        $initVector = pack("C*", 0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0x09, 0x0a, 0x0b, 0x0c, 0x0d, 0x0e, 0x0f);
        $encryptedText = $this->hextobin($encryptedText);
        $decryptedText = openssl_decrypt($encryptedText, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $initVector);
        return $decryptedText;
    }

    /**
     * Hexadecimal to Binary function for php 4.0 version
     * 
     * @param $hexString
     * @return string
     */
    private function hextobin($hexString){ 
        $length = strlen($hexString); 
        $binString="";   
        $count=0; 
        while($count<$length) 
        {       
            $subString =substr($hexString,$count,2);           
             $packedString = pack("H*",$subString); 
            if ($count==0)
            {
                $binString=$packedString;
            }else 
            {
                $binString.=$packedString;
            } 

        $count+=2; 
        } 
        return $binString; 
    } 
}
