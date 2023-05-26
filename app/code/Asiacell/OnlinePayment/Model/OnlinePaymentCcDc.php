<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Model;

use Magento\Sales\Api\Data\TransactionInterface;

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
    private $checkoutSession;

    /**
     * @var \Magento\Framework\Encryption\EncryptorInterface
     */
    protected $_encryptor;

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
     * 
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
     * @param \Magento\Framework\Encryption\EncryptorInterface $encryptor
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
        \Magento\Framework\Encryption\EncryptorInterface $encryptor
    ) {
        $this->helper = $onlinePaymentCcDcHelper;
        $this->orderSender = $orderSender;
        $this->httpClientFactory = $httpClientFactory;
        $this->checkoutSession = $checkoutSession;
        $this->_countryFactory = $countryFactory;
        $this->_encryptor = $encryptor;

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
        $env = $this->helper->getPaymentEnvironment();

        if ($env === 'production') {
            return $this->getConfigData('production_url');
        }elseif ($env === 'sandbox') {
            return $this->getConfigData('sandbox_url');
        }else{
            return $this->getConfigData('sandbox_url');
        }
    }

    /**
     * validate response
     * 
     * @return Boolean
     */
    public function validateResponse($returnParams) {
        $orderId = $this->checkoutSession->getLastRealOrder(); 
        if ($returnParams['orderNo'] == $orderId) {
            return true;
        }
        return true;
    }

    /**
     * Do post processing
     * 
     * @param $order, $payment, $response
     */
    public function postProcessing(\Magento\Sales\Model\Order $order,\Magento\Framework\DataObject $payment, $response) {
        
        $payment->setTransactionId($response['orderNo']);
        $payment->setTransactionAdditionalInfo('online_payment_cc_dc_id',$response['orderNo']);
        $payment->setAdditionalInformation('online_payment_cc_dc_status', 'approved');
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
        $order = $this->checkoutSession->getLastRealOrder();      
        $billing_address = $order->getBillingAddress();    

        //$objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        //$arStoreId = $objectManager->get('\Asiacell\AsiacellApi\Helper\Data')->getArStoreId();
        $paymentLang = 'EN';
        /* if ($order->getStoreId() == $arStoreId) {
            $paymentLang = 'AR';
        } */

        $onlinePaymentCcDc = array();
        $onlinePaymentCcDc['merchant_id'] = '';
        /* if ($this->getConfigData('account_type') == self::ACC_MONEY) {
            $onlinePaymentCcDc["service_provider"] = $this->getConfigData("service_provider");
        } */
        $onlinePaymentCcDc["txnid"]           = substr(hash('sha256', mt_rand() . microtime()), 0, 20);
        //$onlinePaymentCcDc["amount"]          = round($order->getBaseGrandTotal(), 2);
        $onlinePaymentCcDc["amount"]          = $order->getBaseGrandTotal();
        $onlinePaymentCcDc["order_id"]        = $this->checkoutSession->getLastRealOrderId();
        $onlinePaymentCcDc["billing_name"]    = $billing_address->getFirstName()." ".$billing_address->getLastname();
        $onlinePaymentCcDc['tid']             =  time() ;
        $onlinePaymentCcDc['currency']        =  $order->getOrderCurrencyCode() ;
        $onlinePaymentCcDc['language']        =  $paymentLang;
        $onlinePaymentCcDc['billing_address'] = implode('', $billing_address->getStreet());
        $onlinePaymentCcDc["billing_city"]    = $billing_address->getCity();
        $onlinePaymentCcDc["billing_state"]   = $billing_address->getRegion();
        $onlinePaymentCcDc["billing_zip"]     = $billing_address->getPostcode();
        $onlinePaymentCcDc["billing_country"] = $this->_countryFactory->create()->loadByCode($billing_address->getCountryId())->getName();
        $onlinePaymentCcDc["billing_email"]   = $order->getCustomerEmail();
        $onlinePaymentCcDc['billing_tel']     = $billing_address->getTelephone();
        $onlinePaymentCcDc["phone"]           = $billing_address->getTelephone();
        
        $shippingAddress              = $order->getShippingAddress();
        if ( $shippingAddress )
        $shippingData = $shippingAddress->getData();
        $onlinePaymentCcDc['delivery_name']    = $shippingAddress->getFirstname() . ' ' . $shippingAddress->getLastname();
        $onlinePaymentCcDc['delivery_address'] = implode('', $shippingAddress->getStreet());
        $onlinePaymentCcDc['delivery_city']    = $shippingAddress->getCity();
        $onlinePaymentCcDc['delivery_state']   = $shippingAddress->getRegion();
        $onlinePaymentCcDc['delivery_zip']     =   $shippingAddress->getPostcode();
        $onlinePaymentCcDc['delivery_country'] = $shippingAddress->getCountryId();
        $onlinePaymentCcDc["delivery_country"] = $this->_countryFactory->create()->loadByCode($shippingAddress->getCountryId())->getName();
        $onlinePaymentCcDc['delivery_tel']     = $shippingAddress->getTelephone();
        $onlinePaymentCcDc["cancel_url"]       = $this->getCancelUrl();
        $onlinePaymentCcDc["furl_url"]         = $this->getReturnUrl();
        $onlinePaymentCcDc["redirect_url"]     = $this->getReturnUrl();
         
        $merchant_data = '' ;
        foreach ($onlinePaymentCcDc as $key => $value){
            $merchant_data.=$key.'='.urlencode($value).'&';
        }

        //$_workingKey              =  $this->getConfigData("working_key");
        $_workingKey              =  '1234567890';
        $workingKey               =  $this->_encryptor->decrypt($_workingKey);
        $_accessCode              =  $this->getConfigData("access_code");
        $accessCode               =  $this->_encryptor->decrypt($_accessCode);
        $encrypted_data           =  $this->encrypt($merchant_data,$workingKey);    
        $onlinePaymentCcDc['encRequest']  =  $encrypted_data ;
        $onlinePaymentCcDc['access_code'] =  $accessCode ;
        //$this->saveLog($onlinePaymentCcDc);
        return $onlinePaymentCcDc;     
    }


    /**
     * @param array 
     */
    public function saveLog($data)
    {
        $writer = new \Zend\Log\Writer\Stream(BP . '/var/log/onlinePaymentCcDc.log');
        $logger = new \Zend\Log\Logger();
        $logger->addWriter($writer);
        $logger->info('Request data => '.json_encode($data));
    }

    /**
     * Encrypt plain text with a key
     * 
     * @param $plainText, $key
     * @return string(Encrypted text)
     */
    private function encrypt($plainText,$key)
    {
        $secretKey = $this->hextobin(md5($key));
        $initVector = pack("C*", 0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0x09, 0x0a, 0x0b, 0x0c, 0x0d, 0x0e, 0x0f);
        $openMode = @mcrypt_module_open(MCRYPT_RIJNDAEL_128, '','cbc', '');
        $blockSize = @mcrypt_get_block_size(MCRYPT_RIJNDAEL_128, 'cbc');
        $plainPad = $this->pkcs5_pad($plainText, $blockSize);
        if (@mcrypt_generic_init($openMode, $secretKey, $initVector) != -1) 
        {
            $encryptedText = @mcrypt_generic($openMode, $plainPad);
            @mcrypt_generic_deinit($openMode);
        } 
        return bin2hex($encryptedText);
    }

    /**
     * decrypt text with a key
     * 
     * @param $encryptedText, $key
     * @return string(plain text)
     */
    public function decrypt($encryptedText,$key)
    {
        $secretKey = $this->hextobin(md5($key));
        $initVector = pack("C*", 0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0x09, 0x0a, 0x0b, 0x0c, 0x0d, 0x0e, 0x0f);
        $encryptedText=$this->hextobin($encryptedText);
        $openMode = @mcrypt_module_open(MCRYPT_RIJNDAEL_128, '','cbc', '');
        @mcrypt_generic_init($openMode, $secretKey, $initVector);
        $decryptedText = mdecrypt_generic($openMode, $encryptedText);
        $decryptedText = rtrim($decryptedText, "\0");
        @mcrypt_generic_deinit($openMode);
        return $decryptedText;
    }

    /**
     * Padding Function
     * 
     * @param $plainText, $blockSize
     * @return string
     */
    private function pkcs5_pad ($plainText, $blockSize)
    {
        $pad = $blockSize - (strlen($plainText) % $blockSize);
        return $plainText . str_repeat(chr($pad), $pad);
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
