<?php
namespace Asiacell\Order\Controller\Tracking;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Http\Context as HttpContext;

class Index extends Action
{
	protected $_pageFactory;
    protected $layoutFactory;
    protected $resultPageFactory;
    protected $order;
    	   /**
     * @var HttpContext
     */
    private HttpContext $httpContext;
        /**
     * @var OrdersFactory
     */
    protected $ordersFactory;
	public function __construct(
		\Magento\Framework\App\Action\Context $context,
		\Magento\Framework\View\Result\PageFactory $resultPageFactory,
		HttpContext $httpContext
    ){
		$this->resultPageFactory = $resultPageFactory;
		$this->httpContext = $httpContext;
		return parent::__construct($context);
	}

	public function execute()
	{   
        $resultPage = $this->resultPageFactory->create();
       return $resultPage;
      
    }
	public function getCusId()
    {
     return	 $this->httpContext->getValue('customer_id');
    }
    
}
