<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
declare(strict_types=1);

namespace Asiacell\SSOLogin\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory;
use Magento\Customer\Model\CustomerFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\RedirectFactory;

/**
 * Save sso customer details
 */
class Savecustomer extends Action
{
    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    /**
     * @var Customer
     */
    protected $_customer;

    /**
     * @var CollectionFactory
     */
    protected $_customerFactory;

    /**
     * @var CustomerFactory
     */
    protected $_customerModelFactory;

    /**
     * @var Session
     */
    protected $_customerSession;

    /**
     * @var RedirectFactory
     */
    protected $_resultRedirectFactory;

    /**
     * View constructor.
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param JsonFactory $resultJsonFactory
     * @param StoreManagerInterface $storeManager
     * @param Customer $customer
     * @param CollectionFactory $customerFactory
     * @param CustomerFactory $customerModelFactory
     * @param Session $customerSession
     * @param RedirectFactory $resultRedirectFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        StoreManagerInterface $storeManager,
        Customer $customer,
        CollectionFactory $customerFactory,
        CustomerFactory $customerModelFactory,
        Session $customerSession,
        RedirectFactory $resultRedirectFactory,
    ) {
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->_storeManager = $storeManager;
        $this->_customer = $customer;
        $this->_customerFactory = $customerFactory;
        $this->_customerModelFactory = $customerModelFactory;
        $this->_customerSession = $customerSession;
        $this->_resultRedirectFactory = $resultRedirectFactory;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
        $resultRedirect = $this->_resultRedirectFactory->create();
        $params = $this->getRequest()->getParams();
        try {
            $customerFirstName = $params['firstname'];
            $customerLastName = $params['lastname'];
            $customerEmail = $params['autologinemail'];
            if (isset($params['lang']) && $params['lang'] != '') {
                $argument['lang'] = $params['lang'];
            }
            if (isset($params['theme']) && $params['theme'] != '') {
                $argument['theme'] = $params['theme'];
            }
            $customerData = $this->_customerSession->getCustomer();
            $customerMobile = '';
            if ($customerData->getCustomAttribute('mobile_number')) {
                $customerMobile = $customerData->getCustomAttribute('mobile_number')->getValue();
            }
            $websiteId = (int)$this->_storeManager->getWebsite()->getId();

            $isCustomerAvailable = false;
            if (!empty($customerEmail)) {
                $customer = $this->_customer;
                if ($websiteId) {
                    $customer->setWebsiteId($websiteId);
                }

                $customer->loadByEmail($customerEmail);
                if ($customer->getId()) {
                    $isCustomerAvailable = true;
                } else {
                    $isCustomerAvailable = false;
                }
            }

            if (!empty($customerMobile) ) {
                $collection = $this->_customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $customerMobile)->load()->getFirstItem(); 
                $coll = $collection->getData();
                if (!empty($coll) && count($coll)) {
                    $updatedCustomer = $this->_customerModelFactory->create()->setWebsiteId($websiteId)->loadByEmail($coll['email']);
                    $updatedCustomer->setFirstname($customerFirstName);
                    $updatedCustomer->setLastname($customerLastName);
                    if (!$isCustomerAvailable) {
                        if ($customerEmail != '' && $coll['email'] != $customerEmail) {
                            $updatedCustomer->setEmail($customerEmail);
                        }
                    }
                    $customerDataModel = $updatedCustomer->getDataModel();
                    $updatedCustomer->updateData($customerDataModel);
                    $updatedCustomer->save();
                }
            }
            return $resultRedirect->setPath('/', ['_query' => $argument]);
        } catch (Exception $e) {
            return $resultRedirect->setPath('/', ['_query' => $argument]);
        }
        return $resultJson;
    }
}
