<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Sales\Model\Order;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Locale\Resolver;

/**
 * MainBalanceHelper class
 */
class MainBalanceHelper extends AbstractHelper
{
    const MAIN_BALANCE_API_URL = 'payment/main_balance/balance_api_url';
    const MAIN_BALANCE_CHANNEL_ID = 'payment/main_balance/channel_id';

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
     * @var StoreManagerInterface 
     */
    protected $_storeManager;

    /**
     * @var ScopeConfigInterface
     */
    protected $_scopeConfig;

    /**
     * @var Resolver
     */
    protected $_resolver;

    /**
     * @param Context $context,
     * @param \Magento\Checkout\Model\Session $session,
     * @param \Magento\Quote\Model\Quote $quote,
     * @param \Magento\Quote\Model\QuoteManagement $quoteManagement 
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Context $context,
        \Magento\Checkout\Model\Session $session,
        \Magento\Quote\Model\Quote $quote,
        \Magento\Quote\Model\QuoteManagement $quoteManagement,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        Resolver $resolver
    ) {
        $this->session = $session;
        $this->quote = $quote;
        $this->quoteManagement = $quoteManagement;
        $this->_storeManager = $storeManager;
        $this->_scopeConfig = $scopeConfig;
        $this->_resolver = $resolver;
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
     * Return main balance api url
     */
    public function getMainBalanceApiUrl()
    {
        return $this->_scopeConfig->getValue(
            self::MAIN_BALANCE_API_URL,
            ScopeInterface::SCOPE_STORE,
            $this->_storeManager->getStore()->getId()
        );
    }

    /**
     * Return main balance channel id
     */
    public function getMainBalanceChannelId()
    {
        return $this->_scopeConfig->getValue(
            self::MAIN_BALANCE_CHANNEL_ID,
            ScopeInterface::SCOPE_STORE,
            $this->_storeManager->getStore()->getId()
        );
    }

    /**
     * Return language code
     */
    public function getLanguageCode()
    {
        $currentLocaleCode = $this->_resolver->getLocale();
        $languageCode = strstr($currentLocaleCode, '_', true);
        if ($languageCode === 'en') {
            return "EN";
        } else if ($languageCode === 'ar') {
            return "AR";
        } else if ($languageCode === 'ku') {
            return "KU";
        } else {
            return 'Other';
        }
        return $languageCode;
    }
}
