<?php
/**
 *
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Mageplaza\SocialLogin\Controller\Popup;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory as CustomerCollectionFactory;

/**
 * Validate the customer mobile number
 */
class CheckMobile extends Action
{
    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;
 
    /**
     * @var CustomerCollectionFactory
     */
    protected $_customerCollectionFactory;

    /**x
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param CustomerCollectionFactory $customerCollectionFactory
     */
    public function __construct(Context $context, 
        JsonFactory $resultJsonFactory,  
        CustomerCollectionFactory $customerCollectionFactory
    ) {
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->_customerCollectionFactory = $customerCollectionFactory;
        parent::__construct($context);
    }
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $resultJson = $this->_resultJsonFactory->create();
        $newMobileNumber = $this->getRequest()->getParam('newMobileNumber');
        $customerCollection = $this->_customerCollectionFactory->create()->addAttributeToSelect("*")->addAttributeToFilter("mobile_number", $newMobileNumber)->load();
        if (count($customerCollection) > 0) {
            $isExistingCustomer = true;
        } else {
            $isExistingCustomer = false;
        }

        $resultJson->setData(
            [
                'isExistingCustomer' => $isExistingCustomer
            ]
        );
        return $resultJson;
    }
}
