<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Onboarding
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\Onboarding\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Purchase Different Sim Plan
 */
class AddPlanToCart extends Action
{
    /**
     * @var \Magento\Framework\App\Http\Context
     */
    private $httpContext;

    /**
     * @var \Magento\Framework\Serialize\Serializer\Json
     */
    private $json;

    /**
     * @var \Psr\Log\LoggerInterface
     */
    private $logger;

    /**
     * @var \Magento\Framework\Data\Form\FormKey\Validator
     */
    private $formKeyValidator;

    /**
     * @var \Magento\Framework\Message\ManagerInterface
     */
    protected $messageManager;

    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var \Magento\Checkout\Model\Session
     */
    private $checkoutSession;

    /**
     * @var \Magento\Checkout\Model\SessionFactory
     */
    private $checkoutSessionFactory;

    /**
     * @var \Magento\Customer\Api\CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var \Magento\Customer\Model\Session
     */
    private $customerSession;

    /**
     * @var \Magento\Quote\Api\CartItemRepositoryInterface
     */
    private $cartItemRepository;

    /**
     * @var \Magento\Quote\Api\CartManagementInterface
     */
    private $cartManagement;

    /**
     * @var \Magento\Quote\Api\CartRepositoryInterface
     */
    private $quoteRepository;

    /**
     * @var \Magento\Catalog\Api\ProductRepositoryInterface
     */
    private $productRepository;
    
    /**
     * @var \Magento\Quote\Model\QuoteFactory
     */
    private $quote;

    /**
     * @var \Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory
     */
    private $itemOptionCollectionFactory;
    
    /**
     * Core event manager proxy
     *
     * @var \Magento\Framework\Event\ManagerInterface
     */
    protected $_eventManager;

    /**
     * @var \Asiacell\Onboarding\Helper\Data
     */
    private $helperData;
    
