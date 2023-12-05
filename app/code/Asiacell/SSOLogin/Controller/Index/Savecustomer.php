<?php
/**
 * Copyright ©  All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Asiacell\SSOLogin\Controller\Index;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Customer\Model\CustomerFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

class Savecustomer extends Action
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
    protected $_customerRepositoryInterface;
    protected $resourceConnection;
    protected $timezoneInterface;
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
        \Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface,
        \Magento\Customer\Model\Customer $customer,
        \Magento\Customer\Model\Session $customerSession,
        CustomerFactory $customerModelFactory,
        ResourceConnection $resourceConnection,
        TimezoneInterface $timezoneInterface)
    {

        $this->_resultPageFactory = $resultPageFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->customerAccountManagement = $customerAccountManagement;
        $this->storeManager = $storeManager;
        $this->customer = $customer;
        $this->_customerSession = $customerSession;
        $this->customerModelFactory = $customerModelFactory;
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->customerFactory = $customerFactory;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->resourceConnection = $resourceConnection;
        $this->timezoneInterface = $timezoneInterface;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
      try {
        $customerMobile=$this->getRequest()->getParam('mobile');
        $customerFirstName=$this->getRequest()->getParam('customerfirstname');
        $customerLastName=$this->getRequest()->getParam('customerlastname');
        $customerEmail=$this->getRequest()->getParam('customeremail');
        $websiteId = (int)$this->storeManager->getWebsite()->getId();
         if (!empty($customerEmail)) {
            $isCustomerEmailNotExists = $this->customerAccountManagement->isEmailAvailable($customerEmail, $websiteId);
              if ($isCustomerEmailNotExists) { 
                    $result=false;         
                }else{
                    $result=true;
                $resultJson->setData(['customer' => $result,'customerdetails' => 'unsaved','message'=>'customer details not saved']);
                return $resultJson;    
                } 
            }
        if (!empty($customerMobile) ) {
            $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $customerMobile)->load()->getFirstItem(); 
            $coll=$collection->getData();
            if (!empty($coll) && count($coll)) {
               //echo "<pre>"; print_r($coll); exit();
                    $updatedCustomer = $this->customerModelFactory->create()->setWebsiteId($websiteId)->loadByEmail($coll['email']);
                    $firstname=$updatedCustomer->getFirstname();
                    $updatedCustomer->setFirstname($customerFirstName); 
                    $updatedCustomer->setLastname($customerLastName);
                    if (!empty($customerEmail) && $coll['email'] == $customerEmail) {
                        $updatedCustomer->setEmail($customerEmail);
                    }
                    $customerDataModel = $updatedCustomer->getDataModel();
                    $updatedCustomer->updateData($customerDataModel);
                    $updatedCustomer->save();
            $resultJson->setData(['customer' => false,'customerdetails' => 'saved','message'=>'customer details saved']);        
            }
        }
          
      } catch (Exception $e) {
          $resultJson->setData(['customer' => true,'customerdetails' => 'unsaved','message'=>$e->getMessage()]);  
      }
      //return $resultJson;
    }
}

