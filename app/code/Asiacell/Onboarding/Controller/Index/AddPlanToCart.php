<?php

namespace Asiacell\Onboarding\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Http\Context as HttpContext;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Asiacell\Onboarding\Helper\Data;

class AddPlanToCart extends Action
{
    private $httpContext;

    private $logger;

    private $formKeyValidator;

    protected $messageManager;

    private $storeManager;

    private $checkoutSession;

    private $customerRepository;

    private $customerSession;

    private $cartItemRepository;

    private $cartManagement;

    private $quoteRepository;

    private $productRepository;

    private $helperData;

    private $quote;

    private $checkoutSessionFactory;
	
    public function __construct(
        Context $context,
        HttpContext $httpContext,
        PsrLoggerInterface $logger,
        Validator $formKeyValidator,
        ManagerInterface $messageManager,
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
        Data $helperData
    ) {
        $this->httpContext = $httpContext;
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
        $this->helperData = $helperData;
        parent::__construct($context);
    }

    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $validatePostData = $this->_validatePostData($data);
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if ($this->getRequest()->isPost() && $validatePostData) {
            //if ($this->formKeyValidator->validate($this->getRequest())) {
                try {
                    $outstandingBillProductId = $this->helperData->getConfigValue(Data::DISCOVERY_API_OUTSTANDINGBILLPRODUCTID);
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
                        $isLoggedIn = $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
                        //$quoteId = $this->cartManagement->createEmptyCart();
                        //$quote = $this->checkoutSession->getQuote();
                        //$quote = $this->checkoutSessionFactory->create()->getQuote();
                        $quote = $this->quote->create(); // Create Quote Object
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
        if ($quote->getItemsCount() > 0) {
            foreach ($quote->getAllVisibleItems() as $item) {
                if (!in_array($item->getProductId(), $excludeProductIds)) {
                    $this->cartItemRepository->deleteById($quote->getId(), $item->getItemId());
                    $output = true;
                }
            }
            if ($output == false) {
                foreach ($quote->getAllVisibleItems() as $item) {
                    if (in_array($item->getProductId(), $excludeProductIds)) {
                        $output = true;
                    }
                }
            }
        } else {
            $output = true;
        }

        return $output;
    }
}
