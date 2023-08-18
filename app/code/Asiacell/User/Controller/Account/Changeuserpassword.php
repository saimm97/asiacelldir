<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\User\Controller\Account;

use Magento\Framework\Event\ObserverInterface;

class Changeuserpassword extends \Magento\Framework\App\Action\Action
{
protected $_pageFactory;
protected $_customerRepositoryInterface;
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Customer\Model\ResourceModel\CustomerRepository $customerRepository,
        \Magento\Framework\Encryption\Encryptor $encryptor,
        \Magento\Framework\ObjectManagerInterface $objectManager,
        \Magento\Framework\Message\ManagerInterface $messageManager,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        \Magento\Customer\Model\CustomerRegistry $customerRegistry,
    \Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface,
    \Magento\Customer\Model\CustomerFactory $customerFactory)
    {
        $this->_pageFactory = $pageFactory;
        $this->customerRepository = $customerRepository;
        $this->encryptor = $encryptor;
        $this->objectManager = $objectManager;
        $this->_messageManager = $messageManager;
        $this->customerRegistry = $customerRegistry;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
    $this->_customerFactory = $customerFactory;
        return parent::__construct($context);
    }
 
    public function execute()
    {
        $customerId = $this->getRequest()->getPost('editfieldpasswordid');
        $currentpassword = $this->getRequest()->getPost('currentpassword');
        $password = $this->getRequest()->getPost('newpassword');
        $emailregister=$this->getRequest()->getPost('emailregister');  
        $customer = $this->customerRepository->getById($customerId);
        if (!$emailregister) { 
            $customer = $this->_customerFactory->create()->load($customerId)->getDataModel();
            $customer->setCustomAttribute('password_change', 1);
            $this->_customerRepositoryInterface->save($customer); 
            
        } 
        $customerSecure = $this->customerRegistry->retrieveSecureData($customer->getId());
        $oldPasswordHash = $customerSecure->getPasswordHash();
        // $currentPasswordHash = $this->encryptor->getHash($currentpassword, true);
        try{
            if($this->encryptor->validateHash($currentpassword, $oldPasswordHash)){ 
                $customerSecure->setPasswordHash($this->encryptor->getHash($password, true));
                if($this->customerRepository->save($customer, $this->encryptor->getHash($password, true)))
                {
                    echo "success";
                }
                else
                {
                    echo "Failed";
                }
            }else{
                $msg = $this->_messageManager->addWarning(__("Your current password doesn't match"));
                return $msg;
            }
        }catch(\Exception $e){
            echo 'Error::'.$e->getMessage();
        }

        

    }
    private function getCurrentPasswordHash($customerId){
        $resource = $this->objectManager->get('Magento\Framework\App\ResourceConnection');
        $connection = $resource->getConnection();
        $sql = "Select password_hash from customer_entity WHERE entity_id = ".$customerId;
        $hash = $connection->fetchOne($sql);
        return $hash;
    }
}