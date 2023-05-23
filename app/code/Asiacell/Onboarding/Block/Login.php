<?php
 
namespace Asiacell\Onboarding\Block;
 
use Magento\Framework\View\Element\Template;
use Magento\Backend\Block\Template\Context;
 
class Login extends Template
{
    private $httpContext;
    private $customerSession;

    public function __construct(
        Context $context,
        \Magento\Framework\App\Http\Context $httpContext,
        \Magento\Customer\Model\Session $customerSession,
        array $data = []
    )
    {
        $this->httpContext = $httpContext;
        $this->customerSession = $customerSession;
        parent::__construct($context, $data);
    }

    public function isLoggedIn()
    {
        $isLoggedIn = $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
        return $isLoggedIn;
    }

    public function isSessionLoggedIn()
    {
        if($this->customerSession->isLoggedIn()) {
           return true;
        } else {
            return false;
        }
    }

}
