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
 * Online Payment CC DC redirect
 */
class Redirect extends \Asiacell\OnlinePayment\Controller\OnlinePaymentCcDcAbstract implements CsrfAwareActionInterface
{
    /**
     * Category name
     */
    protected $categoryName;

    /**
     * Subcategory name
     */
    protected $subCategoryName;

    /**
     * Discount type
     */
    protected $discountType;

    /**
     * Coupon code
     */
    protected $couponcode;

    /**
     * Discount amount
     */
    protected $discountAmount;

    /**
     * Currency code
     */
    protected $currencyCode;

    /**
     * Customer Email
     */
    protected $customerEmail;

    /**
     * Order id
     */
    protected $order_id;

    /** 
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ? InvalidRequestException
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request) : ? bool
    {
        return true;
    }

    /**
     * standerd checkout reditect URL
     *
     * @return redirected URL
     * @return json data
     */
    public function execute()
    {
        $params = [];
        $params["fields"] = $this->_paymentMethod->buildCheckoutRequest();
        $this->saveLog($params);

        $this->order_id = $params["fields"]['order_id'];
        $order = $this->_orderRepository->create()->loadByIncrementId($this->order_id);
        $orderItems = $order->getAllVisibleItems();
        $this->saveLog("Order Items");
        $this->saveLog(count($orderItems));

        if (!$this->getRequest()->isAjax()) {
            $this->_cancelPayment();
            $this->_checkoutSession->restoreQuote();
            $this->getResponse()->setRedirect($this->_mainBalanceHelper->getUrl('checkout'));
        }

        $quote = $this->getQuote();
        $email = $this->getRequest()->getParam('email');
        $params["fields"]["email"] = $email;
        if ($this->_customerSession->isLoggedIn()) {
            $quote->updateCustomerData($this->getQuote()->getCustomer());
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_CUSTOMER);
        } else {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_GUEST);
        }
        $quote->setCustomerEmail($email);
        $quote->save();

        $isDomainAvailable = $this->_checkoutHelper->IsDomainAvailableForCallBackURL();
        if ($isDomainAvailable) {
            $urlSuccess = $this->_checkoutHelper->getUrl('online_payment_cc_db/standard/response/');
            $urlFail = $this->_checkoutHelper->getUrl('online_payment_cc_db/standard/cancel/');
        } else {
            $urlSuccess = 'https://www.asiacell.com/online_payment_cc_db/standard/response/';
            $urlFail = 'https://www.asiacell.com/online_payment_cc_db/standard/cancel/';
        }

        /*$productsDescription = '';
        if (count($orderItems) === 1) {
            foreach($orderItems as $item) {
                $productsDescription = $productsDescription."itemOrder:".$item->getName().",itemName:".$item->getSku().",deviceType:".$this->_paymentMethod->getDeviceName();
            }
        } else {
            $productsDescription = 'itemOrder:test product 2,itemName:80-Green,deviceType:LINUX';
        }*/

        $productsDescription = '';
        $itemOrder = 'itemOrder:';
        $itemName = 'itemName:';
        $totalItems = count($orderItems);
        $index = 0;
        if (count($orderItems) === 1) {
            foreach($orderItems as $item) {
                $index++;
                if ($index === $totalItems) {
                    $itemOrder = $itemOrder.$item->getName();
                    $itemName = $itemName.$item->getSku();
                } else {
                    $itemOrder = $itemOrder.$item->getName().",";
                    $itemName = $itemName.$item->getSku().",";
                }
            }
            $deviceType = "deviceType:".$this->_paymentMethod->getDeviceName();
            $productsDescription = $itemOrder.",".$itemName.",".$deviceType;
        } else {
            $productsDescription = 'itemOrder:test product 2,itemName:80-Green,deviceType:LINUX';
        }
        
        $requestData = '{
            "msisdn": "'.$params["fields"]['msisdn'].'",
            "ordernumber": "'.$this->order_id.'",
            "amount": '.round($params["fields"]['online_payment_amount']).',
            "currency": "'.$params["fields"]['currency_id'].'",
            "urlsuccess": "'.$urlSuccess.'",
            "urlfail": "'.$urlFail.'",
            "lang": "'.$params["fields"]['language'].'",
            "description": "'.$productsDescription.'",
            "channelid": "'.$this->_paymentMethod->getChannelId().'"
        }';

        $requestData = trim($requestData);
        $this->saveLog("Online Payment Request Data");
        $this->saveLog($requestData);
        $order->setPaymentRequestBody($requestData);
        $order->save();

        $hostURL = $this->_paymentMethod->getCgiUrl();
        $merchantApiKey = $this->_paymentMethod->getMerchantApiKey();
        $token = $this->_paymentMethod->getToken();
        $error = '';

        try {
            /** START CURL Execution for payment */
            if ($token) {
                $merchantUrl = $hostURL."/v1/apigee/payment/apsregister";
                $curl = curl_init();
                $authToken = "Bearer ".$token;
                curl_setopt_array($curl, array(
                    CURLOPT_URL => $merchantUrl,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $requestData,
                    CURLOPT_HTTPHEADER => array(
                        'Authorization: '.$authToken,
                        'x-apikey: '.$merchantApiKey,
                        'Content-Type: application/json; charset=utf-8'
                    )
                ));
                $response = curl_exec($curl);
                $error = curl_error($curl);
                curl_close($curl);
                $this->saveLog("Online Payment Response Data");
                $this->saveLog($response);
                $order->setPaymentResponseBody($response);
                $order->save();
            }
            /** CLOSE CURL Execution for payment */

            $paymentParams = [];
            
            if ($error) {
                $this->cancelOrderPayment($error);
            }
            if ($response) {
                $responseData = json_decode($response);
                $this->saveLog($responseData);
                $order->setOnlinePaymentCcDcTxnId($responseData->Id);
                $order->save();
                $params["fields"]["order_status"] = $order->getStatus();
                $this->saveOnlinePaymentData($responseData, $params["fields"]);
                if ($responseData->resultcode === 0 && $responseData->resultdesc === 'Success') {
                    if ($responseData->Result->errorCode === 0) {
                        $paymentParams['url'] = $responseData->Result->formUrl;
                        $order->setOnlinePaymentCcDcOrderRefNum($responseData->Result->orderId);
                        $order->save();
                        if (!$order->getCustomerIsGuest()) {
                            $orderCustomerId = $order->getCustomerId();
                            $customerNew = $this->_customerModel->load($orderCustomerId);
                            $customerDetails = $customerNew->getDataModel();
                            $customerNew->updateData($customerDetails);
                        }
                    }
                    return $this->resultJsonFactory->create()->setData($paymentParams);
                }
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
            $this->saveLog("Exception");
            $this->saveLog($e);
        }
    }

    /**
     * Save data to Online Payment Reference Table
     */
    public function saveOnlinePaymentData($responseData, $params) {
        $onlinePaymentCcDc = $this->_onlinePaymentTxn;
        $params["fields"]["resultcode_before_tr"] = $responseData->resultcode;
        $params["fields"]["resultdesc_before_tr"] = $responseData->resultdesc;
        $params["fields"]["transaction_id"] = $responseData->Id;
        if ($responseData->resultcode === 0 && $responseData->resultdesc === 'Success') {
            $params["fields"]["order_reference_number"] = $responseData->Result->orderId;
            $onlinePaymentCcDc->setdata($params["fields"]);
            $onlinePaymentCcDc->save();
        } else {
            $params["fields"]["errorcode_before_tr"] = $responseData->Result->errorCode;
            $params["fields"]["error_message_before_tr"] = $responseData->Result->errorMessage;
            $onlinePaymentCcDc->setdata($params["fields"]);
            $onlinePaymentCcDc->save();
            $this->cancelOrderPayment($responseData->Result->errorMessage);
        }
    }

    /**
     * Cancel the order payment
     */
    public function cancelOrderPayment($error) {
        $errorData = [];
        $this->_cancelPayment();
        $this->_checkoutSession->restoreQuote();
        $errorData['errormsg'] = __($error);
        return $this->resultJsonFactory->create()->setData($errorData);
    }

    /**
     * Print Log
     * 
     * @return void|null
     */
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OnlinePaymentRedirect.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Request data => ' . print_r($data, true));
    }
}
