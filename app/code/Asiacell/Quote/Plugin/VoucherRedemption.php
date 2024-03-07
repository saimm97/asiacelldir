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
        $this->saveLog("In Voucher Redemption File"); 
		$this->saveLog("Coupon Code ".$cart->getQuote()->getCouponCode());
        if ($cart->getQuote()->getCouponCode() != '') {
            $coupon = $this->_couponFactory->create();
            $this->saveLog("Voucher code is applied in the quote");
            $VoucherCode = $cart->getQuote()->getCouponCode();
            $coupon->load($VoucherCode, 'code');
            $requestData = [
            "serviceName"=>"WAFA",
            "code"=> $VoucherCode,
            "merchatId"=> $this->generalConfigHelper->getVoucherMerchantReference(),
            "authorizedBy"=> "NULL",
            "noted"=>"NULL",
            "langId"=>$this->generalConfigHelper->getLanguageNumber(),
            "channel"=>"ASIAMALL"
            ];
            $this->saveLog("This is the request data for voucher redemption");
            $this->saveLog($requestData);
            $requestData = json_encode($requestData);
           $this->saveLog("This is the url for voucher repemtion api");
           $this->saveLog($this->generalConfigHelper->getVoucherBurnApi());
            $response =$this->generalConfigHelper->voucherApiCall($this->generalConfigHelper->getVoucherBurnApi(),$requestData);
            $this->saveLog("This is response after burn api call");
            $this->saveLog($response);
            if ($response['error']) {
                $this->couponConfiguration->removeCoupon($cart->getQuote());
                $cart->getQuote()->collectTotals()->save();
                $this->couponConfiguration->deleteCoupon($VoucherCode);
                $this->saveLog("Burn api returned an error");
                $this->saveLog($response['error']);
                throw new LocalizedException(__("Something went wrong while redeeming the voucher."));
            } else {
                $this->saveLog("Error not recieved in response");
                $response = $response['response'];
                $response = json_decode($response, true);
                //Failure response
//                $failure_response = [
//                    "resultcode" => -2001,
//                    "resultdesc" => "failure",
//                    "Id" => "7601a55849b546458a63cbd8d37b63f2",
//                    "Result" => [
//                        "resultcode" => 100,
//                        "resultdesc" => "failure",
//                        "Status" => null,
//                        "Message" => null,
//                        "Data" => null,
//                        "AuthorizedBy" => "NULL",
//                        "Note" => null,
//                        "LogId" => null,
//                        "StatusCode" => null,
//                        "Channel" => "ASIAMALL"
//                    ]
//                ];
                if ($response['resultcode'] != 0) {
                    $this->saveLog("Voucher is not valid now");
                    $this->saveLog($response);
                    $this->couponConfiguration->removeCoupon($cart->getQuote());
                    $cart->getQuote()->collectTotals()->save();
                    $this->couponConfiguration->deleteCoupon($VoucherCode);
                    $this->saveLog("Coupon deleted from admin panel");
                    throw new LocalizedException(__('Voucher is alredy burned/used earlier. It will get remove from cart.'));
                } else {
                    $this->saveLog("Voucher redeemed successfully");
                }
            }
        }
        else{
            $this->saveLog("Coupon is not applied");
        }
    }
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/VoucherValidateAPI.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Voucher Repemption Api => ' . print_r($data, true));
    }
}
