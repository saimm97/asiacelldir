<?php

namespace Asiacell\Onboarding\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\RequestInterface;
use Psr\Log\LoggerInterface;

class CheckPaymentType implements ObserverInterface
{
    public $request;
    public $logger;

    public $checkoutSession;

    public function __construct(
        RequestInterface $request,
        LoggerInterface $logger,
        \Magento\Checkout\Model\Session $checkoutSession
    ) {
        $this->request = $request;
        $this->logger = $logger;
        $this->checkoutSession = $checkoutSession;
    }

    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        $this->logger->info("CheckPaymentType");
        $params = $this->request->getParams();
        $plan_payment = isset($params['plan_payment']) ? $params['plan_payment'] : '';
        if ($plan_payment  != '') {
            $same_product = false;
            $quote = $this->checkoutSession->getQuote();
            if ($quote->getItemsCount() > 0) {
                foreach ($quote->getAllVisibleItems() as $item) {
                    $options =  $item->getBuyRequest();
                    $item_planpayment = isset($options['plan_payment']) ? $options['plan_payment'] : '';
                    if ($item_planpayment == $plan_payment) {
                        $same_product = true;
                        continue;
                    }
                }
                if ($same_product == true) {
                    throw new \Magento\Framework\Exception\LocalizedException(__('Please clear the cart and try again'));
                }
            }
        }
    }
}
