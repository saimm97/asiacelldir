<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SSOLogin\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\CustomerFactory;
use Magento\Customer\Model\Customer;
use Magento\Integration\Model\Oauth\TokenFactory;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Magento\Framework\Url\DecoderInterface;
use Magento\Framework\Url\EncoderInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * SSOLogin Helper
 */
class Data extends AbstractHelper
{
    const X_API_KEY = 'sso_login_api/general/x_api_key';
    const IP_WHITELIST = 'sso_login_api/general/ip_whitelist';

    /**
     * @var CustomerCollectionFactory
     */
    protected $_customerCollectionFactory;

    /**
     * @var CustomerInterfaceFactory
     */
    protected $_customerInterfaceFactory;

    /**
     * @var EncryptorInterface
     */
    protected $_encryptorInterface;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var CustomerFactory
     */
    protected $_customerFactory;

    /**
     * @var Customer
     */
    protected $_customer;

    /**
     * @var TokenFactory
     */
    protected $_tokenFactory;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManagerInterface;

    /**
     * @var LoggerInterface
     */
    protected $_logger;

    /**
     * @var EncoderInterface
     */
    protected $_urlEncoder;

    /**
     * @var DecoderInterface
     */
    protected $_urlDecoder;

    /**
     * @param Context $context,
     * @param CustomerCollectionFactory $customerCollectionFactory
     * @param CustomerInterfaceFactory $customerInterfaceFactory
     * @param EncryptorInterface $encryptorInterface
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param CustomerFactory $customerFactory
     * @param Customer $customer
     * @param TokenFactory $tokenFactory
     * @param StoreManagerInterface $storeManagerInterface
     * @param LoggerInterface $logger
     * @param EncoderInterface $urlEncoder
     * @param DecoderInterface $urlDecoder
     */
    public function __construct(
        Context $context,
        CustomerCollectionFactory $customerCollectionFactory,
        CustomerInterfaceFactory $customerInterfaceFactory,
        EncryptorInterface $encryptorInterface,
        CustomerRepositoryInterface $customerRepositoryInterface,
        CustomerFactory $customerFactory,
        Customer $customer,
        TokenFactory $tokenFactory,
        StoreManagerInterface $storeManagerInterface,
        LoggerInterface $logger,
        EncoderInterface $urlEncoder,
        DecoderInterface $urlDecoder,
    ) {
        $this->_customerCollectionFactory = $customerCollectionFactory;
        $this->_customerInterfaceFactory = $customerInterfaceFactory;
        $this->_encryptorInterface = $encryptorInterface;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->_customerFactory = $customerFactory;
        $this->_customer = $customer;
        $this->_tokenFactory = $tokenFactory;
        $this->_storeManagerInterface = $storeManagerInterface;
        $this->_logger = $logger;
        $this->_urlEncoder = $urlEncoder;
        $this->_urlDecoder = $urlDecoder;
        parent::__construct($context);
    }

    /**
     * get URL
     *
     * @return URL
     */
    public function getUrl($route, $params = [])
    {
        return $this->_getUrl($route, $params);
    }

    /**
     * Generate the customer login token
     */
    public function generateTokenAndMakeAutoLogin($mobile)
    {
        $websiteId = $this->_storeManagerInterface->getWebsite()->getId();
        $customerLoginToken = '';
        try {
            $collection = $this->_customerCollectionFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobile)->load()->getFirstItem();
            $collectionData = $collection->getData();
            if (!empty($collectionData)) {
                $customerId = $collectionData['entity_id'];
                $token = $this->generateAutoLoginToken($customerId, $websiteId);
                /* $this->saveLog("Origin Token");
                $this->saveLog($token); */
                $encryptToken = $this->encryptCustomerLoginToken($token);
                /* $this->saveLog("After Encrypt Token");
                $this->saveLog($encryptToken); */
                return $encryptToken;
            } else {
                $customer = $this->_customerInterfaceFactory->create();
                $customer->setWebsiteId($websiteId);
                $email = 'autologin'.$mobile.'@asiacell.com';
                $customer->setEmail($email);
                $customer->setFirstname("Asiacell Firstname");
                $customer->setLastname("Asiacell Lastname");
                $customer->setCustomAttribute('mobile_number', $mobile);
                $customer->setCustomAttribute('country_code', 964);
                $hashedPassword = $this->_encryptorInterface->getHash((string)$mobile, true);
                $this->_customerRepositoryInterface->save($customer, $hashedPassword);
                $customer = $this->_customerFactory->create();
                $customer->setWebsiteId($websiteId)->loadByEmail($email);
                $customerId = $customer->getId();
                $token = $this->generateAutoLoginToken($customer->getId(), $websiteId);
                /* $this->saveLog("Origin Token");
                $this->saveLog($token); */
                $encryptToken = $this->encryptCustomerLoginToken($token);
                /* $this->saveLog("After Encrypt Token");
                $this->saveLog($encryptToken); */
                return $encryptToken;
            }
        } catch (\Exception $e) {
            $this->_logger->info($e->getMessage());
            return false;
        }
    }

    /**
     * generate token
     */
    public function generateAutoLoginToken($customerId, $websiteId)
    {
        $customer = $this->_customer;
        if ($websiteId) {
            $customer->setWebsiteId($websiteId);
        }
        $customer->load($customerId);
        $customerTokenFactory = $this->_tokenFactory->create();
        $customerLoginToken = $customerTokenFactory->createCustomerToken($customerId)->getToken();
        return $customerLoginToken;
    }

    /**
     * Encrypt token
     */
    public function encryptCustomerLoginToken($token)
    {
        $encryptToken = $this->_encryptorInterface->encrypt($token);
        $encodeToken = $this->_urlEncoder->encode($encryptToken);
        return $encodeToken;
    }

    /**
     * Decrypt token
     */
    public function decryptCustomerLoginToken($token)
    {
        $tokenDecode = $this->_urlDecoder->decode($token);
        $decryptToken = $this->_encryptorInterface->decrypt($tokenDecode);
        return $decryptToken;
    }

    /**
     * Return x-api key to verify request
     * 
     * @return string
     */
    public function getXApiKey()
    {
        $xapiKey = $this->scopeConfig->getValue(self::X_API_KEY, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $xapiKey;
    }

    /**
     * Return Whitelisted IP's
     * 
     * @return string
     */
    public function getWhitelistedIPs()
    {
        $ips = $this->scopeConfig->getValue(self::IP_WHITELIST, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        $ipList = str_replace(' ', '', $ips);
        $whitelistedIPs = (explode(",", $ipList));
        return $whitelistedIPs;
    }

    /**
     * Print Log
     * 
     * @return void|null
     */
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SSOLogin.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
}
