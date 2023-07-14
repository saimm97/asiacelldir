<?php

namespace Asiacell\SimPurchase\Block;

use Magento\Framework\View\Element\Template;
use Magento\Customer\Model\SessionFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;


class SimSwap extends Template
{
    protected $customerSessionFactory;
    protected $customerRepository;
    private $addressRepository;
    private $searchCriteriaBuilder;


    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        SessionFactory $customerSessionFactory,
        CustomerRepositoryInterface $customerRepository,
        AddressRepositoryInterface $addressRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        array $data = []
    ){
        $this->customerSessionFactory = $customerSessionFactory;
        $this->customerRepository = $customerRepository;
        $this->addressRepository = $addressRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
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

    public function getCustomerAddresses()
    {
        if ($this->isCustomerLoggedIn()) {
            $customerId = $this->getCustomerId();
            $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('parent_id', $customerId)
                ->create();
            $customerAddresses = $this->addressRepository->getList($searchCriteria)->getItems();
            return $customerAddresses;
        }
        return [];
    }

}
