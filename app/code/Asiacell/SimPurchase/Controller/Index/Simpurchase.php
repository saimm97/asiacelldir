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


    public function __construct(
        Context $context,
        ProductRepository $productRepository,
        QuoteRepository $quoteRepository,
        Session $customerSession,
        CustomerRepositoryInterface $customerRepository,
        CartManagementInterface $orderManagement,
        StoreManagerInterface $storeManager,
        AddressInterfaceFactory $addressInterfaceFactory,
        ResponseInterface $response,
        RequestInterface $request,

    ) {
        $this->productRepository = $productRepository;
        $this->customerSession = $customerSession;
        $this->orderManagement = $orderManagement;
        $this->storeManager = $storeManager;
        $this->addressInterfaceFactory = $addressInterfaceFactory;
        $this->customerRepository = $customerRepository;
        $this->quoteRepository = $quoteRepository;
        $this->response = $response;
        $this->request = $request;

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
            $quote->addProduct($product);

            // Dummy data for addresses
            $addressData = [
                'firstname' => "Test first name",
                'lastname' => "Test last name",
                'street' => "Test Street",
                'city' => "Test City",
                'postcode' => "12345",
                'country_id' => "QA",
                'telephone' => "12345678",
                'region_id' => ""
            ];

            $address = $this->addressInterfaceFactory->create(['data' => $addressData]);

            $quote->getShippingAddress()->importCustomerAddressData($address);
            $quote->getBillingAddress()->importCustomerAddressData($address);

            $shippingMethod = 'flatrate_flatrate';
            $paymentMethod = 'cashondelivery';

            $quote->getShippingAddress()->setShippingMethod($shippingMethod)->setCollectShippingRates(true);
            $quote->getPayment()->setMethod($paymentMethod);
            $quote->collectTotals()->save();

            $order = $this->orderManagement->placeOrder($quote->getId());
            $quote->removeAllItems()->save();
            $successUrl = '/checkout/onepage/success';
            $this->response->setRedirect($successUrl)->sendResponse();
        } catch (\Exception $e) {
            echo($e);
            $this->messageManager->addError(__('An error occurred while placing the order.'));
            $this->_redirect('checkout/cart');
        }
    }
}
