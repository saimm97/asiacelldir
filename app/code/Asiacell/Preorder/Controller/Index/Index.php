<?php
namespace Asiacell\Preorder\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\UrlInterface;
use Magento\Customer\Model\Session;

class Index extends \Magento\Framework\App\Action\Action
{
    protected $resultPageFactory;

    protected $urlInterface;

    protected $_customerSession;

    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        UrlInterface $url,
        Session $customerSession
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->urlInterface = $url;
        $this->_customerSession = $customerSession;
        parent::__construct($context);
    }

    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();          
        return $resultPage;
    }
}