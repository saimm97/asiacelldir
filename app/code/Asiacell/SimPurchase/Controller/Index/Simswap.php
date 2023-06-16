<?php
namespace Asiacell\SimPurchase\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;

class Simswap extends \Magento\Framework\App\Action\Action
{
    protected $resultPageFactory;

    protected $urlInterface;

    public function __construct(
        Context $context,
        PageFactory $resultPageFactory
    ) {
        $this->resultPageFactory = $resultPageFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        $requestData = $this->getRequest()->getParams();
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(__('Sim Swap'));

        return $resultPage;
    }
}
