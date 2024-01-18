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

        if ($voucherValidateApi === null || $voucherMerchantReference === null) {
            $this->messageManager->addErrorMessage(__('Something went wrong while applying the voucher code.'));
            $this->saveLog('Admin configurations are not set ');
        } else {
            if ($this->getRequest()->getParam('remove')) {
                $cartQuote->setvoucher_code(null);
                $cartQuote->setvoucher_discount(0.00);
                $this->couponConfiguration->removeCoupon($cartQuote);
                $cartQuote->collectTotals()->save();
                $this->messageManager->addSuccessMessage(__('Voucher removed successfully.'));
            } else {
                $response = $this->validateApiCall($voucherCode);
                if ($response['error']) {
                    $this->messageManager->addErrorMessage(__('Something went wrong while applying the voucher code.'));
                    $this->saveLog('API returned an error.');
                } else {
                    $response = $response['response'];
                    $response = json_decode($response, true);
                    if ($response['Status'] === "success") {
                        $response = $response['Data'];
                        if ($response['Valid']) {
                            $cartQuote->setvoucher_code($response['VoucherCode']);
                            $cartQuote->setvoucher_discount($response['VoucherValue']);
                            $coupon = $this->couponFactory->create();
                            $coupon->load($response['VoucherCode'], 'code');
                            if ($coupon->getData() == []) {
                                $this->couponConfiguration->createCoupon($response["VoucherName"], $response["VoucherName"], $response['ValidFrom'], $response['ValidTo'], $response['VoucherValue'], $response['VoucherCode']);
                            }
                            $cartQuote->setCouponCode($response['VoucherCode'])->collectTotals();
                            $this->quoteRepository->save($cartQuote);
                            $this->_checkoutSession->getQuote()->setCouponCode($response['VoucherCode'])->save();
                            $this->messageManager->addSuccessMessage(
                                __(
                                    'You have used voucher code "%1".',
                                    $this->escaper->escapeHtml($voucherCode)
                                )
                            );
                        } else {
                            $this->messageManager->addErrorMessage(__(
                                $response['Reason']
                            ));
                        }
                    } else {
                        $this->messageManager->addErrorMessage(
                            __(
                                'The voucher code "%1" is not valid.',
                                $this->escaper->escapeHtml($voucherCode)
                            )
                        );
                    }
                }
            }
        }

        return $this->_goBack('/checkout/cart');
    }

    public function validateApiCall($voucherCode)
    {
        $voucherValidateApi = $this->generalConfigHelper->getVoucherValidateApi();
        $voucherMerchantReference = $this->generalConfigHelper->getVoucherMerchantReference();
        $languageParams = $this->generalConfigHelper->getLanguageNumber();
        $requestData = [
            'Code' => $voucherCode,
            'MerchantRef' => $voucherMerchantReference
        ];
        $tokenResponse = $this->generalConfigHelper->getGeneratedVoucherToken();

        if ($tokenResponse['response'] !== null) {
            $authToken = "Bearer " . $tokenResponse['response'];
        } else {
            return ['error' => $tokenResponse['error'], 'response' => null];
        }
        $validateApiUrl =  $voucherValidateApi . '/api/External/ValidateVoucher' . '?langId=' . $languageParams;
        $requestData['Code'] = $voucherCode;
        $requestData['MerchantRef'] = $voucherMerchantReference;
        $requestDataJson = $this->jsonSerializer->serialize($requestData);
        $this->saveLog("This is request data");
        $this->saveLog($requestDataJson);
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $validateApiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => $requestDataJson,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json; charset=utf-8',
                'Authorization: ' . $authToken
            ],
        ]);

        $response = curl_exec($curl);
        $this->saveLog('Response Data Json');
        $this->saveLog($response);
        $error = curl_error($curl);
        curl_close($curl);
        if ($error) {
            $this->saveLog('Response Data Error');
            $this->saveLog($error);
        }
        if ($error) {
            return ['error' => $error, 'response' => null];
        }
        return ['error' => null, 'response' => $response];
    }

    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/VoucherValidateAPI.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Validate Api => ' . print_r($data, true));
    }
}