    /**
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Magento\Framework\App\Http\Context $httpContext
     * @param \Magento\Framework\Serialize\Serializer\Json $json
     * @param \Psr\Log\LoggerInterface $logger
     * @param \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     * @param \Magento\Framework\Message\ManagerInterface $messageManager
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Checkout\Model\SessionFactory $checkoutSessionFactory
     * @param \Magento\Customer\Api\CustomerRepositoryInterface $customerRepository
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Magento\Quote\Api\CartItemRepositoryInterface $cartItemRepository
     * @param \Magento\Quote\Api\CartManagementInterface $cartManagement
     * @param \Magento\Quote\Api\CartRepositoryInterface $quoteRepository
     * @param \Magento\Catalog\Api\ProductRepositoryInterface $productRepository
     * @param \Magento\Quote\Model\QuoteFactory $quote
     * @param \Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory $itemOptionCollectionFactory
     * @param \Magento\Framework\Event\ManagerInterface $eventManager
     * @param \Asiacell\Onboarding\Helper\Data $helperData
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\App\Http\Context $httpContext,
        \Magento\Framework\Serialize\Serializer\Json $json,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator,
        \Magento\Framework\Message\ManagerInterface $messageManager,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Checkout\Model\SessionFactory $checkoutSessionFactory,
        \Magento\Customer\Api\CustomerRepositoryInterface $customerRepository,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Quote\Api\CartItemRepositoryInterface $cartItemRepository,
        \Magento\Quote\Api\CartManagementInterface $cartManagement,
        \Magento\Quote\Api\CartRepositoryInterface $quoteRepository,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Quote\Model\QuoteFactory $quote,
        \Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory $itemOptionCollectionFactory,
        \Magento\Framework\Event\ManagerInterface $eventManager,
        \Asiacell\Onboarding\Helper\Data $helperData
    ) {
        $this->httpContext = $httpContext;
        $this->json = $json;
        $this->logger = $logger;
        $this->formKeyValidator = $formKeyValidator;
        $this->messageManager = $messageManager;
        $this->storeManager = $storeManager;
        $this->checkoutSession = $checkoutSession;
        $this->checkoutSessionFactory = $checkoutSessionFactory;
        $this->customerRepository = $customerRepository;
        $this->customerSession = $customerSession;
        $this->cartItemRepository = $cartItemRepository;
        $this->cartManagement = $cartManagement;
        $this->quoteRepository = $quoteRepository;
        $this->productRepository = $productRepository;
        $this->quote = $quote;
        $this->itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->helperData = $helperData;
        $this->_eventManager = $eventManager;
        parent::__construct($context);
    }

    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $validatePostData = $this->_validatePostData($data);
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);
        $isLoggedIn = $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);

        $secreatePriceKey = isset($data['product_session_id'])?$data['product_session_id']:"";
        $decodesecreatePrice = $this->decodePrice($secreatePriceKey);
        $secreatePriceArray = @explode('#',$decodesecreatePrice);
        $secreatePrice = @explode('||', $secreatePriceArray[0]);
        $mnumber = isset($secreatePrice[0])?$secreatePrice[0]:"";
        $simPrice = isset($secreatePrice[1])?$secreatePrice[1]:"";
        $reservePrice = isset($secreatePrice[2])?$secreatePrice[2]:"";
        $reservation_price =  isset($data['reservation_price'])?$data['reservation_price']:"";
        $reservation_number =  isset($data['number'])?$data['number']:"";
        $full_price =  isset($data['full_price'])?$data['full_price']:"";
        $upfront_price =  isset($data['upfront_price'])?$data['upfront_price']:"";
        $number_price =  isset($data['number_price'])?$data['number_price']:"";

        if($reservation_price == "" && $secreatePrice != ""){ 
                if( ($number_price != $simPrice) || ( $upfront_price != $simPrice ) || ( $full_price != $simPrice) ){
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => 'Something went wrong',
                            "result" => ''
                        ]
                    );
                    return $resultJson;
                }
        }else if($reservation_price != "" && $simPrice != "" && $secreatePrice != ""){
            if( ($reservation_price != $reservePrice) || ($full_price != $simPrice)){
                $resultJson->setData(
                    [
                        "success" => false,
                        "message" => 'Something went wrong',
                        "result" => ''
                    ]
                );
                return $resultJson;
            }

        }else if($secreatePrice == "" && $reservation_number != ""){

            $message = __('Something went wrong with your request. Please try again later.');
            $this->messageManager->addErrorMessage($message);
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => $message,
                    "result" => ''
                ]
            );
            return $resultJson;
        } 

        if ($this->getRequest()->isPost() && $validatePostData && $mnumber == $reservation_number && $simPrice == $full_price) {
            //if ($this->formKeyValidator->validate($this->getRequest())) {
                try {
                    $outstandingBillProductId = $this->helperData->getConfigValue(\Asiacell\Onboarding\Helper\Data::DISCOVERY_API_OUTSTANDINGBILLPRODUCTID);
                    $excludeProductIds = [];
                    if (isset($data['device_product_id']) && $data['device_product_id'] > 0) {
                        $excludeProductIds[] = $data['device_product_id'];
                    }
                    $isCartEmpty = $this->emptyCart($excludeProductIds);

                    $product = $this->productRepository->getById($data['product_id']);
                    $qty = isset($data['qty']) ? $data['qty'] : 1;
                    $options = [];
                    $optionsCount = 0;
                    $customOptionsCount = 0;
                    $buyRequest = [
                        'product' => $data['product_id'],
                        'qty' => $qty
                    ];

                    $params = new \Magento\Framework\DataObject($buyRequest);
                    if ($isCartEmpty) {
                        $this->_eventManager->dispatch(
                            'checkout_cart_product_add_before',
                            ['info' => $buyRequest, 'product' => $product]
                        );
                        //$quoteId = $this->cartManagement->createEmptyCart();
                        $quote = $this->checkoutSession->getQuote();
                        //$quote = $this->checkoutSessionFactory->create()->getQuote();
                        //$quote = $this->quote->create(); // Create Quote Object
                        //echo $quote->getId(); exit;
                        if ($quote && $quote->getId()) {
                            $quoteId = $quote->getId();
                        } else {
                            $quoteId = $this->cartManagement->createEmptyCart();
                        }
                        $currentQuote = $this->quoteRepository->getActive($quoteId);
                        $currentQuote->setStore($this->storeManager->getStore());
                        if ($isLoggedIn) {
                            $customerId = $this->customerSession->getCustomer()->getId();
                            $customer = $this->customerRepository->getById($customerId);
                            $currentQuote->assignCustomer($customer);
                            $currentQuote->setCustomerIsGuest(0);
                        } else {
                            $currentQuote->setCustomerIsGuest($currentQuote->getCustomerIsGuest());
                        }
                        $currentQuote->addProduct($product, $params);
                        if (isset($data['outstanding_bill_amount']) && $data['outstanding_bill_amount'] > 0) {
                            $outstandingBillProduct = $this->productRepository->getById($outstandingBillProductId);
                            $outstandingBillBuyRequest = [
                                'product' => $outstandingBillProductId,
                                'qty' => 1
                            ];
                            $outstandingBillParams = new \Magento\Framework\DataObject($outstandingBillBuyRequest);
                            $currentQuote->addProduct($outstandingBillProduct, $outstandingBillParams);
                        }
                        
                        $currentQuote->collectTotals()->save();
                        $this->checkoutSession->replaceQuote($currentQuote);

                        $result = [];
                        $result['quote_id'] = $currentQuote->getId();

                        $message = __('You added %1 to your shopping cart.', $product->getName());
                        $resultJson->setData(
                            [
                                "success" => true,
                                "message" => $message,
                                "result" => $result
                            ]
                        );
                    } else {
                        $resultJson->setData(
                            [
                                "success" => false,
                                "message" => __('Something went wrong while adding product to cart. Please try again later.'),
                                "result" => ''
                            ]
                        );
                    }
                } catch (LocalizedException $e) {
                    $this->logger->critical('AddByopToCart error');
                    $this->logger->critical($e);
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage(),
                            "result" => ''
                        ]
                    );
                } catch (\Exception $e) {
                    $this->logger->critical('AddByopToCart error');
                    $this->logger->critical($e);
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage(),
                            "result" => ''
                        ]
                    );
                }
           /* } else {
                $this->logger->info('AddByopToCart:: Invalid form key');
                $message = __('Invalid form key. Please refresh the page.');
                $this->messageManager->addErrorMessage($message);
                $resultJson->setData(
                    [
                        "success" => false,
                        "message" => $message
                    ]
                );
            }*/
        } else {
            $message = __('Something went wrong with your request. Please try again later.');
            $this->messageManager->addErrorMessage($message);
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => $message,
                    "result" => ''
                ]
            );
        }
        return $resultJson;
    }

    protected function _validatePostData($data)
    {
        $validate = true;
        if (isset($data['product_id']) && trim($data['product_id']) === '') {
            $validate = false;
        }
        return $validate;
    }

    public function emptyCart($excludeProductIds = [])
    {
        $output = false;
        $quote = $this->checkoutSession->getQuote();
        $includeProductIds = [];
        if ($quote->getItemsCount() > 0) {
            $checkoutQuoteItems = $quote->getAllItems();
            foreach ($checkoutQuoteItems as $checkoutQuoteItem) {
                $checkoutOptionCollection = $this->itemOptionCollectionFactory->create()->addItemFilter($checkoutQuoteItem);
                if($checkoutOptionCollection->getSize() > 0){
                    $checkoutOptions = $checkoutOptionCollection->getOptionsByItem($checkoutQuoteItem);
                    if ($checkoutOptions) {
                        $checkoutAdditionalOptions = [];
                        foreach ($checkoutOptions as $checkoutOption) {
                            if ($checkoutOption->getCode() == 'additional_options') {
                                $checkoutAdditionalOptions = $this->json->unserialize($checkoutOption->getValue());
                            }
                        }
                        if (count($checkoutAdditionalOptions) > 0) {
                            $checkoutValidatePostData = $this->validatePostData($checkoutAdditionalOptions);
                            if ($checkoutValidatePostData) {
                                $includeProductIds[] = $checkoutQuoteItem->getProductId();
                            }
                        }
                    }
                }
                $product = null;
                $product = $this->productRepository->getById($checkoutQuoteItem->getProduct()->getId());
                if ($product->getCustomAttribute('is_installment')) {
                    $attributeValueData = $product->getCustomAttribute('is_installment')->getValue();
                    if ($attributeValueData) {
                        $includeProductIds[] = $checkoutQuoteItem->getProductId();
                    }
                }
            }
        }

        if ($quote->getItemsCount() > 0) {
            foreach ($quote->getAllVisibleItems() as $item) {
                if (in_array($item->getProductId(), $includeProductIds)) {
                    $this->cartItemRepository->deleteById($quote->getId(), $item->getItemId());
                    $output = true;
                }
            }
            if ($output == false) {
                foreach ($quote->getAllVisibleItems() as $item) {
                    if (!in_array($item->getProductId(), $includeProductIds)) {
                        $output = true;
                    }
                }
            }
        } else {
            $output = true;
        }
        return $output;
    }

    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) !== '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) !== '')
            && (
                (isset($data['selected_number_price']) && trim($data['selected_number_price']['value']) !== '')
                || (isset($data['sim_type']) && trim($data['sim_type']['value']) !== '')
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
            )
        ) {
            $validate = true;
        }
        return $validate;
    }

    public function decodePrice($PriceStr)
    {
        $FinalPriceDeEncoding = str_rot13($PriceStr);
        $FinalPriceEncoding = base64_decode($FinalPriceDeEncoding);
        return $FinalPriceEncoding;
    }
}
