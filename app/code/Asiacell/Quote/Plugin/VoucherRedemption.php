<?php

namespace Asiacell\Quote\Plugin;

use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Asiacell\User\Helper\Coupon as CouponConfiguration;
use Magento\Checkout\Api\PaymentInformationManagementInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Api\Data\PaymentInterface;

/**
 * Class PlaceOrderValidationCheck
 */
class VoucherRedemption
{
    /**
     * Validate order submitting
     *
     * @param PaymentInformationManagementInterface $subject
     * @param int $cartId
     * @param PaymentInterface $paymentMethod
     * @param AddressInterface|null $billingAddress
     * @return void
     * @throws LocalizedException
     *
     */
    public $couponConfiguration;
    protected $generalConfigHelper;
    protected $_couponFactory;

    public function __construct(
        GeneralConfig  $generalConfigHelper,
        CouponConfiguration$couponConfiguration,
        \Magento\SalesRule\Model\CouponFactory  $couponFactory,
    ) {
        $this->generalConfigHelper = $generalConfigHelper;
        $this->couponConfiguration = $couponConfiguration;
        $this->_couponFactory = $couponFactory;

    }
    public function beforeSavePaymentInformationAndPlaceOrder(
        PaymentInformationManagementInterface $subject,
        $cartId,
        PaymentInterface $paymentMethod,
        AddressInterface $billingAddress = null
    ) {

        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $cart = $objectManager->get('\Magento\Checkout\Model\Cart');
        if ($cart->getQuote()->getCouponCode() != '') {
            $coupon = $this->_couponFactory->create();
            $VoucherCode = $cart->getQuote()->getCouponCode();
            $coupon->load($VoucherCode, 'code');
            $requestData = [
            "Code"=> $VoucherCode,
            "MerchantRef"=> $this->generalConfigHelper->getVoucherMerchantReference(),
            "AuthorizedBy"=> "Ahmad",
            "Note"=>"Testing"
            ];
            $requestData = json_encode($requestData);
            $response =$this->generalConfigHelper->voucherApiCall($requestData,'/api/External/RedeemVoucher');
            if ($response['error']) {
                $this->couponConfiguration->removeCoupon($cart->getQuote());
                $cart->getQuote()->collectTotals()->save();
                $this->couponConfiguration->deleteCoupon($VoucherCode);
                throw new LocalizedException(__("Something went wrong while redeeming the voucher."));
            } else {
                $response = $response['response'];
                $response = json_decode($response, true);
                //for positive scenario testing
//                $response = [
//                    "Status"=>"Success",
//                    "Message"=> "voucherRedeemed",
//                    "Data"=> null,
//                    "LogId"=> null,
//                    "StatusCode"=> null,
//                ];

                if ($response['Status'] == 'error') {
                    $this->couponConfiguration->removeCoupon($cart->getQuote());
                    $cart->getQuote()->collectTotals()->save();
                    $this->couponConfiguration->deleteCoupon($VoucherCode);
                    throw new LocalizedException(__($response['Message']));
                }
            }
        }
    }
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/VoucherRedeem.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Validate Api => ' . print_r($data, true));
    }
}
