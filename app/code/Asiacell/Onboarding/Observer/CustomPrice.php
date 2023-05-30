<?php

namespace Asiacell\Onboarding\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\RequestInterface;
use Psr\Log\LoggerInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Pricing\Helper\Data;
use Ana\Onboarding\Helper\Data as OnboardingHelperData;

class CustomPrice implements ObserverInterface
{
    public $request;
    public $logger;
    public $serializer;
    public $priceHelper;
    public $productRepository;
    public $checkoutSession;
    public $cartItemRepository;
    public $quoteRepository;
    public $helperData;

    public function __construct(
        RequestInterface $request,
        LoggerInterface $logger,
        Json $serializer,
        Data $priceHelper,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Quote\Api\CartItemRepositoryInterface $cartItemRepository,
        \Magento\Quote\Api\CartRepositoryInterface $quoteRepository,
        OnboardingHelperData $helperData
    ) {
        $this->request = $request;
        $this->logger = $logger;
        $this->serializer = $serializer;
        $this->priceHelper = $priceHelper;
        $this->productRepository = $productRepository;
        $this->checkoutSession = $checkoutSession;
        $this->cartItemRepository = $cartItemRepository;
        $this->quoteRepository = $quoteRepository;
        $this->helperData = $helperData;
    }

    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        $final_price = '';
        $params = $this->request->getParams();
        $reqeustPost = $this->request->getPost();
        $this->logger->info(print_r($params, true));
        $item = $observer->getEvent()->getData('quote_item');
        $item = ($item->getParentItem() ? $item->getParentItem() : $item);
        $additionalOptions = array();
        if ($additionalOption = $item->getOptionByCode('additional_options')) {
            $additionalOptions = $this->serializer->unserialize($additionalOption->getValue());
        }
        $outstandingBillProductId = $this->helperData->getConfigValue(OnboardingHelperData::DISCOVERY_API_OUTSTANDINGBILLPRODUCTID);

        $plan_payment = isset($reqeustPost['plan_payment']) ? $reqeustPost['plan_payment'] : '';
        $custom_price = isset($reqeustPost['custom_price']) ? $reqeustPost['custom_price'] : '';
        $onboarding_type = isset($reqeustPost['onboarding_type']) ? $reqeustPost['onboarding_type'] : '';
		$plan_name = isset($reqeustPost['plan_name']) ? $reqeustPost['plan_name'] : '';
        $plan_description = isset($reqeustPost['plan_description']) ? $reqeustPost['plan_description'] : '';
        if ($plan_payment != '') {
            $additionalOptions['plan_payment'] = [
                'label' => 'Payment Type',
                'value' => $plan_payment
            ];
        }
        if ($onboarding_type != '') {
            $additionalOptions['onboarding_type'] = [
                'label' => 'Onboarding',
                'value' => $onboarding_type
            ];
        }
        if ($plan_payment == 'payinstallment') {
            $upfront_price = isset($reqeustPost['upfront_price']) ? $reqeustPost['upfront_price'] : '';
            $advance_price = isset($reqeustPost['advance_price']) ? $reqeustPost['advance_price'] : '';
            $deposit_price = isset($reqeustPost['deposit_price']) ? $reqeustPost['deposit_price'] : '';
            $advance_payment = isset($reqeustPost['advance_payment']) ? $reqeustPost['advance_payment'] : '';
            $selected_number = isset($reqeustPost['selected_number']) ? $reqeustPost['selected_number'] : '';
			$mobile_number = isset($reqeustPost['mobile_number']) ? $reqeustPost['mobile_number'] : '';
			if($selected_number == ''){ $selected_number = $mobile_number;}
            $selected_plan_id = isset($reqeustPost['plan_id']) ? $reqeustPost['plan_id'] : '';
			if($selected_plan_id == ''){ $selected_plan_id = isset($reqeustPost['selected_plan_id']) ? $reqeustPost['selected_plan_id'] : ''; }
			$plan_name = isset($reqeustPost['plan_name']) ? $reqeustPost['plan_name'] : '';
            $additionalSimNumbers = isset($reqeustPost['additional_sim_numbers']) ? $reqeustPost['additional_sim_numbers'] : '';
			if($plan_name != ''){
					$additionalOptions['plan_name'] = [
						'label' => 'Plan',
						'value' => $plan_name
					];
			}
            if($plan_description != ''){
                    $additionalOptions['plan_description'] = [
                        'label' => 'Description',
                        'value' => $plan_description
                    ];
            }
            if ($advance_payment != '') {
                $final_price = $advance_payment;
                $additionalOptions['advance_payments'] = [
                    'label' => 'You pay now',
                    'value' => $advance_payment
                ];
                $additionalOptions['advance_payments'] = [
                    'label' => 'You pay now',
                    'value' =>   $this->priceHelper->currency($advance_payment, true, false)
                ];
            }
            if ($upfront_price != '') {
                $additionalOptions['upfront_price'] = [
                    'label' => 'Upfront Price',
                    'value' => $upfront_price
                ];
            }
            if ($advance_price != '') {
                $additionalOptions['advance_price'] = [
                    'label' => 'Advance Price',
                    'value' => $advance_price
                ];
            }
            if ($deposit_price != '') {
                $additionalOptions['deposit_price'] = [
                    'label' => 'Deposit Price',
                    'value' => $deposit_price
                ];
            }
            if ($custom_price != '') {
                $additionalOptions['custom_price'] = [
                    'label' => 'You pay Monthly',
                    'value' =>   $this->priceHelper->currency($custom_price, true, false) . '/Month'
                ];
            }
            if ($selected_number != '') {	
                $additionalOptions['selected_number'] = [	
                    'label' => 'Number',	
                    'value' => $selected_number	
                ];
                $additionalOptions['sim_type'] = [
                    'label' => 'Sim Type',
                    'value' => 'physical'
                ];
            }
            if ($additionalSimNumbers != '') {
                $additionalOptions['additional_sim_numbers'] = [
                    'label' => 'Additional Sim Numbers',
                    'value' => $additionalSimNumbers
                ];
            }
            if ($selected_plan_id != '') {
                $additionalOptions['selected_plan_id'] = [
                    'label' => 'Plan Id',
                    'value' => $selected_plan_id
                ];
				/*$additionalOptions['product_purchase'] = [
                    'label' => 'Product Purchase',
                    'value' => 'Device with Plan'
                ];*/
            }
        }
        if ($plan_payment == 'payinstallment' || $plan_payment == 'ooredooadd') {
            $commitment = isset($reqeustPost['commitment']) ? $reqeustPost['commitment'] : '';
            if ($commitment != '') {
                $additionalOptions['commitment'] = [
                    'label' => 'Commitment',
                    'value' => $commitment
                ];
            }
            $portinNumber = isset($reqeustPost['portin_number']) ? $reqeustPost['portin_number'] : '';
            if ($portinNumber != '') {
                $additionalOptions['portin_number'] = [
                    'label' => 'Portin Number',
                    'value' => $portinNumber
                ];
            }
        }
        if ($plan_payment == 'ooredooadd') {
            $civilid = isset($reqeustPost['civilid']) ? $reqeustPost['civilid'] : '';
            if ($civilid != '') {
                $additionalOptions['civilid'] = [
                    'label' => 'Civil id',
                    'value' => $civilid
                ];
            }
            if ($custom_price != '') {
                $final_price = $custom_price;
            }
            $eligibility_selected_number = isset($reqeustPost['eligibility_selected_number']) ? $reqeustPost['eligibility_selected_number'] : '';
            if ($eligibility_selected_number != '') {
                $additionalOptions['eligibility_selected_number'] = [
                    'label' => 'Selected Number',
                    'value' => $eligibility_selected_number
                ];
            }
        }

