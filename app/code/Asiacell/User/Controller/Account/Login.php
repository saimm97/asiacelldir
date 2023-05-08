<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

class Login extends Action
{   
    /**
     * @var AccountManagementInterface
     */
    private $customerAccountManagement;
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;
    /**
     * Data constructor.
     *
     * @param AccountManagementInterface $customerAccountManagement
     * @param StoreManagerInterface $storeManager
     */
    /**
     * @var PageFactory
     */
    protected $_resultPageFactory;
 
    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;
 
     /**
     * @var \Magento\Customer\Model\Customer
     */
    private $customer;
    protected $_customerSession;

    /**
     * View constructor.
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, 
        PageFactory $resultPageFactory, 
        JsonFactory $resultJsonFactory,  
        AccountManagementInterface $customerAccountManagement,
        StoreManagerInterface $storeManager,
         \Magento\Customer\Model\ResourceModel\Customer\CollectionFactory $customerFactory,
        \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        \Magento\Customer\Model\Customer $customer,
        \Magento\Customer\Model\Session $customerSession)
    {
 
        $this->_resultPageFactory = $resultPageFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->customerAccountManagement = $customerAccountManagement;
        $this->storeManager = $storeManager;
        $this->customer = $customer;
        $this->_customerSession = $customerSession; 
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->customerFactory = $customerFactory;
        parent::__construct($context);
    }
 
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
        $resultRedirect = $this->resultRedirectFactory->create();
        $websiteId = (int)$this->storeManager->getWebsite()->getId();
        $mobile=$this->getRequest()->getParam('mobile');
        $otp=$this->getRequest()->getParam('otp'); 
        if ($mobile && $otp) {
        $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobile)->load();
        $coll=$collection->getData(); 
            if ($coll) {
                $collection=$coll[0];
                $customer = $this->customer;
                if ($websiteId) {
                    $customer->setWebsiteId($websiteId);
                }
                 $customer->loadByEmail($collection['email']);
                 $customerOtp=$customer->getCustomerOtp();
                   if ($customerOtp == $otp) {
                    $this->_customerSession->setCustomerAsLoggedIn($customer);
                    $this->messageManager->addSuccess( __('Sucessfully LoggedIn ') );
                    $resultRedirect->setPath('customer/account');  

                   }else{
                    $this->messageManager->addError( __('Wrong Otp ') ); 
                    $resultRedirect->setPath('customer/account/login');
                   } 

                     
            }else{
                    $this->messageManager->addError( __('Please check with the Login Credentials ') ); 
                    $resultRedirect->setPath('customer/account/login');
               
            }
        }
        return $resultRedirect;
        

        
    }

}
