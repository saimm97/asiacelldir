<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Controller;

abstract class MainBalanceAbstract extends \Magento\Framework\App\Action\Action
{
    /**
     * @var \Magento\Checkout\Model\Session
     */
    protected $_checkoutSession;

    /**
     * @var \Magento\Sales\Model\OrderFactory
     */
    protected $_orderFactory;

    /**
     * @var \Magento\Customer\Model\Session
     */
    protected $_customerSession;

    /**
     * @var \Magento\Quote\Api\CartRepositoryInterface
     */
    protected $_quoteRepository;
    
    /**
     * @var \Psr\Log\LoggerInterface
     */
    protected $_logger;

    /**
     * @var \Magento\Quote\Model\Quote
     */
    protected $_quote;

    /**
     * @var \Asiacell\MainBalance\Model\MainBalance
     */
    protected $_mainBalancePaymentMethod;

    /**
     * @var \Asiacell\MainBalance\Helper\MainBalanceHelper
     */
    protected $_mainBalanceHelper;

    /**
     * @var \Magento\Quote\Api\CartManagementInterface
     */
    protected $_cartManagement;

    /**
     * @var \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory
     */
    protected $_resultJsonFactory;

    /**
     * @var \Magento\Framework\App\Config\ScopeConfigInterface
     */
    protected $_scopeConfigInterface;

    /**
     * @var \Magento\Framework\Encryption\EncryptorInterface
     */
    protected $_encryptorInterface;

    /**
     * @var \Magento\Framework\Exception\LocalizedException
     */
    protected $_localizedException;

    /**
     * @var \Asiacell\MainBalance\Model\Comment
     */
    protected $_comment;

    /**
     * @var \Asiacell\MainBalance\Model\MainBalanceTxn
     */
    protected $_mainBalanceTxn;

    /**
     * @var \Magento\Framework\Serialize\Serializer\Json
     */
    protected $_json;

    /**
     * @var \Magento\Framework\Serialize\Serializer\Json
     */
    protected $_countryFactory;

    /**
     * @var \Magento\Sales\Api\Data\OrderInterfaceFactory
     */
    protected $_orderRepository;

    /**
     * @var \Magento\SalesRule\Api\RuleRepositoryInterface
     */
    protected $_ruleFactory;

    /**
     * @var \Magento\Customer\Api\CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var \Magento\Customer\Model\Customer
     */
    protected $_customerModel;

    /**
     * @var \Magento\Sales\Model\Service\InvoiceService
     */
    protected $_invoiceService;
    
    /**
     * @var \Magento\Framework\DB\Transaction
     */
    protected $_transaction;
    
    /**
     * @var \Magento\Sales\Model\Order\Email\Sender\InvoiceSender
     */
    protected $_invoiceSender;

