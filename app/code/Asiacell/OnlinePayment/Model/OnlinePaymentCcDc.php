<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Model;

use Magento\Sales\Api\Data\TransactionInterface;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * class OnlinePaymentCcDc
 */
class OnlinePaymentCcDc extends \Magento\Payment\Model\Method\AbstractMethod
{

    public const ONLINE_PAYMENT_CC_DC_CODE = 'online_payment_cc_dc';

    /**
     * @var string
     */
    protected $_code = self::ONLINE_PAYMENT_CC_DC_CODE;

    /**
     *
     * @var \Magento\Framework\UrlInterface 
     */
    protected $_urlBuilder;
    
    /**
     * @var \Magento\Checkout\Model\Session $checkoutSession
     */
    protected $checkoutSession;

    /**
     * @var \Asiacell\GeneralConfig\Helper\GeneralConfig
     */
    protected $_generalConfigHelper;

    protected $_supportedCurrencyCodes = array (
        'AFN', 'ALL', 'DZD', 'ARS', 'AUD', 'AZN', 'BSD', 'BDT', 'BBD',
        'BZD', 'BMD', 'BOB', 'BWP', 'BRL', 'GBP', 'BND', 'BGN', 'CAD',
        'CLP', 'CNY', 'COP', 'CRC', 'HRK', 'CZK', 'DKK', 'DOP', 'XCD',
        'EGP', 'EUR', 'FJD', 'GTQ', 'HKD', 'HNL', 'HUF', 'INR', 'IDR',
        'ILS', 'JMD', 'JPY', 'KZT', 'KES', 'KWD', 'LAK', 'MMK', 'LBP', 
        'LRD', 'MOP', 'MYR', 'MVR', 'MRO', 'MUR', 'MXN', 'MAD', 'NPR', 
        'TWD', 'NZD', 'NIO', 'NOK', 'PKR', 'PGK', 'PEN', 'PHP', 'PLN', 
        'QAR', 'RON', 'RUB', 'WST', 'SAR', 'SCR', 'SGF', 'SBD', 'ZAR', 
        'KRW', 'LKR', 'SEK', 'CHF', 'SYP', 'THB', 'TOP', 'TTD', 'TRY', 
        'UAH', 'AED', 'USD', 'VUV', 'VND', 'XOF', 'YER', 'IQD'
    );

    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @param \Magento\Framework\Model\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory
     * @param \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory
     * @param \Magento\Payment\Helper\Data $paymentData
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Payment\Model\Method\Logger $logger
     * @param \Asiacell\OnlinePayment\OnlinePaymentCcDc $onlinePaymentCcDcHelper
     * @param \Magento\Framework\UrlInterface $urlBuilder
     * @param \Magento\Framework\Model\ResourceModel\AbstractResource $resource
     * @param \Magento\Framework\Data\Collection\AbstractDb $resourceCollection
     * @param \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param Json $json
     * @param array $data
     */
      public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory,
        \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory,
        \Magento\Payment\Helper\Data $paymentData,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Payment\Model\Method\Logger $logger,
        \Asiacell\OnlinePayment\Helper\OnlinePaymentCcDc $onlinePaymentCcDcHelper,
        \Magento\Sales\Model\Order\Email\Sender\OrderSender $orderSender,
        \Magento\Framework\HTTP\ZendClientFactory $httpClientFactory,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Directory\Model\CountryFactory $countryFactory,
        \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        Json $json
    ) {
        $this->helper = $onlinePaymentCcDcHelper;
        $this->orderSender = $orderSender;
        $this->httpClientFactory = $httpClientFactory;
        $this->checkoutSession = $checkoutSession;
        $this->_countryFactory = $countryFactory;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_json = $json;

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
        return $this->helper->getUrl($this->getConfigData('redirect_url'));
    }

    /**
     * Get return URL
     *
     * @return URL
     */
    public function getReturnUrl() {
        return $this->helper->getUrl($this->getConfigData('return_url'));
    }

    /**
     * Get cancel URL
     *
     * @return URL
     */
    public function getCancelUrl() {
        return $this->helper->getUrl($this->getConfigData('cancel_url'));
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
    public function postProcessing(\Magento\Sales\Model\Order $order,\Magento\Framework\DataObject $payment, $response)
    {
        $payment->setTransactionId($response['orderId']);
        $payment->setTransactionAdditionalInfo('online_payment_cc_dc_order_ref_num', $response['orderId']);
        $payment->setAdditionalInformation('online_payment_cc_dc_status', 'approved');
        $payment->addTransaction(TransactionInterface::TYPE_ORDER);
        $payment->setIsTransactionClosed(0);
        $payment->place();
        $order->setStatus('processing');
        $order->save();
        $this->saveLog($order->getData());
    }

    /**
     * prepare checkout requests
     * 
     * @return array
     */
    public function buildCheckoutRequest()
    {
        $order = $this->checkoutSession->getLastRealOrder();
        $isThereOtherVendor = false;
        $otherVendorItemPrice = 0;
        $isTelecomProduct = false;
        $isReservation = false;
        $simFullPrice = 0;
        foreach ($order->getAllVisibleItems() as $orderItem) {
            $isOtherVendor = $this->_generalConfigHelper->isOtherVendor($orderItem);
            if ($isOtherVendor) {
                $isThereOtherVendor = true;
                $qty = 1;
                if($orderItem->getQtyOrdered() != "" && $orderItem->getQtyOrdered() >= 0){ 
                    $qty = $orderItem->getQtyOrdered();
                }
                $unit_price = $orderItem->getPrice();
                $otherVendorItemPrice += $unit_price*(int)$qty;
            }

            $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
            $validatePostData = $this->_generalConfigHelper->validatePostData($additionalOptions);
            if ($validatePostData) {
                $isTelecomProduct = true;
                if (isset($additionalOptions['selected_number_reserve']) && trim($additionalOptions['selected_number_reserve']['value']) != '') {
                    $isReservation = true;
                    $simFullPrice = $additionalOptions['selected_number_full_price']['value'];
                }
            }
        }

        if ($isThereOtherVendor) {
            $onlinePaymentAmount = ($order->getGrandTotal() - $otherVendorItemPrice - $order->getShippingAmount());
        } else {
            $onlinePaymentAmount = ($order->getGrandTotal() - $order->getShippingAmount());
        }

        if ($isTelecomProduct) {
            if ($isReservation) {
                $onlinePaymentAmount = $onlinePaymentAmount - $simFullPrice;
            }
        }


        $currencyId = '';
        if ($order->getOrderCurrencyCode() === 'IQD') {
            $currencyId = 368;
        } else {
            $currencyId = 368;
        }

        $billing_address = $order->getBillingAddress();
        $onlinePaymentCcDc = array();
        $onlinePaymentCcDc["amount"]                = $order->getGrandTotal()*1000;
        $onlinePaymentCcDc["online_payment_amount"] = $onlinePaymentAmount*1000;
        $onlinePaymentCcDc["order_id"]              = $this->checkoutSession->getLastRealOrderId();
        $onlinePaymentCcDc['currency_id']           = $currencyId;
        $onlinePaymentCcDc['language']              = $this->_generalConfigHelper->getLanguageCode();
        $onlinePaymentCcDc['msisdn']                = $this->_generalConfigHelper->getCustomerNumber();
        $onlinePaymentCcDc["billing_name"]          = $billing_address->getFirstName()." ".$billing_address->getLastname();
        $onlinePaymentCcDc['billing_address']       = implode('', $billing_address->getStreet());
        $onlinePaymentCcDc["billing_city"]          = $billing_address->getCity();
        $onlinePaymentCcDc["billing_state"]         = $billing_address->getRegion();
        $onlinePaymentCcDc["billing_zip"]           = $billing_address->getPostcode();
        $onlinePaymentCcDc["billing_country"]       = $this->_countryFactory->create()->loadByCode($billing_address->getCountryId())->getName();
        $onlinePaymentCcDc['billing_tel']           = $billing_address->getTelephone();

        $shippingAddress = $order->getShippingAddress();
        if (!$shippingAddress) {
            $shippingAddress = $order->getBillingAddress();
        }
        $onlinePaymentCcDc['delivery_name']    = $shippingAddress->getFirstname() . ' ' . $shippingAddress->getLastname();
        $onlinePaymentCcDc['delivery_address'] = implode('', $shippingAddress->getStreet());
        $onlinePaymentCcDc['delivery_city']    = $shippingAddress->getCity();
        $onlinePaymentCcDc['delivery_state']   = $shippingAddress->getRegion();
        $onlinePaymentCcDc['delivery_zip']     =   $shippingAddress->getPostcode();
        $onlinePaymentCcDc['delivery_country'] = $shippingAddress->getCountryId();
        $onlinePaymentCcDc["delivery_country"] = $this->_countryFactory->create()->loadByCode($shippingAddress->getCountryId())->getName();
        $onlinePaymentCcDc['delivery_tel']     = $shippingAddress->getTelephone();

        $this->saveLog("Online Payment Model Data");
        $this->saveLog($onlinePaymentCcDc);
        return $onlinePaymentCcDc;     
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['selected_number']) && trim($data['selected_number']['value']) !== '')
            && (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Check whether method is available
     *
     * @param  \Magento\Quote\Api\Data\CartInterface|\Magento\Quote\Model\Quote|null $quote
     * @return bool
     */
    public function isAvailable(\Magento\Quote\Api\Data\CartInterface $quote = null)
    {
        $isCustomerSelected = false;
        $isThereOtherVendor = false;
        $shippingMethod = '';
        $isAvailable = $this->helper->getConfigValue(\Asiacell\OnlinePayment\Helper\OnlinePaymentCcDc::ONLINE_PAYMENT_ACTIVE);
        if ($isAvailable) {
            if ($quote) {
                $shippingMethod = $quote->getShippingAddress()->getShippingMethod();
                if ($quote->getItemsCount() > 0) {
                    $quoteItems = $quote->getAllItems();
                    foreach ($quoteItems as $quoteItem) {
                        if ($quoteItem->getIsVirtual()) {
                            return false;
                        }
                        $isOtherVendor = $this->_generalConfigHelper->isOtherVendor($quoteItem);
                        if ($isOtherVendor) {
                            $isThereOtherVendor = true;
                        }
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
                                        if (isset($additionalOptions['sim_payment_option_type']) && $additionalOptions['sim_payment_option_type']['value'] != '1') {
                                            $isAvailable = false;
                                        } else {
                                            $isCustomerSelected = true;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        if ($isCustomerSelected && $isThereOtherVendor) {
            $isAvailable = true;
        } elseif ($isThereOtherVendor) {
            $isAvailable = false;
        }

        if ($shippingMethod == 'storepickup_storepickup') {
            $isAvailable = false;
        }

        return $isAvailable;
    }

    /**
     * @param array 
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OnlinePaymentModel.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Request data model => '.json_encode($data));
    }
}
