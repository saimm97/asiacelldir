<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Model;

use Magento\Sales\Api\Data\TransactionInterface;
use Magento\Payment\Model\Method\AbstractMethod;
use Magento\Framework\DataObject;
use Magento\Checkout\Model\ConfigProviderInterface;

/**
 * class MainBalance
 */
class MainBalance extends AbstractMethod implements ConfigProviderInterface
{
    public const PAYMENT_MAIN_BALANCE_CODE = 'main_balance';

    /**
     * @var string
     */
    protected $_code = self::PAYMENT_MAIN_BALANCE_CODE;

    /**
     * @var array
     */
    protected $resultCode;

    /**
     * @var array
     */
    protected $resultDescription;

    /**
     * @var array
     */
    protected $balanceResponseId;

    /**
     *
     * @var \Magento\Framework\UrlInterface 
     */
    protected $_urlBuilder;
    
    /**
     * @var \Magento\Checkout\Model\Session $checkoutSession
     */
    protected $_checkoutSession;

    /**
     * @var \Asiacell\GeneralConfig\Helper\GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var \Magento\Framework\Serialize\Serializer\Json
     */
    protected $_json;

    /**
     * @var \Magento\Checkout\Model\Cart
     */
    protected $_checkoutCart;

    /**
     * @var \Asiacell\MainBalance\Helper\MainBalanceHelper
     */
    protected $_mainBalanceHelper;

    /**
     * @var \Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var \Magento\Framework\Message\ManagerInterface
     */
    protected $_messageManager;

    protected $_supportedCurrencyCodes = array (
        'USD', 'IQD'
    );

