<?php

namespace Asiacell\User\Controller\Index;

use Magento\Customer\Api\AccountManagementInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;

class Authenticate extends \Magento\Framework\App\Action\Action
{
    protected $_storemanager;
    protected $resultFactory;
     protected $accountManagementInterface;
         /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;
    private $logger;
    protected $_customerSession;
    protected $customer;
        /**
     * @var CustomerRepositoryInterface
     */
    protected $customerRepository;
    public function __construct(
    \Magento\Framework\App\Action\Context $context,
    JsonFactory $resultJsonFactory,
    \Magento\Store\Model\StoreManagerInterface $storemanager,
     AccountManagementInterface $accountManagementInterface ,
     \Psr\Log\LoggerInterface $logger,
      CustomerRepositoryInterface $customerRepository,
      \Magento\Customer\Model\Session $customerSession,
      \Magento\Customer\Model\Customer $customer,
    \Magento\Framework\Controller\ResultFactory $resultFactory
    )
    {
        $this->_storemanager=$storemanager;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->accountManagementInterface = $accountManagementInterface;
        $this->resultFactory = $resultFactory;
        $this->logger = $logger;
        $this->customer = $customer;
        $this->customerRepository = $customerRepository;
        $this->_customerSession = $customerSession;
        parent::__construct($context);
    }
    public function execute()
    {
       /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
        $email=$this->getRequest()->getParam('emailId');
        $password=$this->getRequest()->getParam('pass');
        $customerFname = '';
        if (empty($email)  && empty($password) ) {
            $result=false; $message= __("Wrong Details");
            return $resultJson->setData(['customer' => $result,'message' => $message ]);
        }
        $customer = $this->getCustomerIdByEmail($email); 
        $customerId= $customer->getId();
        if ($customerId) {
            if ($this->isAccountConfirmed($customerId)== 'account_confirmation_required') {
                $message= __(" This account isn't confirmed. Verify and try again.");
                return $resultJson->setData(['customer' => false,'message' => $message ]);
            }else{
            try {
                 $Authenticate=$this->accountManagementInterface->authenticate($email, $password);
                if ( strtolower($Authenticate->getEmail())  == strtolower($email) ) {
                    $this->_customerSession->setCustomerAsLoggedIn($customer);
                    $result=true; $message= " ";
                    $customerFname = $customer->getFirstname();
                } else {
                    $result=false; $message= __("Wrong Password");
                }

            } catch (\Magento\Framework\Exception\InvalidEmailOrPasswordException $e) {

                $this->logger->debug($e->getMessage());
                 $result=false; $message= __("Wrong Password");
                return $resultJson->setData(['customer' => $result,'message' => $message ]);
            }
            }
           
        } 

      $resultJson->setData(['customer' => $result,'message' => $message,'cname'=>$customerFname ]);
        return $resultJson;
    }
        /**
     * @param string $email
     * @return int|null
     */
    public function getCustomerIdByEmail(string $email)
    {
        $customerId = null;
        try {
            $websiteId = (int)$this->_storemanager->getWebsite()->getId();
            $customer = $this->customer;
            if ($websiteId) {
                $customer->setWebsiteId($websiteId);
            }
            $customer->loadByEmail($email);
            $customerId = (int)$customer->getId();
        }catch (NoSuchEntityException $noSuchEntityException){
        }
        return $customer;
    }
    public function isAccountConfirmed($customerId)
    {
        return $this->accountManagementInterface->getConfirmationStatus($customerId);
    }
}