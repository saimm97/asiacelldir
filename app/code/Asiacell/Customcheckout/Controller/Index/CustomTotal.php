<?php

namespace Asiacell\Customcheckout\Controller\Index;

use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Webkul\Marketplace\Helper\Data as MarketplaceHelperData;

class CustomTotal extends \Magento\Framework\App\Action\Action
{
    private $logger;

    private $formKeyValidator;

    private $serializer;
    
    private $quoteFactory;
    
    private $checkoutSession;

    private $marketplaceHelperData;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        PsrLoggerInterface $logger,
        Validator $formKeyValidator,
        Json $serializer,
        CartRepositoryInterface  $quoteFactory,
        CheckoutSession $checkoutSession,
        MarketplaceHelperData $marketplaceHelperData
    ) {
        $this->logger = $logger;
        $this->formKeyValidator = $formKeyValidator;
        $this->serializer = $serializer;
        $this->quoteFactory = $quoteFactory;
        $this->checkoutSession = $checkoutSession;
        $this->marketplaceHelperData = $marketplaceHelperData;
        parent::__construct($context);
    }

    public function execute()
    {
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if ($this->getRequest()->isPost()) {
            if ($this->formKeyValidator->validate($this->getRequest())) {
                try {
                    $response = [];
                    $paynowAmount = 0;
                    $paylaterAmount = 0;
                    $simPrice = 0;
                    $itemPrice = 0;
                    $hasProductBySeller = false;
                    $simReservationFee = 0;
                    $hasSimReservationFee = false;
                    $asiaCellItemPrice = 0;
                    $currentQuote = $this->checkoutSession->getQuote();
                    $shippingAmount = $currentQuote->getShippingAddress()->getShippingAmount();
                    $paymentMethod = $this->getRequest()->getParam('payment_method');
                    if ($currentQuote->getItemsCount() > 0) {
                        $checkoutQuoteItems = $currentQuote->getAllVisibleItems();
                        foreach ($checkoutQuoteItems as $checkoutQuoteItem) {
                            $isSimProduct = false;
                            $itemPrice += $checkoutQuoteItem->getRowTotal();
                            if ($checkoutQuoteItem->getData()) {
                                $options = $checkoutQuoteItem->getOptionByCode('additional_options');
                                if ($options && $options != '') {
                                    $row = $options->getData();
                                    if (isset($row['value'])) {
                                        $addition_data = $this->serializer->unserialize($row['value']);
                                        if (isset($addition_data['selected_number_full_price'])) {
                                            $simPrice = $addition_data['selected_number_full_price']['value'];
                                            $itemPrice -= $checkoutQuoteItem->getRowTotal();
                                            $isSimProduct = true;
                                        }
                                        if (isset($addition_data['selected_number_reserve'])) {
                                            $simReservationFee = $addition_data['selected_number_reserve']['value'];
                                            $hasSimReservationFee = true;
                                        }
                                    }
                                }
                            }
                            $sellerId = '';
                            $ownerId = '';
                             $checkoutQuoteItem->getProduct()->getId();
                           // echo "<br/>";
                            $marketplaceProduct = $this->marketplaceHelperData->getSellerProductDataByProductId($checkoutQuoteItem->getProduct()->getId());
                           // echo "<pre>";print_r($marketplaceProduct);
                            foreach ($marketplaceProduct as $value) {  //echo "<pre>";print_r($value);
                                 $sellerId = $value['seller_id'];
                                //if (isset($value['owner_id'])) {
                                 //   $ownerId = $value['owner_id'];
                                //}
                            }
                            if ($sellerId != "" ) {
                                $hasProductBySeller = true;
                            } else if (!$isSimProduct) {
                                $asiaCellItemPrice += $checkoutQuoteItem->getRowTotal();
                            }
                        }
                    }
                    $paynowAmount = $simPrice;
                    $paylaterAmount = $itemPrice + $shippingAmount;
                    if (!$hasProductBySeller && $asiaCellItemPrice > 0) {
                        $paynowAmount = $simPrice + $asiaCellItemPrice;
                        $paylaterAmount = $itemPrice + $shippingAmount - $asiaCellItemPrice;
                    }
                    if ($paymentMethod == 'cashondelivery' || $hasProductBySeller) {
                        $paynowAmount = 0;
                        $paylaterAmount = $simPrice + $itemPrice + $shippingAmount;
                    }
                    if ($hasSimReservationFee) {
                        $paynowAmount = $simReservationFee + $asiaCellItemPrice;
                        $paylaterAmount = $simPrice + $itemPrice + $shippingAmount - $asiaCellItemPrice;
                        if ($paymentMethod == 'cashondelivery') {
                            $paynowAmount = $simReservationFee;
                            $paylaterAmount = $simPrice + $itemPrice + $shippingAmount;
                        }
                    }
                    $response['asiasell_amount'] = $asiaCellItemPrice;
                    $response['paynow_amount'] = $paynowAmount;
                    $response['paylater_amount'] = $paylaterAmount;
                    $response['simPrice'] = $simPrice;
                    $response['itemPrice'] = $itemPrice;
                    $response['shippingAmount'] = $shippingAmount;
                    $response['paymentMethod'] = $paymentMethod;

                    $quote = $this->quoteFactory->get($currentQuote->getId());
                    $paynow_amount = $response['paynow_amount'];
                    $paylater_amount = $response['paylater_amount'];
                    $quote->setPaynowAmount($paynow_amount);
                    $quote->setPaylaterAmount($paylater_amount);
                    $quote->save();

                    $resultJson->setData(
                        [
                            "success" => true,
                            "message" => $response
                        ]
                    );
                } catch (LocalizedException $e) {
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                } catch (\Exception $e) {
                    $this->logger->critical('CustomTotal error');
                    $this->logger->critical($e);
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                }
            } else {
                $this->logger->info('CustomTotal:: Invalid form key');
                $message = __('Invalid form key. Please refresh the page.');
                $resultJson->setData(
                    [
                        "success" => false,
                        "message" => $message
                    ]
                );
            }
        } else {
            $this->logger->info('CustomTotal:: Something went wrong with your request');
            $message = __('Something went wrong with your request. Please try again later.');
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => $message
                ]
            );
        }

        return $resultJson;
    }
}