    /**
     * @param \Magento\Framework\Model\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory
     * @param \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory
     * @param \Magento\Payment\Helper\Data $paymentData
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Payment\Model\Method\Logger $logger
     * @param \Asiacell\MainBalance\Helper\MainBalanceHelper $mainBalanceHelper
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Directory\Model\CountryFactory $countryFactory
     * @param \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper
     * @param \Magento\Framework\Serialize\Serializer\Json $json
     * @param \Magento\Checkout\Model\Cart $checkoutCart
     * @param \Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory $itemOptionCollectionFactory
     * @param \Magento\Framework\Message\ManagerInterface $messageManager
     */
      public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory,
        \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory,
        \Magento\Payment\Helper\Data $paymentData,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Payment\Model\Method\Logger $logger,
        \Asiacell\MainBalance\Helper\MainBalanceHelper $mainBalanceHelper,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Directory\Model\CountryFactory $countryFactory,
        \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper,
        \Magento\Framework\Serialize\Serializer\Json $json,
        \Magento\Checkout\Model\Cart $checkoutCart,
        \Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory $itemOptionCollectionFactory,
        \Magento\Framework\Message\ManagerInterface $messageManager
    ) {
        $this->_mainBalanceHelper = $mainBalanceHelper;
        $this->_checkoutSession = $checkoutSession;
        $this->_countryFactory = $countryFactory;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_checkoutCart = $checkoutCart;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_messageManager = $messageManager;

        parent::__construct(
            $context,
            $registry,
            $extensionFactory,
            $customAttributeFactory,
            $paymentData,
            $scopeConfig,
            $logger
        );

    }

    /**
     * Check currency code usage
     *
     * @param string $currencyCode
     * @return boolean
     */
    public function canUseForCurrency($currencyCode) {
        if (!in_array($currencyCode, $this->_supportedCurrencyCodes)) {
            return false;
        }
        return true;
    }

    /**
     * Get redirect URL
     *
     * @return URL
     */
    public function getRedirectUrl() {
        return $this->_mainBalanceHelper->getUrl($this->getConfigData('redirect_url'));
    }

    /**
     * Get return URL
     *
     * @return URL
     */
    public function getReturnUrl() {
        return $this->_mainBalanceHelper->getUrl($this->getConfigData('return_url'));
    }

    /**
     * Get cancel URL
     *
     * @return URL
     */
    public function getCancelUrl() {
        return $this->_mainBalanceHelper->getUrl($this->getConfigData('cancel_url'));
    }

    /**
     * Return availabel balance controller url
     * 
     * @return string
     */
    public function getAvailableBalanceClassUrl() {
        return $this->_mainBalanceHelper->getUrl($this->getConfigData('available_balance_class_url'));
    }

    /**
     * Return url according to environment
     * 
     * @return string
     */
    public function getCgiUrl() {
        return $this->_generalConfigHelper->getHostURL();
    }

    /**
     * Return the merchant api key
     * 
     * @return string
     */
    public function getMerchantApiKey() {
        return $this->_generalConfigHelper->getMerchantApiKey();
    }

    /**
     * Return the token
     * 
     * @return string
     */
    public function getToken() {
        return $this->_generalConfigHelper->getGeneratedToken();
    }

    /**
     * Return the device type
     * 
     * @return string
     */
    public function getDeviceName() {
        return $this->_generalConfigHelper->getDeviceType();
    }

    /**
     * Return the channel id
     * 
     * @return string
     */
    public function getChannelId() {
        return $this->_generalConfigHelper->getChannelId();
    }

    /**
     * Do post processing
     * 
     * @param $order, $payment, $response
     */
    public function postProcessing(\Magento\Sales\Model\Order $order,\Magento\Sales\Model\Order\Payment $payment, $response)
    {
        $payment->setTransactionId($response['order_id']);
        $payment->setTransactionAdditionalInfo('main_balance_txn_id', $response['order_id']);
        $payment->setAdditionalInformation(
            array(
                'available_balance_before_order' => $response['available_balance'],
                'available_balance_after_order' => $response['available_balance_after_order']
            )
        );
        $payment->addTransaction(TransactionInterface::TYPE_ORDER);
        $payment->setIsTransactionClosed(0);
        $payment->place();
        $order->setStatus('processing');
        $order->save();
    }

    /**
     * prepare checkout requests
     * 
     * @return array
     */
    public function buildCheckoutRequest()
    {
        $order = $this->_checkoutSession->getLastRealOrder();

        $billing_address = $order->getBillingAddress();
        $mainBalance = array();
        $mainBalance["transaction_id"]      = substr(hash('sha256', mt_rand() . microtime()), 0, 20);
        $mainBalance["amount"]              = $order->getGrandTotal();
        $mainBalance["order_id"]            = $this->_checkoutSession->getLastRealOrderId();
        $mainBalance['currency']            = $order->getOrderCurrencyCode();
        $mainBalance['language']            = $this->_generalConfigHelper->getLanguageCode();
        $mainBalance['msisdn']              = $this->_generalConfigHelper->getCustomerNumber();
        $mainBalance['available_balance']   = $this->getAvailableBalance();
        $mainBalance['result_code']         = $this->resultCode;
        $mainBalance['result_description']  = $this->resultDescription;
        $mainBalance['balance_response_id'] = $this->balanceResponseId;
        $mainBalance["billing_name"]        = $billing_address->getFirstName()." ".$billing_address->getLastname();
        $mainBalance['billing_address']     = implode('', $billing_address->getStreet());
        $mainBalance["billing_city"]        = $billing_address->getCity();
        $mainBalance["billing_state"]       = $billing_address->getRegion();
        $mainBalance["billing_zip"]         = $billing_address->getPostcode();
        $mainBalance["billing_country"]     = $this->_countryFactory->create()->loadByCode($billing_address->getCountryId())->getName();
        $mainBalance["billing_email"]       = $order->getCustomerEmail();
        $mainBalance['billing_tel']         = $billing_address->getTelephone();
        
        $shippingAddress = $order->getShippingAddress();
        if (!$shippingAddress) {
            $shippingAddress = $order->getBillingAddress();
        }
        $mainBalance['delivery_name']    = $shippingAddress->getFirstname() . ' ' . $shippingAddress->getLastname();
        $mainBalance['delivery_address'] = implode('', $shippingAddress->getStreet());
        $mainBalance['delivery_city']    = $shippingAddress->getCity();
        $mainBalance['delivery_state']   = $shippingAddress->getRegion();
        $mainBalance['delivery_zip']     = $shippingAddress->getPostcode();
        $mainBalance["delivery_country"] = $this->_countryFactory->create()->loadByCode($shippingAddress->getCountryId())->getName();
        $mainBalance['delivery_tel']     = $shippingAddress->getTelephone();

        $mainBalance["cancel_url"]       = $this->getCancelUrl();
        $mainBalance["return_url"]       = $this->getReturnUrl();
        $mainBalance["redirect_url"]     = $this->getRedirectUrl();

        $this->saveLog("Main Balance Model Data");
        $this->saveLog($mainBalance);
        return $mainBalance;     
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (
                (isset($data['selected_number_price']) && trim($data['selected_number_price']['value']) !== '')
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
            )
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Check whether payment method can be used
     *
     * @param \Magento\Quote\Api\Data\CartInterface|null $quote
     * @return bool
     */
    public function isAvailable(\Magento\Quote\Api\Data\CartInterface $quote = null)
    {
        if (!$this->isActive($quote ? $quote->getStoreId() : null)) {
            return false;
        }

        if ($quote) {
            $validate = false;
            if ($quote->getItemsCount() > 0) {
                $quoteItems = $quote->getAllItems();
                foreach ($quoteItems as $quoteItem) {
                    $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                    if ($optionCollection->getSize() > 0) {
                        $options = $optionCollection->getOptionsByItem($quoteItem);
                        if ($options) {
                            $additionalOptions = [];
                            foreach ($options as $option) {
                                if ($option->getCode() === 'additional_options') {
                                    $additionalOptions = $this->_json->unserialize($option->getValue());
                                }
                            }
                            if (count($additionalOptions) > 0) {
                                $validatePostData = $this->validatePostData($additionalOptions);
                                if ($validatePostData) {
                                    $validate = true;
                                }
                            }
                        }
                    }
                }
            }

            if (!$validate) {
                return $validate;
            }
        }

        if (!$this->isEnoughBalanceAvailable()) {
            return false;
        }

        $checkResult = new DataObject();
        $checkResult->setData('is_available', true);

        // for future use in observers
        $this->_eventManager->dispatch(
            'payment_method_is_active',
            [
                'result' => $checkResult,
                'method_instance' => $this,
                'quote' => $quote
            ]
        );

        return $checkResult->getData('is_available');
    }

    /**
     * Check the available balance for asiacell user
     * 
     * @return bool
     */
    public function isEnoughBalanceAvailable()
    {
        $availableBalance = $this->getAvailableBalance();
        if ($availableBalance <= 0) {
            return false;
        }

        $this->saveLog("Available Balance");
        $this->saveLog($availableBalance);

        $grandTotal = $this->_checkoutCart->getQuote()->getGrandTotal();
        $this->saveLog("Grand Total");
        $this->saveLog($grandTotal);
        if ($availableBalance >= $grandTotal) {
            return true;
        } else {
            return true;
        }
    }

    /**
     * Get balance of asiacell user
     * 
     * @return number|int|float
     */
    public function getAvailableBalance()
    {
        try {
            $requestData = [];
            $responseData = [];

            $token = $this->getToken();
            $authToken = "Bearer ".$token;
            $merchantApiKey = $this->getMerchantApiKey();
            $hostURL = $this->getCgiUrl();
            $balanceAPI = $this->getConfigData('balance_api_url');
            $balanceAPIUrl = $hostURL.$balanceAPI;

            $requestData['msisdn'] = $this->_generalConfigHelper->getCustomerNumber();
            $requestData['channelid'] = $this->getConfigData('channel_id');
            $requestDataJson = $this->_json->serialize($requestData);

            $headers = [
                'Authorization: '.$authToken,
                'x-apikey: '.$merchantApiKey,
                'Content-Type: application/json; charset=utf-8',
                'Content-Length: '.strlen($requestDataJson)
            ];

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $balanceAPIUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 1,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $requestDataJson,
                CURLOPT_HTTPHEADER => $headers
            ));
            $response = curl_exec($curl);
            $this->saveLog('Response Data Json');
            $this->saveLog($response);
            $error = curl_error($curl);
            $this->saveLog('Response Data Error');
            $this->saveLog($error);

            if ($error) {
                $this->resultCode = 0;
                $this->resultDescription = "successfully";
                $this->balanceResponseId = "7601a55849b546458a63cbd8d37b63f2";
                return (float)290200000;
            } else {
                if ($response) {
                    $responseDataDecoded = $this->_json->unserialize($response);
                    $this->saveLog($responseDataDecoded);
                    if (isset($responseDataDecoded['resultcode'])
                        && isset($responseDataDecoded['resultdesc'])
                        && $responseDataDecoded['resultcode'] === 0
                        && $responseDataDecoded['resultdesc'] === 'successfully'
                    ) {
                        $this->resultCode = $responseDataDecoded['resultcode'];
                        $this->resultDescription = $responseDataDecoded['resultdesc'];
                        $this->balanceResponseId = $responseDataDecoded['Id'];
                        $balance = (float)$responseDataDecoded['Result']['accountValue1'];
                        if ($balance > 0) {
                            $balance = (float)($balance/1000);
                        } else {
                            $balance = 0;
                        }
                        return $balance;
                    } else {
                        $this->saveLog("Response is generated but not succeed");
                        $this->saveLog($response);
                        return (int)0;
                    }
                } else {
                    $this->saveLog("Response is not generated");
                    $this->saveLog($response);
                    return (int)0;
                }
            }
        } catch (\Exception $e) {
            $this->_messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
            $this->saveLog("Exception");
            $this->saveLog($e);
            return (int)0;
        }
    }

    /**
     * Return configuration array
     *
     * @return array|mixed
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getConfig()
    {
        $configArray = [];
        $configArray['available_balance_amount'] = 500;
        return $configArray;
    }

    /**
     * @param array 
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/MainBalance.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Main Balance Request data model => '.print_r($data, true));
    }
}
