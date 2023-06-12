<?php
namespace Asiacell\Registration\Controller\Index;

use Magento\Framework\App\RequestInterface;

use Magento\Framework\View\Result\PageFactory;

class Index extends \Magento\Framework\App\Action\Action
{
    protected $_pageFactory;

    protected $request;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        PageFactory $pageFactory,
        RequestInterface $request
    ) {
        $this->_pageFactory = $pageFactory;
        $this->request = $request;
        return parent::__construct($context);
    }
    public function execute()
    {
        return $this->_pageFactory->create();
    }
}