        $this->logger->info(print_r($additionalOptions, true));
        if (count($additionalOptions) > 0) {
            $item->addOption(array(
                'product_id' => $item->getProductId(),
                'code' => 'additional_options',
                'value' => $this->serializer->serialize($additionalOptions)
            ));
        }
        if ($final_price != '') {
            $item->setCustomPrice($final_price); //set your price here
            $item->setOriginalCustomPrice($final_price);
            $item->getProduct()->setIsSuperMode(true);
        }

        try {
            $this->logger->info('customPricebillamount start');
            $currentQuote = $this->checkoutSession->getQuote();
            if (isset($reqeustPost['totalunbilledamount']) && $reqeustPost['totalunbilledamount'] > 0) {
                $isBillItem = 0;
                $outstandingBillAmount = $reqeustPost['totalunbilledamount'];
                $this->logger->info('outstandingBillAmount == '.$outstandingBillAmount);
                $quoteItems = $currentQuote->getAllVisibleItems();
                foreach ($quoteItems as $quoteItem) {
                    if ($quoteItem->getProductId() == $outstandingBillProductId) {
                        $isBillItem = 1;
                    }
                }

                $this->logger->info('isBillItem == '.$isBillItem);
                if (!$isBillItem) {
                    $outstandingBillProduct = $this->productRepository->getById($outstandingBillProductId);
                    $outstandingBillBuyRequest = [
                        'product' => $outstandingBillProductId,
                        'qty' => 1
                    ];
                    $outstandingBillParams = new \Magento\Framework\DataObject($outstandingBillBuyRequest);
                    $currentQuote->addProduct($outstandingBillProduct, $outstandingBillParams);
                    $currentQuote->collectTotals()->save();
                    $this->logger->info('outstandingBillProduct added');
                }

                $quoteItems = $currentQuote->getAllVisibleItems();
                foreach ($quoteItems as $quoteItem) {
                    if ($quoteItem->getProductId() == $outstandingBillProductId) {
                        $quoteItem = $quoteItem->getParentItem() ? $quoteItem->getParentItem() : $quoteItem;
                        $quoteItem->setCustomPrice($outstandingBillAmount);
                        $quoteItem->setOriginalCustomPrice($outstandingBillAmount);
                        $quoteItem->getProduct()->setIsSuperMode(true);
                        $this->logger->info('outstandingBillProduct price updated');
                    }
                }
            } else {
                /* $quoteItems = $currentQuote->getAllVisibleItems();
                foreach ($quoteItems as $quoteItem) {
                    if ($quoteItem->getProductId() == $outstandingBillProductId) {
                        $this->cartItemRepository->deleteById($currentQuote->getId(), $quoteItem->getItemId());
                        $this->logger->info('outstandingBillProduct removed');
                    }
                } */
            }
        } catch (\Exception $e) {
            $this->logger->critical('Ooredoo Onboarding CustomPrice error');
            $this->logger->critical($e);
        }
    }
}
