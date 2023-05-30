<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\Customcheckout\Controller\Index;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;

class Customcouponremove extends \Magento\Framework\App\Action\Action
{

    protected $_pageFactory;
    /**
     * Sales quote repository
     *
     * @var \Magento\Quote\Api\CartRepositoryInterface
     */
    protected $quoteRepository;
    protected $cart;
    protected $checkoutSession;

    /**
     * Coupon factory
     *
     * @var \Magento\SalesRule\Model\CouponFactory
     */
    protected $couponFactory;

    /**
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     * @param \Magento\Checkout\Model\Cart $cart
     * @param \Magento\SalesRule\Model\CouponFactory $couponFactory
     * @param \Magento\Quote\Api\CartRepositoryInterface $quoteRepository
     * @codeCoverageIgnore
     */
   
     public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Checkout\Model\Cart $cart,
        \Magento\Quote\Api\CartRepositoryInterface  $quoteFactory,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        \Magento\SalesRule\Model\CouponFactory $couponFactory)
    {
        $this->_pageFactory = $pageFactory;
        $this->quoteRepository = $quoteFactory;
        $this->checkoutSession = $checkoutSession;
        $this->cart = $cart;
        $this->couponFactory = $couponFactory;
        return parent::__construct($context);
    }

    public function execute()
    {
       $couponCode = '';
            
        $cartQuote = $this->cart->getQuote();
        $oldCouponCode = $cartQuote->getCouponCode();

        
        try {
            //$isCodeLengthValid = $codeLength && $codeLength <= \Magento\Checkout\Helper\Cart::COUPON_CODE_MAX_LENGTH;

            $itemsCount = $cartQuote->getItemsCount();
            if ($itemsCount) {
                $cartQuote->getShippingAddress()->setCollectShippingRates(true);
                $cartQuote->setCouponCode($couponCode)->collectTotals();
                $this->quoteRepository->save($cartQuote);
            }

            
                $response = ['success' => true, 'message' => __('You canceled the coupon code.')];
                echo json_encode($response);
            
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            //echo 'We cannot apply the coupon code.';
            $response = ['success' => false, 'message' => 'We cannot apply the coupon code.'];
            echo json_encode($response);
            //$this->messageManager->addErrorMessage(__('We cannot apply the coupon code.'));
            $this->_objectManager->get(\Psr\Log\LoggerInterface::class)->critical($e);
        }
       // return $this->_goBack();
       exit();
    }
}
