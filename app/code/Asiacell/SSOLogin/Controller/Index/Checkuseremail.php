<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SSOLogin\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Customer\Model\Customer;

/**
 * Validate the sso customer email
 */
class Checkuseremail extends Action
{
    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;
 
    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;
 
    /**
     * @var Customer
     */
    protected $_customer;

    /**
     * View constructor.
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param StoreManagerInterface $storeManager
     * @param Customer $customer
     */
    public function __construct(Context $context, 
        JsonFactory $resultJsonFactory,  
        StoreManagerInterface $storeManager,
        Customer $customer
    ) {
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->_storeManager = $storeManager;
        $this->_customer = $customer;
        parent::__construct($context);
    }
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
        $newEmail = $this->getRequest()->getParam('newemail');
        
        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $websiteId = (int)$this->_storeManager->getWebsite()->getId();
            $customer = $this->_customer;
            if ($websiteId) {
                $customer->setWebsiteId($websiteId);
            }
            $customer->loadByEmail($newEmail);
            if ($customer->getId()) {
                $result=true;
                $message= __("Customer already registered with email");
                $newCustomer="false";
            }else{
                $result=false;
                $message= __("Customer not registered with email");
                $newCustomer="true";
            }
            $resultJson->setData(['customer' => $result,'message' => $message ,'newcustomer' => $newCustomer]);
        }
        return $resultJson;
    }
}
