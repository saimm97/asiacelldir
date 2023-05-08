<?php

namespace Webkul\Otp\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;

class Index extends Action
{
    protected $resultPageFactory;

    public function __construct(
        Context $context,
        PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Webkul_Otp::List'); // ui component grid name
        $resultPage->getConfig()->getTitle()->prepend((__('OTP List')));
        return $resultPage;
    }

    protected function _isAllowed()
    {
        return true;
    }
}
