<?php

namespace Asiacell\User\Controller\Index;

class CustomerSetting extends \Magento\Framework\App\Action\Action
{
	
	protected $_pageFactory;
	protected $_customer;
	protected $_session;
	protected $customerRepositoryInterface;

	public function __construct(
		\Magento\Framework\App\Action\Context $context,
		\Magento\Customer\Model\Customer $customer,
		\Magento\Customer\Model\Session $session,
		\Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface,
		\Magento\Framework\View\Result\PageFactory $pageFactory)
	{
		$this->_customer = $customer;
		$this->_session = $session;
		$this->customerRepositoryInterface = $customerRepositoryInterface;
		$this->_pageFactory = $pageFactory;
		return parent::__construct($context);
	}

	public function execute()
	{
		$sms = $this->getRequest()->getPost('sms');
		$email = $this->getRequest()->getPost('email');
		$pushNotification = $this->getRequest()->getPost('pushNotification');
		$webpush = $this->getRequest()->getPost('webpush');
		$weekly_newsletter=$this->getRequest()->getPost('weekly_newsletter');
		$whatsapp=$this->getRequest()->getPost('whatsapp');
		$customerId = $this->_session->getCustomerId();

		try {
			$customer = $this->_customer->load($customerId)->getDataModel();
			$customer = $customer->setCustomAttribute('is_sms',$sms)
							 ->setCustomAttribute('is_send_email', $email)
							 ->setCustomAttribute('push_notification', $pushNotification)
							 ->setCustomAttribute('weekly_newsletter', $weekly_newsletter)
							 ->setCustomAttribute('whatsapp', $whatsapp)
							 ->setCustomAttribute('web_push', $webpush);


			if($this->customerRepositoryInterface->save($customer)){
				//echo 'success';
				$result = ['error' => false,'success' => true,'message'=>__('Successfully your status changed')];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
			}else{
				//echo 'failed';
				$result = ['error' => true,'success' => false,'message'=>__('Your Status not changed')];
                $this->getResponse()->setBody(json_encode($result))->sendResponse();
			}
		} catch (Exception $e) {

			echo $e->getMessage();			
		}
	}
}