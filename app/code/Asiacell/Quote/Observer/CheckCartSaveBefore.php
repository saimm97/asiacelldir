<?php
namespace Asiacell\Quote\Observer;

use Magento\Framework\Event\ObserverInterface;

class CheckCartSaveBefore implements ObserverInterface
{
    private $quoteRepository;
    private $couponConfiguration;
    private $messageManager;
    protected $cart;
    protected $_redirect;
    protected $_url;
    protected $checkoutSession;

    public function __construct(
        \Magento\Quote\Api\CartRepositoryInterface $quoteRepository,
        \Asiacell\User\Helper\Coupon $couponConfiguration,
        \Magento\Framework\Message\ManagerInterface $messageManager,
        \Magento\Checkout\Model\Cart $cart,
        \Magento\Framework\UrlInterface $url,
        \Magento\Framework\App\Response\Http $redirect,
        \Magento\Checkout\Model\Session $checkoutSession,
    ) {
        $this->quoteRepository = $quoteRepository;
        $this->couponConfiguration = $couponConfiguration;
        $this->messageManager = $messageManager;
        $this->cart = $cart;
        $this->_url = $url;
        $this->_redirect = $redirect;
        $this->checkoutSession = $checkoutSession;
    }

    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        $event = $observer->getEvent();
        $quote = $this->cart->getQuote();
        if (isset($quote->getData()['coupon_code']) && $quote->getData()['coupon_code'] != null) {
            $id = $event->getData("item")['item_id'];
            $checkNormalProduct = false;
            $items = $quote->getAllVisibleItems();
            foreach ($items as $item) {
                if ($item->getData('item_id') != $id) {
                    $options = $item->getOptionByCode('additional_options');
                    if (!$options) {
                        $checkNormalProduct = true;
                    }
                }
            }
            if (!$checkNormalProduct) {
                $quote = $this->checkoutSession->getQuote();
                $this->couponConfiguration->removeCoupon($this->checkoutSession->getQuote());
                $this->checkoutSession->getQuote()->collectTotals()->save();
                $this->messageManager->addSuccessMessage(__('Voucher is removed.'));
//                $CustomRedirectionUrl = $this->_url->getUrl('/checkout/cart');
//                $this->_redirect->setRedirect($CustomRedirectionUrl);


            }
        }
        return $this;
    }
}
