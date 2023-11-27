<?php

namespace Asiacell\SimPurchase\Block;

use Magento\Framework\View\Element\Template;
use Magento\Customer\Model\SessionFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
//use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magedelight\Storepickup\Model\ResourceModel\Storelocator\CollectionFactory;

class SimSwap extends Template
{
    protected $customerSessionFactory;
    protected $customerRepository;
    private $addressRepository;
    private $searchCriteriaBuilder;
    protected $storeLocatorCollectionFactory;


//    /**
//     * @var PsrLoggerInterface
//     */
//    private $logger;

    /**
     * @param PsrLoggerInterface $logger
     */

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        SessionFactory $customerSessionFactory,
        CustomerRepositoryInterface $customerRepository,
        AddressRepositoryInterface $addressRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        CollectionFactory $storeLocatorCollectionFactory,
//        PsrLoggerInterface $logger,
        array $data = []
    ){
        $this->customerSessionFactory = $customerSessionFactory;
        $this->customerRepository = $customerRepository;
        $this->addressRepository = $addressRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->storeLocatorCollectionFactory = $storeLocatorCollectionFactory;
//        $this->logger = $logger;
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
            $uniqueAddresses = [];
            foreach ($customerAddresses as $address) {
                $key = $address->getCountryId() . $address->getPostcode() . $address->getRegionId();
                if (!isset($uniqueAddresses[$key])) {
                    $uniqueAddresses[$key] = $address;
                }
            }
            return $uniqueAddresses;
        }
        return [];
    }

    public function saveCustomerAddressLog($address){
//        $this->saveLog($address);
    }

    public function getStoreLocatorCollection()
    {
        $storeLocatorCollection = $this->storeLocatorCollectionFactory->create();
        return $storeLocatorCollection;
    }

    /**
     * Print log
     *
     * @return void
     */
    public function saveLog($data)
    {
//        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SimSwapLogs.txt');
//        $logger = new \Zend_Log();
//        $logger->addWriter($writer);
//        $logger->info('Customer addresss street => ' . print_r($data, true));
    }

}
