<?php

namespace Asiacell\User\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

class Mobilecheck extends Action
{
    /**
     * @var AccountManagementInterface
     */
    private $customerAccountManagement;
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;
    /**
     * Data constructor.
     *
     * @param AccountManagementInterface $customerAccountManagement
     * @param StoreManagerInterface $storeManager
     */
    /**
     * @var PageFactory
     */
    protected $_resultPageFactory;

    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;

    /**
     * @var \Magento\Customer\Model\Customer
     */
    private $customer;
    /**
     * @var \Webkul\Marketplace\Helper\Data
     */
    protected $helperData;
    /**
     * View constructor.
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context,
                                PageFactory $resultPageFactory,
                                JsonFactory $resultJsonFactory,
                                AccountManagementInterface $customerAccountManagement,
                                StoreManagerInterface $storeManager,
                                \Magento\Customer\Model\ResourceModel\Customer\CollectionFactory $customerFactory,
                                \Webkul\Marketplace\Helper\Data $helperData,
                                \Magento\Customer\Model\Customer $customer)
    {

        $this->_resultPageFactory = $resultPageFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->customerAccountManagement = $customerAccountManagement;
        $this->storeManager = $storeManager;
        $this->customer = $customer;
        $this->helperData = $helperData;
        $this->customerFactory = $customerFactory;
        parent::__construct($context);
    }


    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
        $countryCode=$this->getRequest()->getParam('countrycode');
        $mobile=$this->getRequest()->getParam('mobile');

        if (!empty($mobile) ) {
            $collection=$this->customerFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $mobile)->load()->getFirstItem();
            $coll=$collection->getData();
            if (!empty($coll)) {
                $_customerid=$coll['entity_id'];
                $checkVendor=$this->helperData->getSellerStatus($_customerid);
                if ($checkVendor) {
                    $result=true;
                    $message= __("Mobile number already exist");
                } else {
                    $result=false;
                    $message= __("Mobile number avaliable");
                }
            }else{
                $result=false;
                $message= __("Mobile number avaliable");
            }
        }
        $resultJson->setData(['customer' => $result,'message' => $message ]);
        return $resultJson;

    }

}
