<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\Customcheckout\Controller\Index;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;
class Customcoupon extends \Magento\Framework\App\Action\Action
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
        $this->cart=$cart;
        $this->couponFactory = $couponFactory;
        return parent::__construct($context);
    }

    public function execute()
    {
       $couponCode = $this->getRequest()->getParam('remove') == 1
            ? ''
            : trim($this->getRequest()->getParam('coupon_code'));

        $cartQuote = $this->cart->getQuote();
        $oldCouponCode = $cartQuote->getCouponCode();

        $coupon=$cartQuote->getCouponCode();
        $discount=$cartQuote->getsSubtotalWithDiscount();

        $codeLength = strlen($couponCode);
        if (!$codeLength && !strlen($oldCouponCode)) {
            //return $this->_goBack();
        }

        try {
            $isCodeLengthValid = $codeLength && $codeLength <= \Magento\Checkout\Helper\Cart::COUPON_CODE_MAX_LENGTH;

            $itemsCount = $cartQuote->getItemsCount();
            if ($itemsCount) {
                $cartQuote->getShippingAddress()->setCollectShippingRates(true);
                $cartQuote->setCouponCode($isCodeLengthValid ? $couponCode : '')->collectTotals();
                $this->quoteRepository->save($cartQuote);
            }

            if ($codeLength) {
                $escaper = $this->_objectManager->get(\Magento\Framework\Escaper::class);
                $coupon = $this->couponFactory->create();
                $coupon->load($couponCode, 'code');
                if (!$itemsCount) {
                    if ($isCodeLengthValid && $coupon->getId()) {
                        $this->_checkoutSession->getQuote()->setCouponCode($couponCode)->save();
                        /*$this->messageManager->addSuccessMessage(
                            __(
                                'You used coupon code "%1".',
                                $escaper->escapeHtml($couponCode)
                            )
                        );*/
                        //echo 'You used coupon code "%1".';
                        $coupon=$cartQuote->getCouponCode();
                        $discount = $cartQuote->getBaseSubtotal() - $cartQuote->getSubtotalWithDiscount();
                        /* $response = ['success' => 1, 'message' => 'You used coupon code "'.$couponCode.'".','couponcode' =>$coupon, 'discount' =>$discount]; */
                        $response = ['success' => 1, 'message' => __('You used coupon code "%1".',$escaper->escapeHtml($couponCode)),'couponcode' =>$coupon, 'discount' =>$discount];
                        echo json_encode($response);
                    } else {
                        /*$this->messageManager->addErrorMessage(
                            __(
                                'The coupon code "%1" is not valid.',
                                $escaper->escapeHtml($couponCode)
                            )
                        );*/
                        //echo 'The coupon code "%1" is not valid.';
                        $response = ['success' => 0, 'message' => __('The coupon code is not valid.')];
                        echo json_encode($response);
                    }
                } else {
                    if ($isCodeLengthValid && $coupon->getId() && $couponCode == $cartQuote->getCouponCode()) {
                        /*$this->messageManager->addSuccessMessage(
                            __(
                                'You used coupon code "%1".',
                                $escaper->escapeHtml($couponCode)
                            )
                        );*/
                        //echo 'You used coupon code "%1".';
                        $coupon=$cartQuote->getCouponCode();
                        $discount = $cartQuote->getBaseSubtotal() - $cartQuote->getSubtotalWithDiscount();
                        /* $response = ['success' => 1, 'message' => 'You used coupon code "'.$couponCode.'".','couponcode' =>$coupon, 'discount' =>$discount]; */
                        $response = ['success' => 1, 'message' =>  __('You used coupon code "%1".',$escaper->escapeHtml($couponCode)),'couponcode' =>$coupon, 'discount' =>$discount];
                        echo json_encode($response);
                    } else {
                        /*$this->messageManager->addErrorMessage(
                            __(
                                'The coupon code "%1" is not valid.',
                                $escaper->escapeHtml($couponCode)
                            )
                        );*/
                        //echo 'The coupon code "%1" is not valid.';
                        $response = ['success' => 0, 'message' => __('The coupon code is not valid.')];
                        echo json_encode($response);
                    }
                }
            } else {
                //$this->messageManager->addSuccessMessage(__('You canceled the coupon code.'));
                //echo 'You canceled the coupon code.';
                $response = ['success' => 1, 'message' => __('You canceled the coupon code.')];
                return json_encode($response);
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            //echo 'We cannot apply the coupon code.';
            $response = ['success' => 0, 'message' => __('We cannot apply the coupon code.')];
            echo json_encode($response);
            //$this->messageManager->addErrorMessage(__('We cannot apply the coupon code.'));
            $this->_objectManager->get(\Psr\Log\LoggerInterface::class)->critical($e);
        }
       // return $this->_goBack();
       exit();
    }
}
