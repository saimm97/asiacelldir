<?php
namespace Asiacell\SimPurchase\Controller\Index;

use Magento\Catalog\Model\ProductRepository;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterfaceFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Model\QuoteRepository;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Customer\Helper\Address;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Model\AddressFactory;



class Simpurchase extends \Magento\Framework\App\Action\Action
{
    protected $productRepository;
    protected $customerSession;
    protected $orderManagement;
    protected $storeManager;
    protected $customerRepository;
    protected $response;
    protected $quoteRepository;
    protected $addressInterfaceFactory;
    protected $addressHelper;
    protected $addressRepository;
    protected $addressFactory;




    public function __construct(
        Context $context,
        ProductRepository $productRepository,
        QuoteRepository $quoteRepository,
        Session $customerSession,
        CustomerRepositoryInterface $customerRepository,
        CartManagementInterface $orderManagement,
        StoreManagerInterface $storeManager,
        AddressInterfaceFactory $addressInterfaceFactory,
        Address $addressHelper,
        ResponseInterface $response,
        RequestInterface $request,
        AddressRepositoryInterface $addressRepository,
        AddressFactory $addressFactory


    ) {
        $this->productRepository = $productRepository;
        $this->customerSession = $customerSession;
        $this->orderManagement = $orderManagement;
        $this->storeManager = $storeManager;
        $this->addressInterfaceFactory = $addressInterfaceFactory;
        $this->addressHelper = $addressHelper;
        $this->customerRepository = $customerRepository;
        $this->quoteRepository = $quoteRepository;
        $this->response = $response;
        $this->request = $request;
        $this->addressRepository = $addressRepository;
        $this->addressFactory = $addressFactory;


        parent::__construct($context);
    }

    public function execute()
    {
        $quoteId = $this->request->getParam('quote_id');

        try {
            $customer = $this->customerSession->getCustomer();
            $store = $this->storeManager->getStore();

            $quote = $this->quoteRepository->get($quoteId);
            $quote->setStore($store);
            $quote->setCurrency();

            if($this->customerSession->isLoggedIn()){
                $customerId = $customer->getId();
                $customer = $this->customerRepository->getById($customerId);
                $quote->assignCustomer($customer);
            }{
                // Dummy guest Customer login
                $guestEmail = "test@gmail.com";
                $quote->setCustomerEmail($guestEmail);
                $quote->setCustomerIsGuest(1);
            }

            $quoteItem = $quote->getAllVisibleItems();
            $product = $this->productRepository->getById($quoteItem[0]->getProductId());
            $quote->removeAllItems();
            $quote->addProduct($product);

            // Dummy data for addresses
            $dummyAddressData = [
                'firstname' => "Test first name",
                'lastname' => "Test last name",
                'street' => "Test Street",
                'city' => "Test City",
                'postcode' => "12345",
                'country_id' => "IQ",
                'telephone' => "12345678",
                'region_id' => ""
            ];

            if($this->customerSession->isLoggedIn()){
                $defaultShippingAddressId = $customer->getDefaultShipping();
                if($defaultShippingAddressId){
                    //Customer default shipping address
                    $shippingAddressDetails = $this->addressFactory->create()->load($defaultShippingAddressId);
                    $shippingAddressData = [
                        'firstname' => $shippingAddressDetails->getFirstname(),
                        'lastname' => $shippingAddressDetails->getLastname(),
                        'street' => $shippingAddressDetails->getStreet(),
                        'city' => $shippingAddressDetails->getCity(),
                        'postcode' => $shippingAddressDetails->getPostcode(),
                        'country_id' => $shippingAddressDetails->getCountryId(),
                        'telephone' => $shippingAddressDetails->getTelephone(),
                        'region_id' => $shippingAddressDetails->getRegionId()
                    ];
                    $shippingAddress = $this->addressInterfaceFactory->create(['data' => $shippingAddressData]);
                }else{
                    // Customer saved address
                    $customer = $this->customerRepository->getById($customerId);
                    $addresses = $customer->getAddresses();
                    if(sizeof($addresses) > 0){
                        $shippingAddressDetails = $this->addressFactory->create()->load($addresses[0]->getId());
                        $shippingAddressData = [
                            'firstname' => $shippingAddressDetails->getFirstname(),
                            'lastname' => $shippingAddressDetails->getLastname(),
                            'street' => $shippingAddressDetails->getStreet(),
                            'city' => $shippingAddressDetails->getCity(),
                            'postcode' => $shippingAddressDetails->getPostcode(),
                            'country_id' => $shippingAddressDetails->getCountryId(),
                            'telephone' => $shippingAddressDetails->getTelephone(),
                            'region_id' => $shippingAddressDetails->getRegionId()
                        ];
                        $shippingAddress = $this->addressInterfaceFactory->create(['data' => $shippingAddressData]);
                    }else{
                        // Dummy address when no address is added
                        $shippingAddress = $this->addressInterfaceFactory->create(['data' => $dummyAddressData]);
                    }
                }
            }else{
                // Dummy address when Customer not logged in
                $shippingAddress = $this->addressInterfaceFactory->create(['data' => $dummyAddressData]);
            }

            $quote->getShippingAddress()->importCustomerAddressData($shippingAddress);
            $quote->getBillingAddress()->importCustomerAddressData($shippingAddress);

            $shippingMethod = 'home_delivery_home_delivery';
            $paymentMethod = 'cashondelivery';

            $quote->getShippingAddress()->setShippingMethod($shippingMethod)->setCollectShippingRates(true);
            $quote->getPayment()->setMethod($paymentMethod);
            $quote->collectTotals()->save();

            $quoteShippingAddress = $quote->getShippingAddress();
            $quoteShippingAddress->setGrandTotal($quoteShippingAddress->getGrandTotal() - $quoteShippingAddress->getShippingAmount());
            $quoteShippingAddress->setBaseGrandTotal($quoteShippingAddress->getBaseGrandTotal() - $quoteShippingAddress->getBaseShippingAmount());
            $quoteShippingAddress->setShippingAmount(0);
            $quoteShippingAddress->setBaseShippingAmount(0);

            $quote->collectTotals()->save();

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
