<?php

namespace Asiacell\User\Controller\Index;
 use Magento\Customer\Api\AccountManagementInterface;
 use Magento\Framework\Controller\Result\JsonFactory;

class Authenticate extends \Magento\Framework\App\Action\Action
{
    public $storemanager;
    protected $resultFactory;
     protected $accountManagementInterface;
         /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;
    private $logger;
    public function __construct(
    \Magento\Framework\App\Action\Context $context,
    JsonFactory $resultJsonFactory,
    \Magento\Store\Model\StoreManagerInterface $storemanager,
     AccountManagementInterface $accountManagementInterface ,
     \Psr\Log\LoggerInterface $logger,
    \Magento\Framework\Controller\ResultFactory $resultFactory
    )
    {
        $this->_storemanager=$storemanager;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->accountManagementInterface = $accountManagementInterface;
        $this->resultFactory = $resultFactory;
        $this->logger = $logger;
        parent::__construct($context);
    }
    public function execute()
    {
       /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
        $email=$this->getRequest()->getParam('emailId');
        $password=$this->getRequest()->getParam('pass');
        if (empty($email)  && empty($password) ) {
            $result=false; $message= __("Wrong Details");
            return $resultJson->setData(['customer' => $result,'message' => $message ]);
        }

    try {
         $Authenticate=$this->accountManagementInterface->authenticate($email, $password);
        if ( strtolower($Authenticate->getEmail())  == strtolower($email) ) {
            $result=true; $message= " ";
        } else {
            $result=false; $message= __("Wrong Password");
        }

    } catch (\Magento\Framework\Exception\InvalidEmailOrPasswordException $e) {
        //echo get_class($e);
        //echo 'Message: ' .$e->getMessage(); exit();
        $this->logger->debug($e->getMessage());
         $result=false; $message= __("Wrong Password");
        return $resultJson->setData(['customer' => $result,'message' => $message ]);
    }
      $resultJson->setData(['customer' => $result,'message' => $message ]);
        return $resultJson;
    }
}
