<?php 

namespace Asiacell\Preorder\Block;
use Magento\Framework\View\Element\Template;
use Magento\Framework\App\Http\Context as HttpContext;

class Customer extends Template
{
	/**
 	* @var  \Magento\Customer\Model\Session
 	*/
	public $customerSession;
	   /**
     * @var HttpContext
     */
    private HttpContext $httpContext;
	protected $_customers;
	public function __construct(
	 \Magento\Framework\View\Element\Template\Context $context,	
	 \Magento\Customer\Model\Session $customerSession,
	  \Magento\Customer\Api\CustomerRepositoryInterface $customerRepository, 
	  HttpContext $httpContext,
	 \Magento\Customer\Model\Customer $customers)
	{   
		parent::__construct($context);
	    $this->customerSession = $customerSession;
	    $this->customerRepository = $customerRepository;
	    $this->httpContext = $httpContext;
	    $this->_customers = $customers;
	}
	public function getCustomerid()
	{
	    if($this->customerSession->isLoggedIn()) {
		  return $customerId=$this->customerSession->getCustomer()->getId();
		} 
	}
	public function getcustomerFirstName()
	{   

	    $customerId=$this->getCusId(); 
	    $customer = $this->customerRepository->getById($customerId);
		if ($customer) {
			if ($this->isCustomerLoggedId()) {
				return $customer->getFirstname();
			}else{
				return false;
			}
			
		}

	}
	public function getcustomerLastName()
	{   

	    $customerId=$this->getCusId(); 
	    $customer = $this->customerRepository->getById($customerId);
		if ($customer) {
			return $customer->getLastname();
		}

	}
	public function getcustomerEmail()
	{   

	    $customerId=$this->getCusId(); 
	    $customer = $this->customerRepository->getById($customerId);
		if ($customer) {
			return $customer->getEmail();
		}

	}

	public function getCustomerData(){
		 $customer = $this->customerRepository->getById($this->getCusId());
		 return $customer;
	}
	 /**
     * Check if customer is logged
     *
     * @return bool
     */
    public function isCustomerLoggedId()
    {
        return (bool)$this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
    }
    public function getCusId()
    {
     return	 $this->httpContext->getValue('customer_id');
    }
} ?>