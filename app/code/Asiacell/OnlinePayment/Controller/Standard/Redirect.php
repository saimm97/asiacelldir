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
    protected $objectManager;
    protected $itemType;
    protected $transactionType;
    protected $deviceId;
    protected $deviceArray;
    protected $categoryName;
    protected $subCategoryName;
    protected $itemName;
    protected $price;
    protected $discountType;
    protected $couponcode;
    protected $discountAmount;
    protected $currencyCode;
    protected $order_id;
    protected $OrderDetails;
    protected $simonboarding;
    protected $customerType;
    protected $lineType;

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
        $this->objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $orderRepository = $this->objectManager->get('\Magento\Sales\Api\Data\OrderInterfaceFactory');
        $ruleFactory = $this->objectManager->create('\Magento\SalesRule\Api\RuleRepositoryInterface');
        $customerRepositoryInterface = $this->objectManager->create('\Magento\Customer\Api\CustomerRepositoryInterface');
        $customerModel = $this->objectManager->create('\Magento\Customer\Model\Customer');
        $customerSession = $this->objectManager->get('Magento\Customer\Model\Session');
        $customerData = $customerSession->getCustomer()->getData();
        $encodeInterface = $this->objectManager->get('Magento\Framework\Url\EncoderInterface');
        $decodeInterface = $this->objectManager->get('Magento\Framework\Url\DecoderInterface');

        $params = [];
        $params["fields"] = $this->getPaymentMethod()->buildCheckoutRequest();
        //$this->saveLog($params);

        $date = date("Ymd");
        $this->order_id = $params["fields"]['ordernumber'];
        $order = $orderRepository->create()->loadByIncrementId($this->order_id);
        $orderData = $order->getData();
        $orderList = $order->getItems();

        if (!$this->getRequest()->isAjax()) {
            $this->_cancelPayment();
            $this->_checkoutSession->restoreQuote();
            $this->getResponse()->setRedirect($this->getCheckoutHelper()->getUrl('checkout'));
        }

        $quote = $this->getQuote();
        $email = $this->getRequest()->getParam('email');
        $tapCustomerId = '';

        if ($this->getCustomerSession()->isLoggedIn()) {
            $customerId = $customerData['entity_id'];
            $customerFirstName = $customerData['firstname'];
            $customerLastName = $customerData['lastname'];
            $customerEmail = $customerData['email'];
            if (isset($customerData['mobile_number']) && trim($customerData['mobile_number']) != "") {
                $customerMobile = $customerData['mobile_number'];
            } else {
                $customerMobile = "";
            }
            $this->getCheckoutSession()->loadCustomerQuote();
            $quote->updateCustomerData($this->getQuote()->getCustomer());
            $orderCustomerId = $order->getCustomerId();
            $existingcustomer = $customerRepositoryInterface->getById($orderCustomerId);
            if ($existingcustomer && $existingcustomer->getId() && $existingcustomer->getCustomAttribute('tap_customer_id')) {
                $tapCustomerId = $existingcustomer->getCustomAttribute('tap_customer_id')->getValue();
            }
        } else {
            $customerId = $order->getEntityId();
            $customerFirstName = $order->getCustomerFirstname();
            $customerLastName = $order->getCustomerLastname();
            $customerEmail = $order->getCustomerEmail();
            $customerMobile = $order->getBillingAddress()->getTelephone();
            $quote->setCustomerEmail($email);
        }

        if ($this->getCustomerSession()->isLoggedIn()) {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_CUSTOMER);
        } else {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_GUEST);
        }

        $quote->setCustomerEmail($email);
        $quote->save();

        $msisdn = $order->getBillingAddress()->getTelephone();

        $dateorderid = $date . '-' . $this->order_id;
        $this->currencyCode = $orderData['order_currency_code'];
        $this->couponcode = $orderData['coupon_code'];
        $this->discountType = '';
        $this->discountAmount = "";
        if ($orderData['coupon_code'] != "") {
            $ruleId = $orderData['applied_rule_ids'];
            $rule = $ruleFactory->getById($ruleId);
            $this->discountType = $rule->getSimpleAction();
            if ($orderData['discount_amount'] < 0) $this->discountAmount = $orderData['discount_amount'] * (-1);
            else $this->discountAmount = 0;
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

        if ($this->discountAmount > 0) {
            $discount = $this->discountAmount;
        } else {
            $discount = 0;
        }

        $requestData = [];
        $requestData['msisdn'] = $msisdn;
        $requestData['ordernumber'] = $this->order_id;
        $requestData['amount'] = $params["fields"]['amount'];
        $requestData['currency'] = $this->currencyCode;
        $requestData['urlsuccess'] = $this->getCheckoutHelper()->getUrl('online_payment_cc_db/standard/response');
        $requestData['urlfail'] = $this->getCheckoutHelper()->getUrl('online_payment_cc_db/standard/cancel');
        $requestData['lang'] = $params["fields"]['language'];

        $description = [];
        foreach($orderList as $item) {
            $description['itemOrder']['itemName'] = $item->getName();
            $description['itemOrder']['itemSku'] = $item->getSku();
            $description['deviceType'] = $this->getPaymentMethod()->getDeviceName();
        }
        //$this->saveLog($description);
        $requestData['description'] = $this->_json->serialize($description);
        $requestData['channelid'] = $this->getPaymentMethod()->getChannelId();
        $requestData = $this->_json->serialize($requestData);
        $this->saveLog($requestData);

        $order->setPaymentRequestBody($requestData);

        $hostURL = $this->getPaymentMethod()->getCgiUrl();
        $merchantApiKey = $this->getPaymentMethod()->getMerchantApiKey();
        $token = $this->getPaymentMethod()->getToken();

        $error = '';
        /** START CURL Execution for payment */
        if ($token) {
            $merchantUrl = "https://".$hostURL."/v1/apigee/payment/apsregister";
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
            $this->saveLog($response);

            if (!$response) {
                $staticResponse['resultcode'] = 0;
                $staticResponse['resultdesc'] = "successfully";
                $staticResponse['Id'] = "7601a55849b546458a63cbd8d37b63f2";
                $staticResponse['Result']['errorCode'] = 0;
                $staticResponse['Result']['orderId'] = "5954ad63-ff27-40df-b5a2-21f3ba0dc3c8";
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

        /* if ($error) {
            $this->_cancelPayment();
            $this->_checkoutSession->restoreQuote();
            $data = array('errormsg' => __($error));
            return $this->resultJsonFactory->create()->setData($data);
        } else {
            $params['url'] = $this->getPaymentMethod()->getReturnUrl();
            if (!$order->getCustomerIsGuest()) {
                $orderCustomerId = $order->getCustomerId();
                $customerNew = $customerModel->load($orderCustomerId);
                $customerDetails = $customerNew->getDataModel();
                $customerNew->updateData($customerDetails);
            }
            return $this->resultJsonFactory->create()->setData($params);
        }
        return $this->resultJsonFactory->create()->setData($params); */

        $paymentParams = [];
        if (!$response) {
            $paymentParams['url'] = $this->getCheckoutHelper()->getUrl('online_payment_cc_db/standard/response');
        } else {
            $paymentParams['url'] = $merchantUrl;
        }

        $paymentParams['fields'] = $requestData;
        if (!$order->getCustomerIsGuest()) {
            $orderCustomerId = $order->getCustomerId();
            $customerNew = $customerModel->load($orderCustomerId);
            $customerDetails = $customerNew->getDataModel();
            $customerNew->updateData($customerDetails);
        }
        $this->saveLog($paymentParams);
        return $this->resultJsonFactory->create()->setData($paymentParams);
    }

    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/onlinePayment.log');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Request data => ' . print_r($data, true));
    }
}
