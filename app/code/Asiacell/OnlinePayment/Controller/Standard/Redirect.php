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
        //mb_detect_encoding($suspiciousString, 'UTF-8', true);
        $this->objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $categoryResourceFactory = $this->objectManager->get('\Magento\Catalog\Model\ResourceModel\Category');
        $orderRepository = $this->objectManager->get('\Magento\Sales\Api\Data\OrderInterfaceFactory');
        $OrderRepositoryInterface = $this->objectManager->get('\Magento\Sales\Api\OrderRepositoryInterface');
        $searchCriteriaBuilder = $this->objectManager->get('\Magento\Framework\Api\SearchCriteriaBuilder');
        $ruleFactory = $this->objectManager->create('\Magento\SalesRule\Api\RuleRepositoryInterface');
        $customerRepositoryInterface = $this->objectManager->create('\Magento\Customer\Api\CustomerRepositoryInterface');
        $customerModel = $this->objectManager->create('\Magento\Customer\Model\Customer');
        $customerResourceFactory = $this->objectManager->create('\Magento\Customer\Model\ResourceModel\CustomerFactory');
        $merchantUrl = $this->objectManager->get('Magento\Framework\App\Config\ScopeConfigInterface')->getValue('payment/online_payment_cc_dc/merchant_url', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
        $user = $this->objectManager->get('Magento\Framework\App\Config\ScopeConfigInterface')->getValue('api_settings/general_settings/username');
        $password = $this->objectManager->get('Magento\Framework\App\Config\ScopeConfigInterface')->getValue('api_settings/general_settings/password');
        $channel = $this->objectManager->get('Magento\Framework\App\Config\ScopeConfigInterface')->getValue('api_settings/general_settings/channel_web');
        $api_helper = $this->objectManager->get('\Asiacell\Onboarding\Helper\Data');
        $user = $api_helper->getApiUsername();
        $password = $api_helper->getApiPassword();
        $channel = $api_helper->getApiChannelWeb();
        $customerSession = $this->objectManager->get('Magento\Customer\Model\Session');
        $customerData = $customerSession->getCustomer()->getData();
        $params = [];
        $params["fields"] = $this->getPaymentMethod()->buildCheckoutRequest();
        $date = date("Ymd");
        $this->order_id = $params["fields"]['order_id'];
        $order = $orderRepository->create()->loadByIncrementId($this->order_id);
        $orderData = $order->getData();
        $orderList = $order->getItems();
        /*non telcho item update*/
        //$this->updateNontelichoitem($order);
        /*close not telcho item*/
        if (!$this->getRequest()->isAjax()) {
            $this->_cancelPayment();
            $this->_checkoutSession->restoreQuote();
            $this->getResponse()->setRedirect($this->getCheckoutHelper()->getUrl('checkout'));
        }
        $quote = $this->getQuote();
        $email = $this->getRequest()->getParam('email');
        $tapCustomerId = '';
        //$email = $this->getRequest()->getParam('email')
        if ($this->getCustomerSession()->isLoggedIn()) {
            $customerId = $customerData['entity_id'];
            $customerFirstName = $customerData['firstname'];
            $customerLastName = $customerData['lastname'];
            $customerEmail = $customerData['email'];
            if (isset($customerData['mobile_number']) && trim($customerData['mobile_number']) != "") $customerMobile = $customerData['mobile_number'];
            else $customerMobile = "";
            // $customerMobile=65953167;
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
            $customerMobile = $order->getShippingAddress()->getTelephone();
            $quote->setCustomerEmail($email);
        }
        if ($this->getCustomerSession()->isLoggedIn()) {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_CUSTOMER);
        } else {
            $quote->setCheckoutMethod(\Magento\Checkout\Model\Type\Onepage::METHOD_GUEST);
        }
        $quote->setCustomerEmail($email);
        $quote->save();
        //$msisdn=$params["fields"]['billing_tel'];
        $msisdn = $order->getShippingAddress()->getTelephone();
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
        }else
        {
            $customerCountryCode = '965';
        }
        if (strlen($msisdn) < 11) {
            $msisdn = $customerCountryCode . $msisdn;
        }
        // $this->getDevideArrayId();
        $this->OrderDetails = "";
        $attributeSetIds = [];
        $telcomProdFlag = 1;
        $telcomProdAttrSet = [];
        $this->transactionType = "PURCHASEDEVICE";
        $this->itemType = "DEVICE";
        $this->msisdnWithCountryCode = $msisdn;
        $order_entity_id = $orderData['entity_id'];
        //$this->getDevideArrayId($order_entity_id);
        /* Update device number in sales order */
        //$this->updateDevice($order_entity_id);
        /** check product attributes */
        /* $telcomProdFlag = $this->checkProductAttributes($orderList);
        if (!$telcomProdFlag) {
            $telcomProdFlag = 0;
            $this->transactionType = "ASIACELLONBOARDING";
            $this->itemType = "ASIACELLONBOARDING";
        } */
        /** end check product attributes */
        // if($telcomProdFlag==1)
        //  {
        $this->OrderDetails = $this->generateOrderItemXML($orderList, $order_entity_id);
        // }
        $data = $this->getlinecustomertransactiontype($orderList, $order->getStoreId());
        if (!empty($data)) {
            $this->transactionType = $data['transactionType'];
            $this->customerType = $data['customerType'];
            $this->lineType = $data['lineType'];
            $this->msisdnWithCountryCode = ($data['msisdnWithCountryCode'] == '') ? $msisdn : $data['msisdnWithCountryCode'];
        }
        $this->saveLog($data);
        // end if condition telcomProdFlag
        /*knet api data*/
        if ($this->discountAmount > 0) $discount = $this->discountAmount;
        else $discount = 0;
        if ($tapCustomerId != '') {
            $customerFirstName = '';
            $customerLastName = '';
            $customerEmail = '';
            $customerMobile = '';
            $customerCountryCode = '';
            $this->currencyCode = '';
        }
        if ($this->customerType == "" || strtolower($this->customerType) != "postpaid") {
            $this->customerType = 'PREPAID';
        } else {
            $this->customerType = 'POSTPAID';
        }
        $requestData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
                            <soap:Header xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
                                <wataniya:auth xmlns:wataniya="http://osb.wataniya.com">
                                    <username>' . $user . '</username>
                                    <password>' . $password . '</password>
                                </wataniya:auth>
                            </soap:Header>
                            <soapenv:Body>
                                <pay:initializeKnetPayment xmlns:pay="http://payment.ooredoo.com.proxy.kw">
                                    <!--Optional:-->
                                    <PaymentRequest>
                                        <lineType>' . $this->lineType . '</lineType>
                                        <language>' . $params["fields"]['language'] . '</language>
                                        <channel>' . $channel . '</channel>
                                        <!--Optional:-->
                                        <customerEmail>' . $params["fields"]['billing_email'] . '</customerEmail>
                                        <!--Optional:-->
                                        <msisdn-Amount-List>
                                            <!--1 or more repetitions:-->
                                            <msisdn-amount>
                                                <msisdn>' . $this->msisdnWithCountryCode . '</msisdn>
                                                <amount>' . $params["fields"]['amount'] . '</amount>
                                                <customerType>' . $this->customerType . '</customerType>
                                                <customerSegment>B2C</customerSegment>
                                                <customerid/>
                                                <transactionType/>
                                            </msisdn-amount>
                                        </msisdn-Amount-List>
                                        <misdnValidated>true</misdnValidated>
                                        <transactionType>' . $this->transactionType . '</transactionType>
                                        <channelTransactionId>' . $dateorderid . '</channelTransactionId>
                                        <customerDetails>
                                            <ssoUser>true</ssoUser>
                                            <customerId>' . $tapCustomerId . '</customerId>
                                            <firstName>' . $customerFirstName . '</firstName>
                                            <middleName/>
                                            <lastName>' . $customerLastName . '</lastName>
                                            <email>' . $customerEmail . '</email>
                                            <mobileNo>' . $customerMobile . '</mobileNo>
                                            <countryCode>' . $customerCountryCode . '</countryCode>
                                            <description/>
                                            <currency>' . $this->currencyCode . '</currency>
                                        </customerDetails>
                                        <OrderDetails>
                                            <OrderTransactionNo>' . $dateorderid . '</OrderTransactionNo>
                                            <TotalPrice>' . $totalPrice . '</TotalPrice>
                                            <DiscountedPrice>' . $discount . '</DiscountedPrice>
                                            <OrderItemList>
                                            ' . $this->OrderDetails . '
                                            </OrderItemList>
                                        </OrderDetails>
                                    </PaymentRequest>
                                </pay:initializeKnetPayment>
                            </soapenv:Body>
                        </soapenv:Envelope>';
        // echo $requestData; die;
        $this->saveLog($requestData);
        $order->setPaymentRequestBody($requestData);
        $order->save();
        $curl = curl_init();
        curl_setopt_array($curl, array(CURLOPT_URL => $merchantUrl, CURLOPT_RETURNTRANSFER => true, CURLOPT_ENCODING => "", CURLOPT_MAXREDIRS => 10, CURLOPT_TIMEOUT => 30, CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1, CURLOPT_CUSTOMREQUEST => "POST", CURLOPT_POSTFIELDS => $requestData, CURLOPT_HTTPHEADER => array("cache-control: no-cache", "content-type: text/xml"),));
        $response = curl_exec($curl);
        $this->saveLog($response);
        $err = curl_error($curl);
        $this->saveLog($err);
        //save payment response
        //$order->setPaymentResponseBody($response)->save();
        $order->setPaymentResponseBody($response);
        $order->save();
        //close
        curl_close($curl);
        $params = array();
        if ($err) {
            $this->_cancelPayment();
            $this->_checkoutSession->restoreQuote();
            $data = array('errormsg' => __($err));
            return $this->resultJsonFactory->create()->setData($data);
        } else {
            $xml = new \SimpleXMLElement($response);
            if ($xml->xpath('//knetURL')) {
                $params["url"] = $xml->xpath('//knetURL') [0]->__toString();
            } else {
                if ($xml->xpath('//errorCode')) {
                    $errorCode = $xml->xpath('//errorCode') [0]->__toString();
                    $errorMessage = $xml->xpath('//errorMessage') [0]->__toString();
                    $this->_cancelPayment();
                    $this->_checkoutSession->restoreQuote();
                    $data = array('errormsg' => __($errorMessage));
                    return $this->resultJsonFactory->create()->setData($data);
                }
            }
            if ($order->getCustomerIsGuest()) {
            } else {
                $resCustomerId = $xml->xpath('//customerId') [0]->__toString();
                $orderCustomerId = $order->getCustomerId();
                $customerNew = $customerModel->load($orderCustomerId);
                $customerDetails = $customerNew->getDataModel();
                $customerDetails->setCustomAttribute('tap_customer_id', $resCustomerId);
                $customerNew->updateData($customerDetails);
                $customerResource = $customerResourceFactory->create();
                $customerResource->saveAttribute($customerNew, 'tap_customer_id');
            }
            // $params["url"] = $xml->xpath('//creditCardURL')[0]->__toString();
            return $this->resultJsonFactory->create()->setData($params);
        }
        return $this->resultJsonFactory->create()->setData($params);
    }

    public function updateNontelichoitem($order) {
        $writer = new \Zend\Log\Writer\Stream(BP . '/var/log/nontelchoupdate.log');
        $logger = new \Zend\Log\Logger();
        $logger->addWriter($writer);
        $orderId = $order->getId();
        if ($order->getId()) {
            $ProductIds = array();
            $data = array();
            $nonTelchoItem = $this->objectManager->get('\Asiacell\NonTelchoItem\Model\NonTelchoItem');
            // foreach( $order->getAllVisibleItems() as $item ) {
            foreach ($order->getAllItems() as $item) {
                $ProductId = $item->getProductId();
                $logger->info('ProductId => ' . $ProductId);
                $verified = $nonTelchoItem->getCollection()->addFieldToFilter('product_id', $ProductId)->addFieldToFilter('order_id', $orderId)->addFieldToFilter('is_usable', 0);
                if (count($verified) <= 0) {
                    $collection = $nonTelchoItem->getCollection()->addFieldToFilter('product_id', $ProductId)->addFieldToFilter('is_usable', 1);
                    $data = $collection->getData();
                }
                foreach ($data as $value) {
                    $model = $nonTelchoItem;
                    $model->load($value['entity_id']);
                    $model->setData(["entity_id" => $value['entity_id'], "sale_date" => date('Y-m-d H:i:s'), "is_usable" => 0, 'order_id' => $orderId]);
                    $saveData = $model->save();
                }
            }
        }
    }

    public function updateDevice($order_entity_id) {
        $nonTelcho = $this->objectManager->get('\Asiacell\NonTelchoItem\Model\NonTelchoItem');
        $this->deviceId = "";
        $product_id = array();
        $deviceData = $nonTelcho->getCollection()->addFieldToFilter('order_id', $order_entity_id)->getData();
        foreach ($deviceData as $device) {
            $this->deviceId = $device['item_id'];
            $this->deviceIdArray[] = $device['item_id'];
            $product_id[$this->deviceId][] = $device['product_id'];
        }
        $resource = $this->objectManager->get('Magento\Framework\App\ResourceConnection');
        if (isset($product_id)) {
            foreach ($product_id as $key => $val) {
                foreach ($val as $deviceIds) {
                    $connection = $resource->getConnection();
                    $tableName = $resource->getTableName('sales_order_item');
                    $sql = "UPDATE " . $tableName . " SET device_number=' " . $key . " ' where order_id=" . $order_entity_id . " and product_id = " . $deviceIds;
                    $result = $connection->query($sql);
                }
            }
        }
    }

    public function checkProductAttributes($orderList) {
        $scopeConfigInterface = $this->objectManager->get('\Magento\Framework\App\Config\ScopeConfigInterface');
        $nontelchoAttrVal = $scopeConfigInterface->getValue("nontelcho_configuration/nontelcho/nontelcho_attribute_set");
        $productRepository = $this->objectManager->get('\Magento\Catalog\Model\ProductRepository');
        $telcomProdAttrSet = explode(',', $nontelchoAttrVal);
        foreach ($orderList as $item) {
            $product = $productRepository->get($item->getProduct()->getSku());
            $attributeSetIds[] = $product->getAttributeSetId();
        }
        $attributeSetIds = array_unique($attributeSetIds);
        foreach ($attributeSetIds as $prodAttrSet) {
            if (!in_array($prodAttrSet, $telcomProdAttrSet)) {
                return false;
            }
        }
        return true;
    }

    /*new code added*/
    public function getlinecustomertransactiontype($orderList, $orderStoreId)
    {
        $wannaStores = [];
        $api_helper = $this->objectManager->get('\Asiacell\Onboarding\Helper\Data');
        $wannaStores[] = $api_helper->getConfigValue(\Ana\AnaApi\Helper\Data::WANNA_EN_STORE_ID);
        $wannaStores[] = $api_helper->getConfigValue(\Ana\AnaApi\Helper\Data::WANNA_AR_STORE_ID);
        $outstandingBillProductId = $api_helper->getConfigValue(\Asiacell\Onboarding\Helper\Data::DISCOVERY_API_OUTSTANDINGBILLPRODUCTID);
        $data = [];
        $itemsData = [];
        $msisdnWithCountryCode = '';
        $onboardingType = '';
        foreach ($orderList as $item) {
            if ($item->getProductId() != $outstandingBillProductId) {
                $itemOptions = [];
                $options = $item->getProductOptions();
                if (isset($options['options']) && !empty($options['options'])) {
                    foreach ($options['options'] as $option) {
                        $itemOptions[$option['label']] = $option['option_value'];
                    }
                }
                if (isset($options['additional_options']) && !empty($options['additional_options'])) {
                    if (isset($options['additional_options']['selected_number'])) {
                        $itemOptions[$options['additional_options']['selected_number']['label']] = $options['additional_options']['selected_number']['value'];
                        $msisdnWithCountryCode = '965' . $options['additional_options']['selected_number']['value'];
                    }
                    if (isset($options['additional_options']['onboarding_type'])) {
                        $itemOptions[$options['additional_options']['onboarding_type']['label']] = $options['additional_options']['onboarding_type']['value'];
                    }
                }
                $itemsData[$item->getItemId() ] = ['options' => $itemOptions];

                $onboardingType = isset($itemsData[$item->getItemId()]['options']['Onboarding']) ? $itemsData[$item->getItemId()]['options']['Onboarding'] : '';
                if ($item->getParentItem() != null) {
                    $onboardingType = isset($itemsData[$item->getParentItemId()]['options']['Onboarding']) ? $itemsData[$item->getParentItemId()]['options']['Onboarding'] : '';
                }
            }
        }
        if ($onboardingType != '') {
            if (strtolower($onboardingType) == 'new' || strtolower($onboardingType) == 'portin') {
                $data['transactionType'] = $this->transactionType = 'ANAONBOARDING';
                $data['lineType'] = $this->lineType = 'PR';
                $data['customerType'] = $this->customerType = 'PREPAID';
                if (strtolower($onboardingType) == 'new') {
                    $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;
                }
            } else if (strtolower($onboardingType) == 'migration') {
                $data['transactionType'] = $this->transactionType = 'ANAMIGRATION';
                $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;
                $data['customerType'] = $this->customerType = 'PREPAID';
                $data['lineType'] = $this->lineType = 'PR';
            } else if (strtolower($onboardingType) == 'postpaid-simonly' || strtolower($onboardingType) == 'postpaid-sim-with-device') {
                $data['transactionType'] = $this->transactionType = 'POSIMONLYONBOARDING';
                $data['customerType'] = $this->customerType = 'POSTPAID';
                $data['lineType'] = $this->lineType = 'PO';
                $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;
            }
            //new code added
            else if (strtolower($onboardingType) == 'pre2post-migration' || strtolower($onboardingType) == 'post2post-migration' || strtolower($onboardingType) == 'pre2post-migration-with-device' || strtolower($onboardingType) == 'post2post-migration-with-device') {
                $data['transactionType'] = $this->transactionType = 'PRE2POSTMIGRATION';
                if (strtolower($onboardingType) == 'post2post-migration' || strtolower($onboardingType) == 'post2post-migration-with-device') {
                    $data['transactionType'] = $this->transactionType = 'PORENEWAL';
                }
                $data['customerType'] = $this->customerType = 'POSTPAID';
                $data['lineType'] = $this->lineType = 'PO';
                $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;
                if (strtolower($onboardingType) == 'pre2post-migration' && in_array($orderStoreId, $wannaStores)) {
                    $data['transactionType'] = $this->transactionType = 'ANAMIGRATION';
                    $data['customerType'] = $this->customerType = 'PREPAID';
                    $data['lineType'] = $this->lineType = 'PR';
                }
            } else if (strtolower($onboardingType) == 'ooredooadd') {
                $data['transactionType'] = $this->transactionType = 'POSIMONLYONBOARDING';
                $data['customerType'] = $this->customerType = 'POSTPAID';
                $data['lineType'] = $this->lineType = 'PO';
                $data['msisdnWithCountryCode'] = '';
                // $this->msisdnWithCountryCode = $msisdnWithCountryCode;
                
            } else if (strtolower($onboardingType) == 'prepaid-simonly') {
                $data['transactionType'] = $this->transactionType = 'PRONBOARDING';
                $data['customerType'] = $this->customerType = 'PREPAID';
                $data['lineType'] = $this->lineType = 'PR';
                $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;
                if (in_array($orderStoreId, $wannaStores)) {
                    $data['transactionType'] = $this->transactionType = 'ANAONBOARDING';
                }
            } else if (strtolower($onboardingType) == 'payinfull') {
                $data['transactionType'] = $this->transactionType = 'PURCHASEDEVICE';
                $data['lineType'] = $this->lineType = 'PR';
                $data['customerType'] = $this->customerType = 'PREPAID';
                $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;

                $discoveryApi = $this->objectManager->get('\Ana\Onboarding\Service\DiscoveryApi');
                $msisdnParams = [];
                $msisdnParams['user_msisdn'] = $this->msisdnWithCountryCode;
                $userTypeResult = $discoveryApi->getUserTypeForSms($msisdnParams);
                if (isset($userTypeResult['userType'])) {
                    $customer_type = $userTypeResult['userType'];
                    if (strtolower($customer_type) == 'postpaiduser') {
                        $data['lineType'] = $this->lineType = 'PO';
                        $data['customerType'] = $this->customerType = 'POSTPAID';
                    }
                }
            } else if (strtolower($onboardingType) == 'post2pre-migration') {
                $data['transactionType'] = $this->transactionType = 'POST2PREMIGRATION';
                $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;
                $data['transactionType'] = $this->customerType = 'PREPAID';
                $data['lineType'] = $this->lineType = 'PR';
                if (in_array($orderStoreId, $wannaStores)) {
                    $data['transactionType'] = $this->transactionType = 'ANAMIGRATION';
                }
            } else if (strtolower($onboardingType) == 'postpaid-simonly-portin' || strtolower($onboardingType) == 'prepaid-simonly-portin' || strtolower($onboardingType) == 'postpaid-sim-with-device-portin') {
                $data['transactionType'] = $this->transactionType = 'PORTIN';
                $data['lineType'] = $this->lineType = 'PO';
                $data['msisdnWithCountryCode'] = $this->msisdnWithCountryCode = $msisdnWithCountryCode;
                $data['customerType'] = $this->customerType = 'POSTPAID';
                if (strtolower($onboardingType) == 'prepaid-simonly-portin') {
                    $data['customerType'] = $this->customerType = 'PREPAID';
                    $data['lineType'] = $this->lineType = 'PR';
                    if (in_array($orderStoreId, $wannaStores)) {
                        $data['transactionType'] = $this->transactionType = 'ANAONBOARDING';
                    }
                }
            }
            //close Code
            
        }
        return $data;
    }

        /*clese code*/
        public function generateOrderItemXML($orderList, $orderId) {
            // $productRepository = $this->objectManager->get('\Magento\Catalog\Model\ProductCategoryList');
            $searchCriteriaBuilder = $this->objectManager->get('\Magento\Framework\Api\SearchCriteriaBuilder');
            $buyAna = $this->objectManager->get('\Asiacell\Onboarding\ViewModel\Buyana');
            $productRepository = $this->objectManager->get('\Magento\Catalog\Model\ProductRepository');
            $categoryCollection = $this->objectManager->get('\Magento\Catalog\Model\ResourceModel\Category\CollectionFactory');
            $categoryFactory = $this->objectManager->get('\Magento\Catalog\Model\CategoryFactory');
            $scopeConfigInterface = $this->objectManager->get('\Magento\Framework\App\Config\ScopeConfigInterface');
            $productRepositoryInt = $this->objectManager->get('\Magento\Catalog\Api\ProductRepositoryInterface');
            $outstandingBillProductId = $scopeConfigInterface->getValue(\Asiacell\Onboarding\Helper\Data::DISCOVERY_API_OUTSTANDINGBILLPRODUCTID);
            $this->saveLog("outstanding ===>" . $outstandingBillProductId);
            $msisdnWithCountryCode = '';
            $byopProductIds = [];
            $ooredooPlanProductIds = [];
            $preDefinedProductIds = [];
            $byopProducts = $buyAna->getCustomizedAnaProducts();
            foreach ($byopProducts as $byopProduct) {
                $byopProductIds[] = $byopProduct->getId();
            }
            $preDefinedProducts = $buyAna->getAnaProducts();
            foreach ($preDefinedProducts as $preDefinedProduct) {
                $preDefinedProductIds[] = $preDefinedProduct->getId();
            }
            /* For post paid*/
            $this->simonboarding = $this->objectManager->get('\Ooredoo\Onboarding\ViewModel\SimOnboarding');
            $ooredooPlanProducts = $this->simonboarding->getOoredooPlanProducts();
            foreach ($ooredooPlanProducts as $ooredooPlanProduct) {
                $ooredooPlanProductIds[] = $ooredooPlanProduct->getId();
            }
            // order item foreach loop
            // echo'<pre>';
            //print_r($orderList);
            $itemsData = [];
            foreach ($orderList as $item) {
                //print_r($item);exit;
                /* get Additional info start here*/
                $itemOptions = [];
                $options = $item->getProductOptions();
                if (isset($options['options']) && !empty($options['options'])) {
                    foreach ($options['options'] as $option) {
                        $itemOptions[$option['label']] = $option['option_value'];
                    }
                }
                if (isset($options['additional_options']) && !empty($options['additional_options'])) {
                    if (isset($options['additional_options']['offerid'])) {
                        $itemOptions[$options['additional_options']['offerid']['label']] = $options['additional_options']['offerid']['value'];
                    }
                    if (isset($options['additional_options']['selected_number'])) {
                        $itemOptions[$options['additional_options']['selected_number']['label']] = $options['additional_options']['selected_number']['value'];
                        $msisdnWithCountryCode = '965' . $options['additional_options']['selected_number']['value'];
                    }
                    if (isset($options['additional_options']['selected_number_type'])) {
                        $itemOptions[$options['additional_options']['selected_number_type']['label']] = $options['additional_options']['selected_number_type']['value'];
                    }
                    if (isset($options['additional_options']['selected_number_price'])) {
                        $itemOptions[$options['additional_options']['selected_number_price']['label']] = $options['additional_options']['selected_number_price']['value'];
                    }
                    if (isset($options['additional_options']['onboarding_type'])) {
                        $itemOptions[$options['additional_options']['onboarding_type']['label']] = $options['additional_options']['onboarding_type']['value'];
                    }
                    if (isset($options['additional_options']['selected_plan_id'])) {
                        $itemOptions['selected_plan_id'] = $options['additional_options']['selected_plan_id']['value'];
                    }
                }
                $itemsData[$item->getItemId() ] = ['options' => $itemOptions];
                /* End here */
                if ($item->getParentItem() != null && $item->getProductType() != 'configurable') {
                    $onboardingType = isset($itemsData[$item->getParentItemId()]['options']['Onboarding']) ? $itemsData[$item->getParentItemId()]['options']['Onboarding'] : '';
                    $planId = isset($itemsData[$item->getParentItemId()]['options']['selected_plan_id']) ? $itemsData[$item->getParentItemId()]['options']['selected_plan_id'] : '';
                    if (in_array($planId, $ooredooPlanProductIds)) {
                        $itemOfferId = '';
                        $itemCategory = '';
                        $itemSubCategory = '';
                        $itemDescription = '';
                        $itemActualAmount = 0;
                        $itemLineType = '';
                        $offerDiscountAmount = 0;
                        $planProductInfo = null;
                        try {
                            $planProductInfo = $productRepositoryInt->getById($planId);
                            if ($planProductInfo &&
                                $planProductInfo->getId()
                            ) {
                                if (strtolower($onboardingType) == 'postpaid-sim-with-device') {
                                    $itemOfferId = $planProductInfo->getNewOnboardingItemCode();
                                }
                                if (strtolower($onboardingType) == 'pre2post-migration-with-device') {
                                    $itemOfferId = $planProductInfo->getMigrationItemCode();
                                }
                                if (strtolower($onboardingType) == 'post2post-migration-with-device') {
                                    $itemOfferId = $planProductInfo->getRenewalItemCode();
                                }
                                if (strtolower($onboardingType) == 'postpaid-sim-with-device-portin') {
                                    $itemOfferId = $planProductInfo->getPortinItemCode();
                                }
                                if ($itemOfferId == '') {
                                    $itemOfferId = $planProductInfo->getPlanOfferId();
                                }
                                $itemActualAmount = number_format($planProductInfo->getPrice(), 2);
                                $itemLineType = $planProductInfo->getAttributeText('line_type');
                            }
                        } catch (\Exception $e) {
                            $this->saveLog('KNET parentitem not null - get product by Id Error message');
                            $this->saveLog($e->getMessage());
                        }

                        if (strtolower($itemLineType) == 'postpaid') {
                            $this->OrderDetails .= "<OrderItem>
                                <ItemType>PROMOTION</ItemType>
                                <ItemId>" . $itemOfferId . "</ItemId>
                                <ItemCategory>" . $itemCategory . "</ItemCategory>
                                <ItemSubCategory>" . $itemSubCategory . "</ItemSubCategory>
                                <ItemDescription>" . $itemDescription . "</ItemDescription>
                                <ActualAmount>" . $itemActualAmount . "</ActualAmount>
                                <DiscountType>FLAT</DiscountType>
                                <DiscountValue>" . $offerDiscountAmount . "</DiscountValue>
                                <Currency>" . $this->currencyCode . "</Currency>
                                <CouponCode></CouponCode>
                                <CouponValue></CouponValue>
                                <SiebelRowId></SiebelRowId>
                                <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                                </OrderItem>";

                            $this->OrderDetails .= "<OrderItem>
                                <ItemType>SIM</ItemType>
                                <ItemId>" . $this->generateUniqueId() . "</ItemId>
                                <ItemCategory></ItemCategory>
                                <ItemSubCategory></ItemSubCategory>
                                <ItemDescription>Normal</ItemDescription>
                                <ActualAmount>0</ActualAmount>
                                <DiscountType>FLAT</DiscountType>
                                <DiscountValue>0</DiscountValue>
                                <Currency>" . $this->currencyCode . "</Currency>
                                <CouponCode></CouponCode>
                                <CouponValue></CouponValue>
                                <SiebelRowId></SiebelRowId>
                                <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                                </OrderItem>";
                        }
                    }

                    $qtyOrder = $item->getQtyOrdered();
                    //print_r($item->getItemId());
                    $product = $productRepository->getById($item->getParentItem()->getProductId());
                    $parentDiscount = $item->getParentItem()->getProductId();
                    $categoryIds = $product->getCustomAttribute('category_ids');
                    $i = 0;
                    foreach ($categoryIds->getValue() as $catId) {
                        $categoryId = '';
                        $subcategoryId = '';
                        if ($catId != '' && $i == 0) {
                            $categoryId = $catId;
                            $categories = $categoryCollection->create()->addAttributeToSelect('*')->addAttributeToFilter('entity_id', $categoryId);
                            foreach ($categories as $category) {
                                $this->categoryName = $category->getName();
                            }
                            $category = $categoryFactory->create()->load($categoryId);
                            $subcategoryId = $category->getParentId($categoryId);
                            $subcategories = $categoryCollection->create()->addAttributeToSelect('*')->addAttributeToFilter('entity_id', $subcategoryId);
                            foreach ($subcategories as $subcategory) {
                                $this->subCategoryName = $subcategory->getName();
                            }
                        }
                        $i++;
                    }
                    // $itemId = $item->getParentItem()->getItemId();
                    $this->price = $item->getParentItem()->getOriginalPrice();
                    // $this->itemName = $item->getName();
                    // $itemDescription = $item->getParentItem()->getSku();
                    $itemId = $item->getItemId();
                    //$this->price = $item->getOriginalPrice();
                    $this->itemName = $item->getName();
                    $itemDescription = $item->getSku();
                    $product = $productRepository->getById($item->getProductId());
                    $categoryIds = $product->getCustomAttribute('category_ids');
                    $i = 0;
                    foreach ($categoryIds->getValue() as $catId) {
                        $categoryId = '';
                        $subcategoryId = '';
                        if ($catId != '' && $i == 0) {
                            $categoryId = $catId;
                            $categories = $categoryCollection->create()->addAttributeToSelect('*')->addAttributeToFilter('entity_id', $categoryId);
                            foreach ($categories as $category) {
                                $this->categoryName = $category->getName();
                            }
                            $category = $categoryFactory->create()->load($categoryId);
                            $subcategoryId = $category->getParentId($categoryId);
                            $subcategories = $categoryCollection->create()->addAttributeToSelect('*')->addAttributeToFilter('entity_id', $subcategoryId);
                            foreach ($subcategories as $subcategory) {
                                $this->subCategoryName = $subcategory->getName();
                            }
                        }
                        $i++;
                    }
                    if ($this->discountAmount > 0) $discount = $this->discountAmount;
                    else $discount = 0;
                    //            if($this->price >0):
                    $deviceArray = $this->getDevideArrayId($orderId, $item->getProductId());
                    $this->saveLog($item->getParentItem()->getDiscountAmount());
                    if ((float)$item->getParentItem()->getDiscountAmount() > 0) {
                        $this->saveLog('in if 1');
                        //$discount = (float)($discount/$qtyOrder);
                        $discount = (float)($item->getParentItem()->getDiscountAmount() / $item->getParentItem()->getQtyOrdered());
                    }
                    for ($ii = 0;$ii < $qtyOrder;$ii++) 
                    {
                        if (count($deviceArray) > 0) $itm = $deviceArray[$ii];
                        else $itm = "";
                        $this->OrderDetails.= "<OrderItem>
                        <ItemType>DEVICE</ItemType>
                        <ItemId>" . $itm . "</ItemId>
                        <ItemCategory>" . $this->categoryName . "</ItemCategory>
                        <ItemSubCategory>" . $this->subCategoryName . "</ItemSubCategory>
                        <ItemDescription>" . $this->itemName . "</ItemDescription>
                        <ActualAmount>" . $this->price . "</ActualAmount>
                        <DiscountType>" . $this->discountType . "</DiscountType>
                        <CouponCode>" . $this->couponcode . "</CouponCode>
                        <DiscountValue>" . $discount . "</DiscountValue>
                        <Currency>" . $this->currencyCode . "</Currency>
                        <CouponCode></CouponCode>
                        <CouponValue></CouponValue>
                        <SiebelRowId></SiebelRowId>
                        <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                        </OrderItem>";
                    }
                    //$this->OrderDetails.=$itemString;
                    //          endif;
                    
                } else if ($item->getProductType() != 'configurable') {
                    /*New code added 2 feb 2023*/
                    $onboardingType = isset($itemsData[$item->getParentItemId() ]['options']['Onboarding']) ? $itemsData[$item->getParentItemId() ]['options']['Onboarding'] : '';
                    $planId = isset($itemsData[$item->getParentItemId() ]['options']['selected_plan_id']) ? $itemsData[$item->getParentItemId() ]['options']['selected_plan_id'] : '';
                    if (in_array($planId, $ooredooPlanProductIds)) {
                        $itemOfferId = '';
                        $itemCategory = '';
                        $itemSubCategory = '';
                        $itemDescription = '';
                        $itemActualAmount = 0;
                        $itemLineType = '';
                        $offerDiscountAmount = 0;
                        $planProductInfo = null;
                        try {
                            $planProductInfo = $productRepositoryInt->getById($planId);
                            if ($planProductInfo && $planProductInfo->getId()) {
                                if (strtolower($onboardingType) == 'postpaid-sim-with-device') {
                                    $itemOfferId = $planProductInfo->getNewOnboardingItemCode();
                                }
                                if (strtolower($onboardingType) == 'pre2post-migration-with-device') {
                                    $itemOfferId = $planProductInfo->getMigrationItemCode();
                                }
                                if (strtolower($onboardingType) == 'post2post-migration-with-device') {
                                    $itemOfferId = $planProductInfo->getRenewalItemCode();
                                }
                                if (strtolower($onboardingType) == 'postpaid-sim-with-device-portin') {
                                    $itemOfferId = $planProductInfo->getPortinItemCode();
                                }
                                if ($itemOfferId == '') {
                                    $itemOfferId = $planProductInfo->getPlanOfferId();
                                }
                                $itemActualAmount = number_format($planProductInfo->getPrice(), 2);
                                $itemLineType = $planProductInfo->getAttributeText('line_type');
                                $itemOfferDescription = $planProductInfo->getName();
                                $itemOfferSubCategory = $planProductInfo->getOfferGroup();
                            }
                        }
                        catch(\Exception $e) {
                            $this->saveLog('KNET producttype not configurable - get product by Id Error message');
                            $this->saveLog($e->getMessage());
                        }
                    }
                    /*close code*/
                    //$this->saveLog('line no 405');
                    if (in_array($item->getProductId(), $byopProductIds) || in_array($item->getProductId(), $preDefinedProductIds) || in_array($item->getProductId(), $ooredooPlanProductIds)) {
                        $this->saveLog('line no 408');
                        //$qtyOrder = $item->getQty();
                        //$this->tapHelper->write('if byop or predefined');
                        $itemOfferSubCategory = '';
                        $itemOfferDescription = '';
                        $itemActualAmount = $item->getPrice();
                        $itemOfferId = isset($itemOptions['OfferId']) ? $itemOptions['OfferId'] : 0;
                        if ($itemOfferId > 0) {
                            $anaProductInfo = null;
                            try {
                                $searchCriteria = $searchCriteriaBuilder->addFilter('offer_id', $itemOfferId, 'eq')->create();
                                $productList = $productRepository->getList($searchCriteria)->getItems();
                                if ($productList) {
                                    foreach ($productList as $product) {
                                        $anaProductInfo = $product;
                                    }
                                }
                            }
                            catch(\Exception $e) {
                                $this->logger->critical('Tap sendPaymentRequest get product by OfferId Error message', ['exception' => $e]);
                            }
                            if ($anaProductInfo != null) {
                                $itemOfferDescription = $anaProductInfo->getName();
                                $itemOfferSubCategory = $anaProductInfo->getOfferGroup();
                            }
                        }
                        $itemSimDescription = isset($itemOptions['Number Type']) ? $itemOptions['Number Type'] : 'Normal';
                        $itemSimAmount = isset($itemOptions['Number Price']) ? $itemOptions['Number Price'] : 0;
                        $onboardingType = isset($itemOptions['Onboarding']) ? $itemOptions['Onboarding'] : '';
                        $itemActualAmount = number_format((float)$item->getPrice() - (float)$itemSimAmount, 2);
                        $offerDiscountAmount = $item->getDiscountAmount();
                        $simDiscountAmount = 0;
                        if ((float)$itemSimAmount > 0 && $offerDiscountAmount > 0) {
                            $eachItemDiscountAmount = (float)($item->getDiscountAmount() / 2);
                            $offerDiscountAmount = number_format($eachItemDiscountAmount, 2);
                            $simDiscountAmount = number_format($eachItemDiscountAmount, 2);
                            if ($eachItemDiscountAmount > (float)$itemSimAmount) {
                                $simDiscountAmount = number_format($itemSimAmount, 2);
                                $offerDiscountAmount = number_format($offerDiscountAmount + ($eachItemDiscountAmount - (float)$itemSimAmount), 2);
                            }
                        }
                        //get item type
                        if (in_array($item->getProductId(), $ooredooPlanProductIds)) {
                            $this->saveLog('in_array ooredooPlanProductIds');
                            $itemOfferId = '';
                            $itemCategory = '';
                            $itemSubCategory = '';
                            $itemDescription = '';
                            $itemActualAmount = 0;
                            $itemLineType = '';
                            $planProductInfo = null;
                            try {
                                $planProductInfo = $productRepositoryInt->getById($item->getProductId());
                                if ($planProductInfo && $planProductInfo->getId()) {
                                    $this->saveLog('planProductInfo getId');
                                    if (strtolower($onboardingType) == 'postpaid-simonly') {
                                        $itemOfferId = $planProductInfo->getNewOnboardingItemCode();
                                    }
                                    if (strtolower($onboardingType) == 'pre2post-migration' || strtolower($onboardingType) == 'post2pre-migration') {
                                        $itemOfferId = $planProductInfo->getMigrationItemCode();
                                    }
                                    if (strtolower($onboardingType) == 'post2post-migration') {
                                        $itemOfferId = $planProductInfo->getRenewalItemCode();
                                    }
                                    if (strtolower($onboardingType) == 'postpaid-simonly-portin') {
                                        $itemOfferId = $planProductInfo->getPortinItemCode();
                                    }
                                    if ($itemOfferId == '') {
                                        $itemOfferId = $planProductInfo->getPlanOfferId();
                                    }
                                    $itemActualAmount = number_format($planProductInfo->getPrice(), 2);
                                    $itemLineType = $planProductInfo->getAttributeText('line_type');
                                    $itemOfferDescription = $planProductInfo->getName();
                                    $itemOfferSubCategory = $planProductInfo->getOfferGroup();
                                    $this->saveLog('itemOfferSubCategory == ' . $itemOfferSubCategory);
                                }
                            }
                            catch(\Exception $e) {
                                $this->saveLog('KNET in_array ooredooPlanProductIds - get product by Id Error message');
                                $this->saveLog($e->getMessage());
                            }
                            //close code
                            if (strtolower($itemLineType) == 'postpaid') {
                                $orderItem = "<OrderItem>
                                            <ItemType>PROMOTION</ItemType>
                                            <ItemId>" . $itemOfferId . "</ItemId>
                                            <ItemCategory>CORE_MYNET</ItemCategory>
                                            <ItemSubCategory>" . $itemOfferSubCategory . "</ItemSubCategory>
                                            <ItemDescription>" . $itemOfferDescription . "</ItemDescription>
                                            <ActualAmount>" . $itemActualAmount . "</ActualAmount>
                                            <DiscountType>FLAT</DiscountType>
                                            <CouponCode></CouponCode>
                                            <DiscountValue>" . $offerDiscountAmount . "</DiscountValue>
                                            <Currency>KWD</Currency>
                                            <CouponCode></CouponCode>
                                            <CouponValue></CouponValue>
                                            <SiebelRowId></SiebelRowId>
                                            <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                                            </OrderItem>";
                            } else if (strtolower($itemLineType) == 'prepaid') {
                                $this->saveLog('itemLineType prepaid');
                                $itemOfferId = $planProductInfo->getOfferId();
                                $itemActualAmount = number_format((float)$item->getPrice() - (float)$itemSimAmount, 2);
                                $itemOfferDescription = $planProductInfo->getName();
                                $itemOfferSubCategory = $planProductInfo->getOfferGroup();
                                $orderItem = "<OrderItem>
                                            <ItemType>ESMOFFER</ItemType>
                                            <ItemId>" . $itemOfferId . "</ItemId>
                                            <ItemCategory>CORE_MYNET</ItemCategory>
                                            <ItemSubCategory>" . $itemOfferSubCategory . "</ItemSubCategory>
                                            <ItemDescription>" . $itemOfferDescription . "</ItemDescription>
                                            <ActualAmount>" . $itemActualAmount . "</ActualAmount>
                                            <DiscountType>FLAT</DiscountType>
                                            <CouponCode></CouponCode>
                                            <DiscountValue>" . $offerDiscountAmount . "</DiscountValue>
                                            <Currency>KWD</Currency>
                                            <CouponCode></CouponCode>
                                            <CouponValue></CouponValue>
                                            <SiebelRowId></SiebelRowId>
                                            <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                                            </OrderItem>";
                            } else {
                                $this->saveLog('itemLineType else');
                                $orderItem = "<OrderItem>
                                            <ItemType>ESMOFFER</ItemType>
                                            <ItemId>" . $itemOfferId . "</ItemId>
                                            <ItemCategory>CORE_MYNET</ItemCategory>
                                            <ItemSubCategory>" . $itemOfferSubCategory . "</ItemSubCategory>
                                            <ItemDescription>" . $itemOfferDescription . "</ItemDescription>
                                            <ActualAmount>" . $itemActualAmount . "</ActualAmount>
                                            <DiscountType>FLAT</DiscountType>
                                            <CouponCode></CouponCode>
                                            <DiscountValue>" . $offerDiscountAmount . "</DiscountValue>
                                            <Currency>KWD</Currency>
                                            <CouponCode></CouponCode>
                                            <CouponValue></CouponValue>
                                            <SiebelRowId></SiebelRowId>
                                            <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                                            </OrderItem>";
                            }
                        }
                        $this->OrderDetails.= $orderItem . "<OrderItem>
                                        <ItemType>SIM</ItemType>
                                        <ItemId>" . $this->generateUniqueId() . "</ItemId>
                                        <ItemCategory></ItemCategory>
                                        <ItemSubCategory></ItemSubCategory>
                                        <ItemDescription>" . $itemSimDescription . "</ItemDescription>
                                        <ActualAmount>" . $itemSimAmount . "</ActualAmount>
                                        <DiscountType>FLAT</DiscountType>
                                        <CouponCode></CouponCode>
                                        <DiscountValue>" . $simDiscountAmount . "</DiscountValue>
                                        <Currency>KWD</Currency>
                                        <CouponCode></CouponCode>
                                        <CouponValue></CouponValue>
                                        <SiebelRowId></SiebelRowId>
                                        <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                                    </OrderItem>";
                        $this->saveLog("outstanding NEW ===>" . $outstandingBillProductId);
                        $this->saveLog("outstanding NEW2 ===>" . $item->getProductId());
                        $this->saveLog("onboarding type ===>" . $onboardingType);
                    } else if ($item->getProductId() == $outstandingBillProductId) {
                        $this->OrderDetails.= "<OrderItem>
                        <ItemType>DUEAMOUNT</ItemType>
                        <ItemId>" . $this->generateUniqueId() . "</ItemId>
                        <ItemCategory></ItemCategory>
                        <ItemSubCategory></ItemSubCategory>
                        <ItemDescription>Past Due Amount</ItemDescription>
                        <ActualAmount>" . $item->getPrice() . "</ActualAmount>
                        <DiscountType>FLAT</DiscountType>
                        <CouponCode></CouponCode>
                        <DiscountValue>0</DiscountValue>
                        <Currency>KWD</Currency>
                        <CouponCode></CouponCode>
                        <CouponValue></CouponValue>
                        <SiebelRowId></SiebelRowId>
                        <OrderSubTransactionNo>" . $this->generateUniqueId() . "</OrderSubTransactionNo>
                        </OrderItem>";
                    } else 
                    {
                        $itemId = $item->getItemId();
                        $deviceArray = $this->deviceArray;
                        $qtyOrder = $item->getQtyOrdered();
                        $this->price = $item->getOriginalPrice();
                        $this->itemName = $item->getName();
                        $itemDescription = $item->getSku();
                        $product = $productRepository->getById($item->getProductId());
                        $categoryIds = $product->getCustomAttribute('category_ids');
                        $i = 0;
                        foreach ($categoryIds->getValue() as $catId) {
                            $categoryId = '';
                            $subcategoryId = '';
                            if ($catId != '' && $i == 0) {
                                $categoryId = $catId;
                                $categories = $categoryCollection->create()->addAttributeToSelect('*')->addAttributeToFilter('entity_id', $categoryId);
                                foreach ($categories as $category) {
                                    $this->categoryName = $category->getName();
                                }
                                $category = $categoryFactory->create()->load($categoryId);
                                $subcategoryId = $category->getParentId($categoryId);
                                $subcategories = $categoryCollection->create()->addAttributeToSelect('*')->addAttributeToFilter('entity_id', $subcategoryId);
                                foreach ($subcategories as $subcategory) {
                                    $this->subCategoryName = $subcategory->getName();
                                }
                            }
                            $i++;
                        }
                        if ($this->discountAmount > 0) $discount = $this->discountAmount;
                        else $discount = 0;
                        $deviceArray = $this->getDevideArrayId($orderId, $item->getProductId());
                        $this->saveLog($item->getDiscountAmount());
                        if ((float)$item->getDiscountAmount() > 0) 
                        {
                            $this->saveLog('in if2');
                            //$discount = (float)($discount/$qtyOrder);
                            $discount = (float)($item->getDiscountAmount() / $qtyOrder);
                        }
                            if ($this->price > 0) : for ($ii = 0;$ii < $qtyOrder;$ii++) 
                            {
                            if (count($deviceArray) > 0) $itm = $deviceArray[$ii];
                            else $itm = "";
                            $this->OrderDetails.= "<OrderItem>
                            <ItemType>DEVICE</ItemType>
                            <ItemId>" . $itm . "</ItemId>
                            <ItemCategory>" . $this->categoryName . "</ItemCategory>
                            <ItemSubCategory>" . $this->subCategoryName . "</ItemSubCategory>
                            <ItemDescription>" . $this->itemName . "</ItemDescription>
                            <ActualAmount>" . $this->price . "</ActualAmount>
                            <DiscountType>" . $this->discountType . "</DiscountType>
                            <CouponCode>" . $this->couponcode . "</CouponCode>
                            <DiscountValue>" . $discount . "</DiscountValue>
                            <Currency>" . $this->currencyCode . "</Currency>
                            <CouponCode></CouponCode>
                            <CouponValue></CouponValue>
                            <SiebelRowId></SiebelRowId>
                            <OrderSubTransactionNo>" . $this->order_id . "-" . time() . '-' . $itemId . "</OrderSubTransactionNo>
                        </OrderItem>";
                        }
                        endif;
                }
            }
        }
        return $this->OrderDetails;
    }

    public function saveLog($data) {
        $writer = new \Zend\Log\Writer\Stream(BP . '/var/log/knet.log');
        $logger = new \Zend\Log\Logger();
        $logger->addWriter($writer);
        $logger->info('Request data => ' . print_r($data, true));
    }

    private function generateUniqueId($length = 10)
    {
        $keyspace = '0123456789';
        if ($length < 1) {
            return '';
        }
        $pieces = [];
        $max = mb_strlen($keyspace, '8bit') - 1;
        for ($i = 0;$i < $length;++$i) {
            $pieces[] = $keyspace[random_int(0, $max) ];
        }
        return implode('', $pieces);
    }

    public function getDevideArrayId($orderId, $itemId)
    {
        $nonTelcho = $this->objectManager->get('\Ana\NonTelchoItem\Model\NonTelchoItem');
        $deviceData = $nonTelcho->getCollection()->addFieldToFilter('order_id', $orderId)->getData();
        $dataArray = array();
        foreach ($deviceData as $device) {
            if ($device['product_id'] == $itemId) {
                $dataArray[] = $device['item_id'];
            }
        }
        //$this->deviceArray = $dataArray;
        return $dataArray;
    }
}
