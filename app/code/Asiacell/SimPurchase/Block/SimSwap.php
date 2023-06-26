<?php

namespace Asiacell\SimPurchase\Block;

use Magento\Framework\View\Element\Template;
use Magento\Customer\Model\SessionFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;


class SimSwap extends Template
{
    protected $customerSessionFactory;
    protected $customerRepository;


    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        SessionFactory $customerSessionFactory,
        CustomerRepositoryInterface $customerRepository,
        array $data = []
    ){
        $this->customerSessionFactory = $customerSessionFactory;
        $this->customerRepository = $customerRepository;
        parent::__construct($context, $data);
    }

    protected function _prepareLayout()
    {
        parent::_prepareLayout();
    }

    public function isCustomerLoggedIn()
    {
        $customerSession = $this->customerSessionFactory->create();
        return $customerSession->isLoggedIn();
    }

    public function getCustomerId()
    {
        $customerSession = $this->customerSessionFactory->create();
        return $customerSession->getCustomerId();
    }

    public function getCustomerData()
    {
        $customerId = $this->getCustomerId();
        if ($customerId) {
            return $this->customerRepository->getById($customerId);
        }
        return null;
    }
}
