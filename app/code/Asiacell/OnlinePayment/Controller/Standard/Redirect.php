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
        $customerData = $this->_customerSession->getCustomer()->getData();
        $params = [];
        $params["fields"] = $this->_paymentMethod->buildCheckoutRequest();
        //$this->saveLog($params);

        $this->order_id = $params["fields"]['ordernumber'];
        $order = $this->_orderRepository->create()->loadByIncrementId($this->order_id);
        $orderData = $order->getData();
        $orderList = $order->getItems();

        if (!$this->getRequest()->isAjax()) {
            $this->_cancelPayment();
            $this->_checkoutSession->restoreQuote();
            $this->getResponse()->setRedirect($this->_checkoutHelper->getUrl('checkout'));
        }

        $quote = $this->getQuote();
        if ($this->_customerSession->isLoggedIn()) {
            $this->customerEmail = $customerData['email'];
            $quote->updateCustomerData($this->getQuote()->getCustomer());
        } else {
            $this->customerEmail = $order->getCustomerEmail();
        }
        $quote->setCustomerEmail($this->customerEmail);

        if ($this->_customerSession->isLoggedIn()) {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_CUSTOMER);
        } else {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_GUEST);
        }
        $quote->save();

        $msisdn = $order->getBillingAddress()->getTelephone();
        $this->currencyCode = $orderData['order_currency_code'];
        $this->couponcode = $orderData['coupon_code'];
        $this->discountType = '';
        $this->discountAmount = "";

        if ($orderData['coupon_code'] != "") {
            $ruleId = $orderData['applied_rule_ids'];
            $rule = $this->_ruleFactory->getById($ruleId);
            $this->discountType = $rule->getSimpleAction();
            if ($orderData['discount_amount'] < 0) {
                $this->discountAmount = $orderData['discount_amount'] * (-1);
            } else {
                $this->discountAmount = 0;
            }
        }

        if ($this->discountAmount > 0) {
            $discount = $this->discountAmount;
        } else {
            $discount = 0;
        }

        $this->categoryName = '';
        $this->subCategoryName = '';
        $totalPrice = $orderData['grand_total'];

        $customerCountryCode = "";
        if (isset($customerData['country_code'])) {
            $customerCountryCode = $customerData['country_code'];
        } else {
            $customerCountryCode = '964';
        }

        if (strlen($msisdn) < 11) {
            $msisdn = $customerCountryCode . $msisdn;
        }

        $order_entity_id = $orderData['entity_id'];

        $requestData = [];
        $requestData['msisdn'] = $msisdn;
        $requestData['ordernumber'] = $this->order_id;
        $requestData['amount'] = $params["fields"]['amount'];
        $requestData['currency'] = $this->currencyCode;
        $requestData['urlsuccess'] = $this->_checkoutHelper->getUrl('online_payment_cc_db/standard/response');
        $requestData['urlfail'] = $this->_checkoutHelper->getUrl('online_payment_cc_db/standard/cancel');
        $requestData['lang'] = $params["fields"]['language'];

        $description = [];
        foreach($orderList as $item) {
            $description['itemOrder']['itemName'] = $item->getName();
            $description['itemOrder']['itemSku'] = $item->getSku();
            $description['deviceType'] = $this->_paymentMethod->getDeviceName();
        }
        //$this->saveLog($description);
        $requestData['description'] = $this->_json->serialize($description);
        $requestData['channelid'] = $this->_paymentMethod->getChannelId();
        $requestData = $this->_json->serialize($requestData);
        $this->saveLog("Online Payment Request Data");
        $this->saveLog($requestData);

        $order->setPaymentRequestBody($requestData);

        $hostURL = $this->_paymentMethod->getCgiUrl();
        $merchantApiKey = $this->_paymentMethod->getMerchantApiKey();
        $token = $this->_paymentMethod->getToken();

        $error = '';
        /** START CURL Execution for payment */
        if ($token) {
            $merchantUrl = $hostURL."/v1/apigee/payment/apsregister";
            $curl = curl_init();
            $authToken = "Bearer ".$token;
            curl_setopt_array($curl, array(
                CURLOPT_URL => $merchantUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $requestData,
                CURLOPT_HTTPHEADER => array(
                    'Authorization: '.$authToken,
                    'x-apikey: '.$merchantApiKey,
                    'Content-Type: application/json; charset=utf-8',
                    'Content-Length: '.strlen($requestData)
                )
            ));
            $response = curl_exec($curl);
            $error = curl_error($curl);
            $this->saveLog("Online Payment Response Data");
            $this->saveLog($response);

            if (!$response) {
                $staticResponse['resultcode'] = 0;
                $staticResponse['resultdesc'] = "successfully";
                $staticResponse['Id'] = "7601a55849b546458a63cbd8d37b63f2";
                $staticResponse['Result']['errorCode'] = 0;
                $staticResponse['Result']['orderId'] = time()."5954ad63-ff27-40df-b5a2-21f3ba0dc3c8";
                $staticResponse['Result']['formUrl'] = "https://ecommerce.aps.iq:4443/epg/merchants/ASIACELLCOMMUNICATIONS/payment_en.html?mdOrder=5954ad63-ff27-40df-b5a2-21f3ba0dc3c8";
                $staticResponse = $this->_json->serialize($staticResponse);
                $order->setPaymentResponseBody($staticResponse);
            } else {
                $order->setPaymentResponseBody($response);
            }
            $order->save();
            curl_close($curl);
        }
        /** CLOSE CURL Execution for payment */

        $paymentParams = [];
        $errorData = [];
        if ($response) {
            if ($error) {
                $this->_cancelPayment();
                $this->_checkoutSession->restoreQuote();
                $errorData['errormsg'] = __($error);
                return $this->resultJsonFactory->create()->setData($errorData);
            } else {
                if (!$response) {
                    $this->_cancelPayment();
                    $this->_checkoutSession->restoreQuote();
                    $errorData['errormsg'] = __($error);
                    return $this->resultJsonFactory->create()->setData($errorData);
                } else {
                    $responseData = $this->_json->unserialize($response);
                    if (isset($responseData) && $responseData['resultdesc'] === 'successfully') {
                        $paymentParams['url'] = $responseData['Result']['formUrl'];
                        $order->setOnlinePaymentCcDcOrderRefNum($responseData['Result']['Id']);
                        $order->save();
                        if (!$order->getCustomerIsGuest()) {
                            $orderCustomerId = $order->getCustomerId();
                            $customerNew = $this->_customerModel->load($orderCustomerId);
                            $customerDetails = $customerNew->getDataModel();
                            $customerNew->updateData($customerDetails);
                        }
                        return $this->resultJsonFactory->create()->setData($paymentParams);
                    } else {
                        $this->_cancelPayment();
                        $this->_checkoutSession->restoreQuote();
                        $errorData['errormsg'] = __($error);
                        return $this->resultJsonFactory->create()->setData($errorData);
                    }
                }
            }
        } else {
            $paymentParams['url'] = "https://ecommerce.aps.iq:4443/epg/merchants/ASIACELLCOMMUNICATIONS/payment_en.html?mdOrder=5954ad63-ff27-40df-b5a2-21f3ba0dc3c8";
            $paymentParams['fields'] = $requestData;
            if (!$order->getCustomerIsGuest()) {
                $orderCustomerId = $order->getCustomerId();
                $customerNew = $this->_customerModel->load($orderCustomerId);
                $customerDetails = $customerNew->getDataModel();
                $customerNew->updateData($customerDetails);
            }
            $this->saveLog($paymentParams);
            return $this->resultJsonFactory->create()->setData($paymentParams);
        }
    }

    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OnlinePaymentRedirect.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Request data => ' . print_r($data, true));
    }
}