    /**
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Quote\Api\CartRepositoryInterface $quoteRepository
     * @param \Magento\Sales\Model\OrderFactory $orderFactory
     * @param \Psr\Log\LoggerInterface $logger
     * @param \Asiacell\MainBalance\Model\MainBalance $mainBalancePaymentMethod
     * @param \Asiacell\MainBalance\Helper\MainBalanceHelper $mainBalanceHelper
     * @param \Magento\Quote\Api\CartManagementInterface $cartManagement
     * @param \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfigInterface
     * @param \Magento\Framework\Encryption\EncryptorInterface $encryptorInterface
     * @param \Magento\Framework\Exception\LocalizedException $localizedException
     * @param \Asiacell\MainBalance\Model\Comment $comment
     * @param \Asiacell\MainBalance\Model\MainBalanceTxn $mainBalanceTxn
     * @param \Magento\Framework\Serialize\Serializer\Json $json
     * @param \Magento\Directory\Model\CountryFactory $countryFactory
     * @param \Magento\Sales\Api\Data\OrderInterfaceFactory
     * @param \Magento\SalesRule\Api\RuleRepositoryInterface
     * @param \Magento\Customer\Api\CustomerRepositoryInterface
     * @param \Magento\Customer\Model\Customer
     * @param \Magento\Sales\Model\Service\InvoiceService $invoiceService
     * @param \Magento\Sales\Model\Order\Email\Sender\InvoiceSender $invoiceSender
     * @param \Magento\Framework\DB\Transaction $transaction
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Quote\Api\CartRepositoryInterface $quoteRepository,
        \Magento\Sales\Model\OrderFactory $orderFactory,
        \Psr\Log\LoggerInterface $logger,
        \Asiacell\MainBalance\Model\MainBalance $mainBalancePaymentMethod,
        \Asiacell\MainBalance\Helper\MainBalanceHelper $mainBalanceHelper,
        \Magento\Quote\Api\CartManagementInterface $cartManagement,
        \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfigInterface,
        \Magento\Framework\Encryption\EncryptorInterface $encryptorInterface,
        \Magento\Framework\Exception\LocalizedException $localizedException,
        \Asiacell\MainBalance\Model\Comment $comment,
        \Asiacell\MainBalance\Model\MainBalanceTxn $mainBalanceTxn,
        \Magento\Framework\Serialize\Serializer\Json $json,
        \Magento\Directory\Model\CountryFactory $countryFactory,
        \Magento\Sales\Api\Data\OrderInterfaceFactory $orderInterfaceFactory,
        \Magento\SalesRule\Api\RuleRepositoryInterface $ruleFactory,
        \Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface,
        \Magento\Customer\Model\Customer $customerModel,
        \Magento\Sales\Model\Service\InvoiceService $invoiceService,
        \Magento\Sales\Model\Order\Email\Sender\InvoiceSender $invoiceSender,
        \Magento\Framework\DB\Transaction $transaction
    ) {
        $this->_customerSession = $customerSession;
        $this->_checkoutSession = $checkoutSession;
        $this->_orderFactory = $orderFactory;
        $this->_orderRepository = $orderInterfaceFactory;
        $this->_mainBalancePaymentMethod = $mainBalancePaymentMethod;
        $this->_mainBalanceHelper = $mainBalanceHelper;
        $this->_resultJsonFactory = $resultJsonFactory;
        $this->_quoteRepository = $quoteRepository;
        $this->_cartManagement = $cartManagement;
        $this->_scopeConfigInterface = $scopeConfigInterface;
        $this->_encryptorInterface = $encryptorInterface;
        $this->_localizedException = $localizedException;
        $this->_comment = $comment;
        $this->_mainBalanceTxn = $mainBalanceTxn;
        $this->_logger = $logger;
        $this->_json = $json;
        $this->_countryFactory = $countryFactory;
        $this->_ruleFactory = $ruleFactory;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->_customerModel = $customerModel;
        $this->_invoiceService  = $invoiceService;
        $this->_invoiceSender   = $invoiceSender;
        $this->_transaction     = $transaction;
        parent::__construct($context);
    }

    /**
     * Instantiate quote and checkout
     *
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function initCheckout()
    {
        $quote = $this->getQuote();
        if (!$quote->hasItems() || $quote->getHasError()) {
            $this->getResponse()->setStatusHeader(403, '1.1', 'Forbidden');
            throw new \Magento\Framework\Exception\LocalizedException(__('We can\'t initialize checkout.'));
        }
    }

    /**
     * Cancel order, return quote to customer
     *
     * @param string $errorMsg
     * @return false|string
     */
    protected function _cancelPayment($errorMsg = '')
    {
        $gotoSection = false;
        $this->_mainBalanceHelper->cancelCurrentOrder($errorMsg);
        if ($this->_checkoutSession->restoreQuote()) {
            //Redirect to payment step
            $gotoSection = 'paymentMethod';
        }

        return $gotoSection;
    }

    /**
     * Get order object
     *
     * @return \Magento\Sales\Model\Order
     */
    protected function getOrder()
    {
        return $this->_orderFactory->create()->loadByIncrementId(
            $this->_checkoutSession->getLastRealOrderId()
        );
    }

    /**
     * Get Quote object
     *
     * @return \Magento\Quote\Model\Quote
     */
    protected function getQuote()
    {
        if (!$this->_quote) {
            $this->_quote = $this->_checkoutSession->getQuote();
        }
        return $this->_quote;
    }
}
