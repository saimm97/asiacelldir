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
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Phrase;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;




class Simswap extends \Magento\Framework\App\Action\Action implements CsrfAwareActionInterface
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

    /**
     * @var PsrLoggerInterface
     */
    private $_logger;


    /**
     * @param PsrLoggerInterface $logger
     */


    /**
     * @var \Magento\Framework\Escaper
     */
    protected $_escaper;


    /**
     * Construct
     *
     * @param \Magento\Framework\Escaper $escaper
     */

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
        CategoryCollectionFactory $categoryCollectionFactory,
        PsrLoggerInterface $logger,
        \Magento\Framework\Escaper $escaper,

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
        $this->_logger = $logger;
        $this->_escaper = $escaper;
        parent::__construct($context);

    }

    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(
        RequestInterface $request
    ): ?InvalidRequestException {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

    public function execute()
    {
        $simswapDetails = $this->getRequest()->getPostValue();


        try {
            $categoryName =$this->_escaper->escapeHtml( __("Sim Swap"));
            $categoryCollection = $this->categoryCollectionFactory->create();
            $categoryCollection->addAttributeToFilter('name', $categoryName);
            $categoryCollection->setPageSize(1);

            $categoryId = $categoryCollection->getFirstItem()->getId();
            $this->saveLog('Fetched category ID');
            $this->saveLog($categoryId);

            $productCollection = $this->productCollectionFactory->create();
            $productCollection->addCategoriesFilter(['eq' => $categoryId]);
            $productCollection->addAttributeToSelect('*');
            $productCollection->setPageSize(1);

            $product = $productCollection->getFirstItem();
            $this->saveLog('Fetched Product');
            $customer = $this->customerSession->getCustomer();
            $store = $this->storeManager->getStore();

            $quote = $this->quoteFactory->create();
            $quote->setStore($store);
            $quote->setCurrency();

            if($this->customerSession->isLoggedIn()){
                $customerId = $customer->getId();
                $customer = $this->customerRepository->getById($customerId);
                $quote->assignCustomer($customer);
                $this->saveLog('Logged in customer ID');
                $this->saveLog($customerId);
            }{
                $guestEmail = $simswapDetails['email'];
                $quote->setCustomerEmail($guestEmail);
                $quote->setCustomerIsGuest(1);
                $this->saveLog('Guest Customer');
                $this->saveLog($guestEmail);
            }

            $quote->addProduct($product);

            $addressData = [
                'firstname' => $simswapDetails['firstname'],
                'lastname' => $simswapDetails['lastname'],
                'street' => $simswapDetails['street'][0],
                'city' => $simswapDetails['city'],
                'postcode' => $simswapDetails['postcode'],
                'country_id' => $simswapDetails['country_id'],
                'telephone' => $simswapDetails['telephone'],
                'region_id' => $simswapDetails['custom_region']
            ];

            $this->saveLog('Address Data');
            $this->saveLog($addressData);

            $address = $this->addressInterfaceFactory->create(['data' => $addressData]);
            $this->saveLog('Successful address factory');

            $quote->getShippingAddress()->importCustomerAddressData($address);
            $quote->getBillingAddress()->importCustomerAddressData($address);

            if ($this->customerSession->isLoggedIn() && isset($simswapDetails['save_to_address_book_flag']) && $simswapDetails['save_to_address_book_flag'] == "true") {
                $address->setCustomerId($customerId);
                $this->addressRepository->save($address);
                $this->saveLog('Logged in customer save to address book');
            }

            if (isset($simswapDetails['store_pickup_flag']) && $simswapDetails['store_pickup_flag'] == "true") {
                $shippingMethod = 'storepickup_storepickup';
            }else{
                $shippingMethod = 'delivery_fee_delivery_fee';
            }
            $this->saveLog('Shipping method');
            $this->saveLog($shippingMethod);

            $paymentMethod = $simswapDetails['payment-mode'];
            $this->saveLog('Payment method');
            $this->saveLog($paymentMethod);

            $quote->getShippingAddress()->setShippingMethod($shippingMethod)->setCollectShippingRates(true);
            $quote->getPayment()->setMethod($paymentMethod);
            $quote->collectTotals()->save();
            $this->saveLog('Successful saved quote');

//            if (isset($simswapDetails['store_pickup_flag']) && $simswapDetails['store_pickup_flag'] == "false") {
//                $quoteShippingAddress = $quote->getShippingAddress();
//                $quoteShippingAddress->setGrandTotal($quoteShippingAddress->getGrandTotal() - $quoteShippingAddress->getShippingAmount());
//                $quoteShippingAddress->setBaseGrandTotal($quoteShippingAddress->getBaseGrandTotal() - $quoteShippingAddress->getBaseShippingAmount());
//                $quoteShippingAddress->setShippingAmount(0);
//                $quoteShippingAddress->setBaseShippingAmount(0);
//                $quote->collectTotals()->save();
//            }


            $order = $this->orderManagement->placeOrder($quote->getId());
            $this->saveLog('Successful Order placement');
            $this->saveLog($quote->getId());

            $quote->removeAllItems()->save();
            $this->saveLog('Cart items removal');

            $successUrl = '/checkout/onepage/success';
            $this->response->setRedirect($successUrl)->sendResponse();
        } catch (\Exception $e) {
            $this->saveLog('Sim Swap Exception!');
            dd($e);
            $this->messageManager->addError(__('An error occurred while placing the order.'));
            $this->_redirect('checkout/cart');
        }
    }

    /**
     * Print log
     *
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SimSwapLogs.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('SimSwap => ' . print_r($data, true));
    }
}
