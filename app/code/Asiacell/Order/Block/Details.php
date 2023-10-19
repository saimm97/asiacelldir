<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Order
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\Order\Block;

class Details extends \Magento\Sales\Block\Order\Totals
{
    /**
     * Checkout Session
     * @var \Magento\Checkout\Model\Session
     */
    protected $checkoutSession;

    /**
     * Customer Session
     * @var \Magento\Customer\Model\Session
     */
    protected $customerSession;

    /**
     * Sales Factory
     * @var \Magento\Sales\Model\OrderFactory
     */
    protected $_orderFactory;

    /**
     * Order Address
     * @var \Magento\Sales\Model\Order\Address\Renderer
     */
    protected $render;

    /**
     * Pricing Helper Data
     * @var \Magento\Framework\Pricing\Helper\Data
     */
    protected $formatPrice;
    private $productRepository;
    
    /**
     * @var CategoryFactory
     */
    protected $_categoryFactory;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * Order Details Constructor
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Magento\Sales\Model\OrderFactory $orderFactory
     * @param \Magento\Framework\View\Element\Template\Context $context
     * @param \Magento\Sales\Model\Order\Address\Renderer $render
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Pricing\Helper\Data $formatPrice
     * @param array $data
     */
    public function __construct(
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Sales\Model\OrderFactory $orderFactory,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Sales\Model\Order\Address\Renderer $render,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Pricing\Helper\Data $formatPrice,
        array $data = []
    ) {
        parent::__construct($context, $registry, $data);
        $this->checkoutSession = $checkoutSession;
        $this->customerSession = $customerSession;
        $this->_orderFactory = $orderFactory;
        $this->productRepository = $productRepository;
        $this->render = $render;
        $this->formatPrice = $formatPrice;
    }

    /**
     * Get last order id
     * @return string
     */
    public function getOrder()
    {
        return  $this->_order = $this->_orderFactory->create()->loadByIncrementId(
            $this->checkoutSession->getLastRealOrderId());
    }
    /**
     * Get Customer Id
     * @return string
     */
    public function getCustomerId()
    {
        return $this->customerSession->getCustomer()->getId();
    }

    /**
     * Render Block
     * @return string
     */
    public function getAdditionalInfoHtml()
    {
        return $this->_layout->renderElement('order.success.additional.info');
    }

    /**
     * Format Price
     *
     * @param float $value
     * @return float
     */
    public function formatPrice($value)
    {
        return $this->formatPrice->currency($value, true, false);
    }

    /**
     * Get Re-Order
     * @return string
     */
    public function getReorder()
    {
        $order = $this->getOrder();
        $orderID = $order -> getId();
        $reorder = $this->getBaseUrl().'sales/order/view/order_id/'.$orderID;
        return $reorder;
    }

    /**
     * Get Print Order
     * @return string
     */
    public function getPrint()
    {
        $order = $this->getOrder();
        $orderID = $order -> getId();
        $print = $this->getBaseUrl().'sales/order/print/order_id/'.$orderID;
        return $print;
    }

    /**
     * Can View Re-Order
     * @return bool
     */
    public function canViewReorder()
    {
        if ($this->getOrder() && $this->getCustomerId()) {
            return true;
        }
            return false;
    }

    /**
     * Can View Print Order
     * @return bool
     */
    public function canViewPrint()
    {
        if ($this->getOrder() &&  $this->getCustomerId()) {
            return true;
        }
            return false;
    }

    /**
     * Format Shipping Address
     * @return string
     */
    public function formatShipping()
    {
        $order = $this->getOrder();
        if ($order->getShippingAddress()) {
            return $this->render->format($order->getShippingAddress(), 'html');
        }
            return false;
    }

    /**
     * Format Billing Address
     * @return string
     */
    public function formatBilling()
    {
            $order = $this->getOrder();
            return $this->render->format($order->getBillingAddress(), 'html');
    }

    public function loadProduct($sku)
    {
        return $this->productRepository->get($sku);
    }
    /**
     * Format date
     *
     * @param string $date
     * @param string $format
     * @param bool $showTime
     * @param string $timezone
     * @param string $pattern
     * @return string
     */
    public function formatDate(
        $date = null,
        $format = \IntlDateFormatter::SHORT,
        $showTime = false,
        $timezone = null,
        $pattern = 'd MMM Y'
    ) {

            $date = $date instanceof \DateTimeInterface;
            return $this->_localeDate->formatDateTime(
                $date,
                $format,
                $showTime ? $format : \IntlDateFormatter::NONE,
                null,
                $timezone,
                $pattern
            );
    }

    /**
     * Return Opptions Configurable Product
     *
     * @param object $item
     * @return array
     */
    public function getItemOptions($item)
    {
        $result = [];
        $option = $item->getProductOptions();
        if ($option) {
            if (isset($option['options'])) {
                    $result = array_merge($result, $option['options']);
            }
            if (isset($option['additional_options'])) {
                    $result = array_merge($result, $option['additional_options']);
            }
            if (isset($option['attributes_info'])) {
                    $result = array_merge($result, $option['attributes_info']);
            }
        }
        return $result;
    }

    /**
     * Return Opptions Bundle Product
     *
     * @param object $item
     * @return array
     */
    public function getBundleItemOptions($item)
    {
        $result = [];
        $option = $item->getProductOptions();
        if ($option) {
            if (isset($option['bundle_options'])) {
                $result = array_merge($result, $option['bundle_options']);
            }
        }
        return $result;
    }

    /**
     * Return list of bank email
     */
    public function getBankEmail()
    {
        $customerBankDetails = $this->customerSession->getCustomData();
        if (isset($customerBankDetails['bank_email'])) {
            return $customerBankDetails['bank_email'];
        } else {
            return '';
        }
    }
}
