<?php
namespace Asiacell\SimPurchase\Controller\Index;

use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterfaceFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Model\Quote\AddressFactory;
use Magento\Quote\Model\QuoteFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;



class Simswap extends \Magento\Framework\App\Action\Action
{
    protected $objectManager;
    protected $productRepository;
    protected $quoteFactory;
    protected $customerSession;
    protected $orderManagement;
    protected $storeManager;
    protected $customerRepository;
    protected $response;
    protected $productCollectionFactory;
    protected $addressFactory;
    protected $addressInterfaceFactory;
    protected $addressRepository;
    protected $categoryCollectionFactory;

    public function __construct(
        Context $context,
        ResponseInterface $response,
        ObjectManagerInterface $objectManager,
        ProductRepository $productRepository,
        QuoteFactory $quoteFactory,
        Session $customerSession,
        CollectionFactory $productCollectionFactory,
        CustomerRepositoryInterface $customerRepository,
        CartManagementInterface $orderManagement,
        StoreManagerInterface $storeManager,
        AddressFactory $addressFactory,
        AddressInterfaceFactory $addressInterfaceFactory,
        AddressRepositoryInterface $addressRepository,
        CategoryCollectionFactory $categoryCollectionFactory

    ) {
        $this->response = $response;
        $this->objectManager = $objectManager;
        $this->productRepository = $productRepository;
        $this->quoteFactory = $quoteFactory;
        $this->customerSession = $customerSession;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->customerRepository = $customerRepository;
        $this->orderManagement = $orderManagement;
        $this->storeManager = $storeManager;
        $this->addressFactory = $addressFactory;
        $this->addressInterfaceFactory = $addressInterfaceFactory;
        $this->addressRepository = $addressRepository;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        parent::__construct($context);

    }

    public function execute()
    {
        $simswapDetails = $this->getRequest()->getPostValue();

        try {
//            $simswapCategory = $this->categoryFactory->create()->getCollection()
//                ->addAttributeToFilter('name', "Sim Swap")
//                ->getFirstItem();
            $categoryName = "Sim Swap";
            $categoryCollection = $this->categoryCollectionFactory->create();
            $categoryCollection->addAttributeToFilter('name', $categoryName);
            $categoryCollection->setPageSize(1);

            $categoryId = $categoryCollection->getFirstItem()->getId();

            $productCollection = $this->productCollectionFactory->create();
            $productCollection->addCategoriesFilter(['eq' => $categoryId]);
            $productCollection->addAttributeToSelect('*');
            $productCollection->setPageSize(1);

            $product = $productCollection->getFirstItem();
            $customer = $this->customerSession->getCustomer();
            $store = $this->storeManager->getStore();

            $quote = $this->quoteFactory->create();
            $quote->setStore($store);
            $quote->setCurrency();

            if($this->customerSession->isLoggedIn()){
                $customerId = $customer->getId();
                $customer = $this->customerRepository->getById($customerId);
                $quote->assignCustomer($customer);
            }{
                $guestEmail = $simswapDetails['email'];
                $quote->setCustomerEmail($guestEmail);
                $quote->setCustomerIsGuest(1);
            }

            $quote->addProduct($product);

            $addressData = [
                'firstname' => $simswapDetails['firstname'],
                'lastname' => $simswapDetails['lastname'],
                'street' => implode(", ", $simswapDetails['street']),
                'city' => $simswapDetails['city'],
                'postcode' => $simswapDetails['postcode'],
                'country_id' => $simswapDetails['country_id'],
                'telephone' => $simswapDetails['telephone'],
                'region_id' => "6"
            ];

            $address = $this->addressInterfaceFactory->create(['data' => $addressData]);

            $quote->getShippingAddress()->importCustomerAddressData($address);
            $quote->getBillingAddress()->importCustomerAddressData($address);

            if ($this->customerSession->isLoggedIn() && isset($simswapDetails['save_to_address_book_flag']) && $simswapDetails['save_to_address_book_flag'] == "true") {
                $address->setCustomerId($customerId);
                $this->addressRepository->save($address);
            }

            $shippingMethod = 'home_delivery_home_delivery';
            $paymentMethod = $simswapDetails['payment-mode'];

            $quote->getShippingAddress()->setShippingMethod($shippingMethod)->setCollectShippingRates(true);
            $quote->getPayment()->setMethod($paymentMethod);
            $quote->collectTotals()->save();

//            $quoteShippingAddress = $quote->getShippingAddress();
//            $quoteShippingAddress->setGrandTotal($quoteShippingAddress->getGrandTotal() - $quoteShippingAddress->getShippingAmount());
//            $quoteShippingAddress->setBaseGrandTotal($quoteShippingAddress->getBaseGrandTotal() - $quoteShippingAddress->getBaseShippingAmount());
//            $quoteShippingAddress->setShippingAmount(0);
//            $quoteShippingAddress->setBaseShippingAmount(0);
//
//            $quote->collectTotals()->save();

            $order = $this->orderManagement->placeOrder($quote->getId());
            $quote->removeAllItems()->save();
            $successUrl = '/checkout/onepage/success';
            $this->response->setRedirect($successUrl)->sendResponse();
        } catch (\Exception $e) {
            dd($e);
            $this->messageManager->addError(__('An error occurred while placing the order.'));
            $this->_redirect('checkout/cart');
        }
    }
}
