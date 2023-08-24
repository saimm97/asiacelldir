<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SSOLogin\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Integration\Model\Oauth\TokenFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\CustomerFactory;
use Asiacell\SSOLogin\Helper\Data as SSODataHelper;

/**
 * Auto login controller
 */
class Index extends \Magento\Framework\App\Action\Action
{
    /**
     * @var PageFactory
     */
    protected $_resultPageFactory;

    /**
     * @var CustomerCollectionFactory
     */
    protected $_customerCollectionFactory;

    /**
     * @var Customer
     */
    protected $_customer;

    /**
     * @var CustomerSession
     */
    protected $_customerSession;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManagerInterface;

    /**
     * @var TokenFactory
     */
    protected $_tokenFactory;

    /**
     * @var RedirectFactory
     */
    protected $_resultRedirectFactory;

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
     * @var SSODataHelper
     */
    protected $_ssoDataHelper;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param CustomerCollectionFactory $customerCollectionFactory
     * @param Customer $customer
     * @param CustomerSession $customerSession
     * @param StoreManagerInterface $storeManagerInterface
     * @param TokenFactory $tokenFactory
     * @param RedirectFactory $resultRedirectFactory
     * @param CustomerInterfaceFactory $customerInterfaceFactory
     * @param EncryptorInterface $encryptorInterface
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param CustomerFactory $customerFactory
     * @param SSODataHelper $ssoDataHelper
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        CustomerCollectionFactory $customerCollectionFactory,
        Customer $customer,
        CustomerSession $customerSession,
        StoreManagerInterface $storeManagerInterface,
        TokenFactory $tokenFactory,
        RedirectFactory $resultRedirectFactory,
        CustomerInterfaceFactory $customerInterfaceFactory,
        EncryptorInterface $encryptorInterface,
        CustomerRepositoryInterface $customerRepositoryInterface,
        CustomerFactory $customerFactory,
        SSODataHelper $ssoDataHelper
    ) {
        $this->_resultPageFactory = $resultPageFactory;
        $this->_customerCollectionFactory = $customerCollectionFactory;
        $this->_customer = $customer;
        $this->_customerSession = $customerSession;
        $this->_storeManagerInterface = $storeManagerInterface;
        $this->_tokenFactory = $tokenFactory;
        $this->_resultRedirectFactory = $resultRedirectFactory;
        $this->_customerInterfaceFactory = $customerInterfaceFactory;
        $this->_encryptorInterface = $encryptorInterface;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->_customerFactory = $customerFactory;
        $this->_ssoDataHelper = $ssoDataHelper;
        parent::__construct($context);
    }

    /**
     * Auto login action
     *
     * @return Forward|Redirect
     */
    public function execute()
    {
        /* echo "<pre>";
        print_r(getallheaders());
        exit; */
        $websiteId = (int)$this->_storeManagerInterface->getWebsite()->getId();
        $storeId = (int)$this->_storeManagerInterface->getStore()->getId();
        $resultRedirect = $this->_resultRedirectFactory->create();
        $loginToken = '';
        $customerId = '';

        $params = $this->getRequest()->getParams();
        try {
            if (!empty($params)) {
                if (isset($params['autoLoginToken']) && $params['autoLoginToken'] !== '') {
                    if (isset($params['customerId']) && $params['customerId'] !== '') {
                        $customerAccessToken = $params['autoLoginToken'];
                        $customerVerifyId = '';
                        if (substr($params['customerId'], -1) == '/') {
                            $customerVerifyId = (int)substr($params['customerId'], 0, -1);
                        } else {
                            $customerVerifyId = (int)$params['customerId'];
                        }
                        $customerTokenFactory = $this->_tokenFactory->create();
                        $tokenData = $customerTokenFactory->loadByToken($customerAccessToken);
                        if (!$tokenData->getId()) {
                            throw new \Exception("Unauthorized user.");
                        } else {
                            if ((int)$tokenData->getCustomerId() !== $customerVerifyId) {
                                throw new \Exception("Unauthorized user.");
                            } else {
                                $customerVerified = $this->_customerRepositoryInterface->getById($customerVerifyId);
                                $this->_customerSession->setCustomerDataAsLoggedIn($customerVerified);
                                return $resultRedirect->setPath('/');
                            }
                        }
                    } else {
                        throw new \Exception("Unauthorized user.");
                    }
                } else {
                    throw new \Exception("Unauthorized user.");
                }
            }

            $_SERVER['HTTP_MSISDN'] = 9638991503;
            if (isset($_SERVER['HTTP_MSISDN']) && $_SERVER['HTTP_MSISDN'] !== '') {
                $mobile = $_SERVER['HTTP_MSISDN'];
                $collection = $this->_customerCollectionFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobile)->load()->getFirstItem();
                $collectionData = $collection->getData();
                if (!empty($collectionData)) {
                    $customerId = $collectionData['entity_id'];
                    $loginToken = $this->generateAutoLoginToken($customerId, $websiteId);
                } else {
                    $customer = $this->_customerInterfaceFactory->create();
                    $customer->setWebsiteId($websiteId);
                    $email = 'autologin'.$mobile.'@asiacell.com';
                    $customer->setEmail($email);
                    $customer->setFirstname("Asiacell Firstname");
                    $customer->setLastname("Asiacell Lastname");
                    $customer->setCustomAttribute('mobile_number', $mobile);
                    $hashedPassword = $this->_encryptorInterface->getHash((string)$mobile, true);
                    $this->_customerRepositoryInterface->save($customer, $hashedPassword);
                    $customer = $this->_customerFactory->create();
                    $customer->setWebsiteId($websiteId)->loadByEmail($email);
                    $customerId = $customer->getId();
                    $loginToken = $this->generateAutoLoginToken($customer->getId(), $websiteId);
                }
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $resultRedirect->setPath('/');
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__($e->getMessage()));
            return $resultRedirect->setPath('/');
        }
        $redirectPath = 'autologin?autoLoginToken='.$loginToken.'&customerId='.$customerId;
        $url = $this->_ssoDataHelper->getUrl($redirectPath);
        $secureURL = '';
        if (preg_replace("/^http:/i", "https:", $url)) {
            $secureURL = preg_replace("/^http:/i", "https:", $url);
        } else {
            $secureURL = $url;
        }
        $secureURL = $url;
        return $resultRedirect->setPath($secureURL);
    }

    /**
     * Make customer auto login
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
}
