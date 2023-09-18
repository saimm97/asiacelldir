<?php

namespace Asiacell\Customcheckout\Controller\Index;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;

class BankEmail extends Action
{
    protected $customerSession;

    public function __construct(
        Context $context,
        CustomerSession $customerSession
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
    }

    public function execute()
    {
        $bankData = $this->getRequest()->getParam('bankData');
        if (!empty($bankData)) {
            $this->customerSession->setCustomData($bankData);
            $result = ['success' => true, 'result' => $this->customerSession->getCustomData()];
        } else {
            $result = ['error' => true, 'message' => 'Custom data is empty.'];
        }

        $this->getResponse()->representJson(json_encode($result));
    }
}
