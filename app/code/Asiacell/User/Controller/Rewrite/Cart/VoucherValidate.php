<?php

namespace Asiacell\User\Controller\Rewrite\Cart;

use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Asiacell\User\Helper\Coupon as CouponConfiguration;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;

class VoucherValidate extends \Magento\Checkout\Controller\Cart\CouponPost implements CsrfAwareActionInterface, HttpPostActionInterface
{
    protected $generalConfigHelper;
    protected $escaper;
    private $jsonSerializer;
    public $couponConfiguration;

    public function __construct(
        \Magento\Framework\App\Action\Context              $context,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Checkout\Model\Session                    $checkoutSession,
        \Magento\Store\Model\StoreManagerInterface         $storeManager,
        \Magento\Framework\Data\Form\FormKey\Validator     $formKeyValidator,
        \Magento\Checkout\Model\Cart                       $cart,
        \Magento\SalesRule\Model\CouponFactory             $couponFactory,
        \Magento\Quote\Api\CartRepositoryInterface         $quoteRepository,
        GeneralConfig                                      $generalConfigHelper,
        Escaper                                            $escaper,
        JsonSerializer                                     $jsonSerializer,
        CouponConfiguration                               $couponConfiguration,
    ) {
        $this->generalConfigHelper = $generalConfigHelper;
        $this->escaper = $escaper;
        $this->jsonSerializer = $jsonSerializer;
        $this->couponConfiguration = $couponConfiguration;
        parent::__construct(
            $context,
            $scopeConfig,
            $checkoutSession,
            $storeManager,
            $formKeyValidator,
            $cart,
            $couponFactory,
            $quoteRepository
        );
    }

    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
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
        $voucherCode = $this->getRequest()->getParam('remove') == 1
            ? ''
            : trim($this->getRequest()->getParam('coupon_code', ''));
        $cartQuote = $this->cart->getQuote();
        $voucherValidateApi = $this->generalConfigHelper->getVoucherValidateApi();
        $voucherMerchantReference = $this->generalConfigHelper->getVoucherMerchantReference();
        $languageId = $this->generalConfigHelper->getLanguageNumber();
        $url = '/v1/apigee/services/eshretomor/validatecode' . '?serviceName=WAFA&code=' . $voucherCode . '&merchatId=' . $voucherMerchantReference . '&langId=' . $languageId . '&channel=ASIAMALL';
        $this->saveLog("This is the url".$url);
        $this->saveLog('In voucher validate');

        if ($voucherValidateApi === null || $voucherMerchantReference === null) {
            $this->messageManager->addSuccessMessage(__('Something went wrong while applying the voucher code.'));
            $this->saveLog('Admin configurations are not set ');
        } else {
            $this->saveLog("Admin configuration are set");
            if ($this->getRequest()->getParam('remove')) {
                $this->saveLog("Recieved a cancel request");
                $this->couponConfiguration->removeCoupon($cartQuote);
                $cartQuote->collectTotals()->save();
                $this->saveLog("Voucher removed from the quote");
                $this->messageManager->addSuccessMessage(__('Voucher removed successfully.'));
            } else {
                $this->saveLog("Calling Voucher API");
                $response = $this->generalConfigHelper->voucherApiCall($url);
                $this->saveLog("This is response from validate api");
                $this->saveLog($response);
                if ($response['error']) {
                    $this->messageManager->addSuccessMessage(__('Something went wrong while applying the voucher code.'));
                    $this->saveLog($response['error']);
                    $this->saveLog('API returned an error.');
                } else {
                    $response = $response['response'];
                    $response = json_decode($response, true);
                    if ($response['resultcode'] == 0) {
                        if ($response['Result']['Data']['StatusName'] == 'Not Used' && $response['Result']['Status'] == 'success') {
                            $coupon = $this->couponFactory->create();
                            $data = $response['Result']['Data'];
                            $coupon->load($data['VoucherCode'], 'code');
                            if ($coupon->getData() == []) {
                                $this->couponConfiguration->createCoupon($data["VoucherName"], $data["VoucherName"], $data['ValidFrom'], $data['ValidTo'], $data['VoucherValue'], $data['VoucherCode']);
                            }
                            $cartQuote->setCouponCode($data['VoucherCode'])->collectTotals();
                            $this->quoteRepository->save($cartQuote);
                            $this->_checkoutSession->getQuote()->setCouponCode($data['VoucherCode'])->save();
                            $this->messageManager->addSuccessMessage(
                                __(
                                    'You have used voucher code "%1".',
                                    $this->escaper->escapeHtml($voucherCode)
                                )
                            );
                        } else {
                            $this->messageManager->addSuccessMessage(
                                __(
                                    'This "%1" is already used.',
                                    $this->escaper->escapeHtml($voucherCode)
                                )
                            );
                        }
                    } else {
                        $this->messageManager->addSuccessMessage(
                            __(
                                'Voucher cannot be used "%1".',
                                $this->escaper->escapeHtml($voucherCode)
                            )
                        );
                    }

//                    if ($response['Status'] === "success") {
//                        $response = $response['Data'];
//                        if ($response['Valid']) {
//                            $coupon = $this->couponFactory->create();
//                            $coupon->load($response['VoucherCode'], 'code');
//                            if ($coupon->getData() == []) {
//                                $this->couponConfiguration->createCoupon($response["VoucherName"], $response["VoucherName"], $response['ValidFrom'], $response['ValidTo'], $response['VoucherValue'], $response['VoucherCode']);
//                            }
//                            $cartQuote->setCouponCode($response['VoucherCode'])->collectTotals();
//                            $this->quoteRepository->save($cartQuote);
//                            $this->_checkoutSession->getQuote()->setCouponCode($response['VoucherCode'])->save();
//                            $this->messageManager->addSuccessMessage(
//                                __(
//                                    'You have used voucher code "%1".',
//                                    $this->escaper->escapeHtml($voucherCode)
//                                )
//                            );
//                        } else {
//                            $this->messageManager->addNotice(__(
//                                $response['Reason']
//                            ));
//                        }
//                    } else {
//                        $this->messageManager->addNotice(
//                            __(
//                                'The voucher code "%1" is not valid.',
//                                $this->escaper->escapeHtml($voucherCode)
//                            )
//                        );
//                    }
                }
            }
        }

        return $this->_goBack('/checkout/cart');
    }

    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/VoucherValidateAPI.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Validate Api => ' . print_r($data, true));
    }
}
