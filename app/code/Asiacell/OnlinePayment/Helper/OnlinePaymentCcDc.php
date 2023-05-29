<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Sales\Model\Order;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;

/**
 * OnlinePaymentCcDc Helper
 */
class OnlinePaymentCcDc extends AbstractHelper
{
    const ONLINE_PAYMENT_ENVIRONMENT = 'payment/online_payment_cc_dc/environment';

    const ONLINE_PAYMENT_PORT = 'payment/online_payment_cc_dc/port';

    const ONLINE_PAYMENT_MERCHANT_API_KEY = 'payment/online_payment_cc_dc/merchant_api_key';

    /**
     * @var \Magento\Checkout\Model\Session
     */
    protected $session;

    /**
     * @var \Magento\Quote\Model\Quote
     */
    protected $quote;

    /**
     * @var \Magento\Quote\Model\QuoteManagement
     */
    protected $quoteManagement;

    /**
     * @param Context $context,
     * @param \Magento\Checkout\Model\Session $session,
     * @param \Magento\Quote\Model\Quote $quote,
     * @param \Magento\Quote\Model\QuoteManagement $quoteManagement 
     */
    public function __construct(
        Context $context,
        \Magento\Checkout\Model\Session $session,
        \Magento\Quote\Model\Quote $quote,
        \Magento\Quote\Model\QuoteManagement $quoteManagement,
    ) {
        $this->session = $session;
        $this->quote = $quote;
        $this->quoteManagement = $quoteManagement;
        parent::__construct($context);
    }

    /**
     * Cancel current order
     *
     * @param string $comment
     * @return boolean
     */
    public function cancelCurrentOrder($comment)
    {
        $order = $this->session->getLastRealOrder();
        if ($order->getId() && $order->getState() != Order::STATE_CANCELED) {
            $order->registerCancellation($comment)->save();
            return true;
        }
        return false;
    }

    /**
     * Restore quote items
     *
     * @return boolean
     */
    public function restoreQuote()
    {
        return $this->session->restoreQuote();
    }

    /**
     * get URL
     *
     * @return URL
     */
    public function getUrl($route, $params = [])
    {
        return $this->_getUrl($route, $params);
    }

    /**
     * get online payment environment mode
     * 
     * @return string
     */
    public function getPaymentEnvironment()
    {
        $paymentEnvironmentValue = $this->scopeConfig->getValue(self::ONLINE_PAYMENT_ENVIRONMENT,ScopeInterface::SCOPE_STORE);
        return $paymentEnvironmentValue;
    }
    
    /**
     * get online payment port
     * 
     * @return string
     */
    public function getPaymentPort()
    {
        $paymentPort = $this->scopeConfig->getValue(self::ONLINE_PAYMENT_PORT,ScopeInterface::SCOPE_STORE);
        return $paymentPort;
    }

    /**
     * get online payment merchant api key
     * 
     * @return string
     */
    public function getPaymentMerchantApiKey()
    {
        $paymentMerchantApi = $this->scopeConfig->getValue(self::ONLINE_PAYMENT_MERCHANT_API_KEY,ScopeInterface::SCOPE_STORE);
        return $paymentMerchantApi;
    }
}
