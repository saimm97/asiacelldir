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
//use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;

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
    protected $generalConfigHelper;


    /**
     * @var \Magento\Checkout\Model\Session
     */
    private $checkoutSession;

    /**
     * @var \Magento\Checkout\Model\SessionFactory
     */
    private $checkoutSessionFactory;


//    private $_logger;



    /**
     * @var \Magento\Framework\Escaper
     */
    protected $_escaper;

    /**
     * @var \Magento\Directory\Model\CurrencyFactory
     */
    protected $currencyFactory;

    /**
     * @var Json
     */
    protected $_serializer;

    /**
     * Construct
     *
     * @param \Magento\Framework\Escaper $escaper
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Checkout\Model\SessionFactory $checkoutSessionFactory
     * @param \Magento\Directory\Model\CurrencyFactory $currencyFactory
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
        GeneralConfig $generalConfigHelper,
//        PsrLoggerInterface $logger,
        \Magento\Framework\Escaper $escaper,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Checkout\Model\SessionFactory $checkoutSessionFactory,
        \Magento\Directory\Model\CurrencyFactory $currencyFactory,
        Json $serializer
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
        $this->generalConfigHelper = $generalConfigHelper;
//        $this->_logger = $logger;
        $this->_escaper = $escaper;
        $this->checkoutSession = $checkoutSession;
        $this->checkoutSessionFactory = $checkoutSessionFactory;
        $this->currencyFactory = $currencyFactory;
        $this->_serializer = $serializer;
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
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        try {
            $categoryId = $this->generalConfigHelper->getSimSwapCategoryId();
//            $this->saveLog('Fetched category ID');
//            $this->saveLog($categoryId);

            $productCollection = $this->productCollectionFactory->create();
            $productCollection->addCategoriesFilter(['eq' => $categoryId]);
            $productCollection->addAttributeToSelect('*');
            $productCollection->setPageSize(1);

            $product = $productCollection->getFirstItem();
//            $this->saveLog('Fetched Product');
            $customer = $this->customerSession->getCustomer();
            $store = $this->storeManager->getStore();

            $quote = $this->checkoutSession->getQuote();
            $quote->removeAllItems()->save();

            $quote = $this->quoteFactory->create();
            $quote->setStore($store);
            $quote->setCurrency();

            if($this->customerSession->isLoggedIn()){
                $customerId = $customer->getId();
                $customer = $this->customerRepository->getById($customerId);
                $quote->assignCustomer($customer);
//                $this->saveLog('Logged in customer ID');
//                $this->saveLog($customerId);
            }{
                $guestEmail = $simswapDetails['email'];
                $quote->setCustomerEmail($guestEmail);
                $quote->setCustomerIsGuest(1);
//                $this->saveLog('Guest Customer');
//                $this->saveLog($guestEmail);
            }

            $quote->addProduct($product);

            $addressData = [
                'firstname' => $simswapDetails['firstname'],
                'lastname' => $simswapDetails['lastname'],
                'street' => $simswapDetails['street'],
                'city' => $simswapDetails['city'],
                'postcode' => $simswapDetails['postcode'],
                'country_id' => $simswapDetails['country_id'],
                'telephone' => $simswapDetails['telephone'],
                'region_id' => $simswapDetails['custom_region']
            ];

//            $this->saveLog('Address Data');
//            $this->saveLog($addressData);

            $address = $this->addressInterfaceFactory->create(['data' => $addressData]);
//            $this->saveLog('Successful address factory');

            $quote->getShippingAddress()->importCustomerAddressData($address);
            $quote->getBillingAddress()->importCustomerAddressData($address);

            if ($this->customerSession->isLoggedIn() && isset($simswapDetails['save_to_address_book_flag']) && $simswapDetails['save_to_address_book_flag'] == "true") {
                $address->setCustomerId($customerId);
                $this->addressRepository->save($address);
//                $this->saveLog('Logged in customer save to address book');
            }

            $shippingMethod = 'delivery_fee_delivery_fee';
//            $this->saveLog('Shipping method');
//            $this->saveLog($shippingMethod);

            $paymentMethod = 'cashondelivery';
//            $this->saveLog('Payment method');
//            $this->saveLog($paymentMethod);

            $quote->getShippingAddress()->setShippingMethod($shippingMethod)->setCollectShippingRates(true);
            $quote->getPayment()->setMethod($paymentMethod);
            $quote->collectTotals()->save();

//            if (isset($simswapDetails['store_pickup_flag']) && $simswapDetails['store_pickup_flag'] == "false") {
//                $quoteShippingAddress = $quote->getShippingAddress();
//                $quoteShippingAddress->setGrandTotal($quoteShippingAddress->getGrandTotal() - $quoteShippingAddress->getShippingAmount());
//                $quoteShippingAddress->setBaseGrandTotal($quoteShippingAddress->getBaseGrandTotal() - $quoteShippingAddress->getBaseShippingAmount());
//                $homeDeliveryShippingCost = $this->convertPrice(3000);
//                $quoteShippingAddress->setShippingAmount($homeDeliveryShippingCost);
//                $quoteShippingAddress->setBaseShippingAmount($homeDeliveryShippingCost);
//                $quote->collectTotals()->save();
//            }

//            $this->saveLog('Successful saved quote');

            

            $this->checkoutSession->replaceQuote($quote);

            $quote = $this->checkoutSession->getQuote();
            // Add additional option for sim swap number
            $additionalOptions = [];
            foreach ($quote->getAllVisibleItems() as $quoteItem) {
                if (isset($simswapDetails['swap-number']) && $simswapDetails['swap-number'] != '') {
                    $additionalOptions['asiacell_swap_number'] = [
                        'label' => 'Asiacell Swap Number',
                        'value' => $simswapDetails['swap-number']
                    ];
                }
                if (count($additionalOptions) > 0) {
                    $quoteItem->addOption([
                        'product_id' => $quoteItem->getProductId(),
                        'code' => 'additional_options',
                        'value' => $this->_serializer->serialize($additionalOptions)
                    ]);
                }
            }
            $quote->save();

            $order = $this->orderManagement->placeOrder($quote->getId());

            $resultJson->setData(
                [
                    "success" => true,
                    "message" => 'successful quote',
                    "result" => $quote->getId(),
                    "order_details" => $order
                ]
            );
        } catch (\Exception $e) {
//            $this->saveLog('Sim Swap Exception!');
            $this->messageManager->addErrorMessage($e->getMessage());
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => $e->getMessage(),
                    "result" => ''
                ]
            );
        }
        return $resultJson;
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
//        $logger->info('SimSwap => ' . print_r($data, true));
    }

    /**
     * Convert base price value to store price value
     *
     * @param $amountValue
     * @return float
     */
    public function convertPrice($amountValue)
    {
        $currentCurrency = $this->storeManager->getStore()->getCurrentCurrency()->getCode();
        $baseCurrency = $this->storeManager->getStore()->getBaseCurrency()->getCode();
        if ($currentCurrency != $baseCurrency) {
            $rate = $this->currencyFactory->create()->load($currentCurrency)->getAnyRate($baseCurrency);
            $amountValue = $amountValue * $rate;
        }
        return $amountValue;
    }
}
