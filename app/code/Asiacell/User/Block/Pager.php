<?php

namespace Asiacell\User\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\App\RequestInterface;

class Pager extends Template
{
    protected $_orderFactory;
    protected $_orderCollectionFactory;
    private $storeManager;
    /**
     * Request instance
     *
     * @var \Magento\Framework\App\RequestInterface
     */
    protected $request;
    protected $_customer;

    public function __construct(
        Template\Context $context,
        RequestInterface $request,
        \Magento\Sales\Model\Order $orderFactory,
        \Magento\Sales\Model\ResourceModel\Order\CollectionFactory $orderCollectionFactory,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Customer\Model\CustomerFactory $customer,
        array $data = []
    ) {
        $this->_orderFactory = $orderFactory;
        $this->_orderCollectionFactory = $orderCollectionFactory;
        $this->storeManager = $storeManager;
        $this->request = $request;
        $this->_customer = $customer;
        parent::__construct($context, $data);
    }
    protected function _prepareLayout()
    {
        $this->pageConfig->getTitle()->set(__('Pagination'));
        parent::_prepareLayout();
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $customerSession = $objectManager->create('Magento\Customer\Model\Session');
        $customer_email = $customerSession->getCustomer()->getEmail(); 
        if ($this->request->getParam('status')) {
             $pageno = $this->request->getParam('p');
             $orderstatus = $this->request->getParam('status');
             $startdate_change = $this->request->getParam('startdate');
             $enddate_change = $this->request->getParam('enddate');
             $enddate_change = date('Y-m-d', strtotime($enddate_change . ' +1 day'));
             $sortby = $this->request->getParam('sort'); 
        } else {
            $pageno = $this->request->getParam('p');
            $orderstatus = 'all';
            $startdate_change = date("Y-m-d", strtotime($customerSession->getCustomer()->getCreatedAt()));
            $now = date('Y-m-d');
            $enddate_change = date('Y-m-d', strtotime($now . ' +1 day'));
            $sortby = 'desc'; 
        }         
        $page_size = $this->getPagerCount($customer_email, $orderstatus, $startdate_change, $enddate_change, $sortby);
        $page_data = $this->getCustomData($customer_email, $orderstatus, $startdate_change, $enddate_change, $sortby);
        if ($this->getCustomData($customer_email, $orderstatus, $startdate_change, $enddate_change,  $sortby)) {
            $pager = $this->getLayout()->createBlock(
                \Magento\Theme\Block\Html\Pager::class,
                'custom.pager.name'
            )
                ->setAvailableLimit(array($page_size))
                ->setShowPerPage(true)
                ->setCollection($page_data);
            $this->setChild('pager', $pager);
            $this->getCustomData($customer_email, $orderstatus, $startdate_change, $enddate_change, $sortby)->load();
        }
        return $this;
    }
    public function getPagerHtml()
    {
        return $this->getChildHtml('pager');
    }

    public function getCustomData($customer_email, $orderstatus, $startdate_change, $enddate_change, $sortby)
    {
        /* Get Current Website ID */
        $websiteID = $this->storeManager->getStore()->getWebsiteId();
        $customer = $this->_customer->create()->setWebsiteId($websiteID)->loadByEmail($customer_email);
        $customerId = $customer->getId();
        // get param values
        $page = ($this->getRequest()->getParam('p')) ? $this->getRequest()->getParam('p') : 1;
        $pageSize = ($this->getRequest()->getParam('limit')) ? $this->getRequest()->getParam('limit') : 5; // set minimum records
        // get custom collection
        $collection = $this->_orderFactory->getCollection();
        $collection->addAttributeToFilter("customer_id", $customerId);
        $collection->addAttributeToFilter('customer_email', $customer_email);
        if (strtolower($orderstatus) != "all") {
           $collection->addAttributeToFilter('status', $orderstatus);
           $collection->addFieldToFilter('created_at', array('gteq' => $startdate_change))->addFieldToFilter('created_at', array('lteq' => $enddate_change));
        } else {
           $collection->addAttributeToFilter('created_at', array('from'=>$startdate_change, 'to'=>$enddate_change));
        }       
        $collection->setOrder('created_at', $sortby);
        $collection->setPageSize($pageSize);
        $collection->setCurPage($page);
        return $collection;
    }

    public function getPaginationData($customer_email)
    {
        /* Get Current Website ID */
        $websiteID = $this->storeManager->getStore()->getWebsiteId();
        $customer = $this->_customer->create()->setWebsiteId($websiteID)->loadByEmail($customer_email);
        $customerId = $customer->getId();
        // get custom collection
        $collection = $this->_orderFactory->getCollection();  
        $collection->addAttributeToFilter("customer_id", $customerId);
        $collection->addAttributeToFilter('customer_email', $customer_email);
        return $collection;
    }

    public function getPagerCount($customer_email, $orderstatus, $startdate_change, $enddate_change,  $sortby)
    {
        // get collection
        $minimum_show = 5; // set minimum records
        $customerId = "";
        $page_array = [];
        /* Get Current Website ID */
        $websiteID = $this->storeManager->getStore()->getWebsiteId();
        $customer = $this->_customer->create()->setWebsiteId($websiteID)->loadByEmail($customer_email);
        $customerId = $customer->getId();
        $list_data = $this->_orderCollectionFactory->create();
        $list_data->addAttributeToFilter("customer_id", $customerId);
        $list_data->addAttributeToFilter('customer_email', $customer_email);
        if (strtolower($orderstatus) != "all") {
           $list_data->addAttributeToFilter('status', $orderstatus);
        }        
        $list_data->addFieldToFilter('created_at', array('gteq' => $startdate_change))->addFieldToFilter('created_at', array('lteq' => $enddate_change));
        $list_data->setOrder('created_at', $sortby);
        $list_count = ceil(count($list_data->getData()));
        $show_count = $minimum_show + 1;
        if (count($list_data->getData()) >= $show_count) {
            $list_count = $list_count / $minimum_show;
            $page_nu = $total = $minimum_show;
            $page_array[$minimum_show] = $minimum_show;
            for ($x = 0; $x <= $list_count; $x++) {
                $total = $total + $page_nu;
                $page_array[$total] = $total;
            }
        } else {
            $page_array[$minimum_show] = $minimum_show;
            $minimum_show = $minimum_show + $minimum_show;
            $page_array[$minimum_show] = $minimum_show;
        }
        return $page_array;
    }
}