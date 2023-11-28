<?php

namespace Asiacell\Onboarding\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\App\RequestInterface;

class SetPlanPrice implements ObserverInterface
{
    private $logger;

    private $request;

    public function __construct(
        PsrLoggerInterface $logger,
        RequestInterface $request
    ) {
        $this->logger = $logger;
        $this->request = $request;
    }

    public function execute(
        Observer $observer
    ) {
        try {
            $requestPost = $this->request->getPost();
            $planProductId = $requestPost['product_id'];
            $simOptionType = isset($requestPost['sim_option_type']) ? $requestPost['sim_option_type'] : '';

            $upfrontPrice = '';
            if (isset($requestPost['pay_type']) && $requestPost['pay_type'] == 'pay from balance') {
                //$upfrontPrice = isset($requestPost['full_price']) ? $requestPost['full_price'] : '';
                if (isset($requestPost['full_price']) && $requestPost['full_price'] !== '') {
                    $upfrontPrice = (float)$requestPost['full_price'];
                }
            } else {
                //$upfrontPrice = isset($requestPost['upfront_price']) ? $requestPost['upfront_price'] : '';
                if (isset($requestPost['upfront_price']) && $requestPost['upfront_price'] !== '') {
                    $upfrontPrice = (float)$requestPost['upfront_price'];
                }
            }

            if (isset($requestPost['pay_type']) && $requestPost['pay_type'] != '') {
                if ($simOptionType == 'reservation') {
                    $upfrontPrice = $requestPost['full_price'] + $requestPost['reservation_price'];
                }
                /*if (isset($requestPost['reservation_price']) && $requestPost['reservation_price'] !== '') {
                    $upfrontPrice = $requestPost['full_price'] + $requestPost['reservation_price'];
                }*/
            }

            if ($upfrontPrice != '') {
                $items = $observer->getEvent()->getData('items');
                foreach ($items as $item) {
                    if ($item->getProductId() == $planProductId) {
                        $item = $item->getParentItem() ? $item->getParentItem() : $item;
                        $item->setCustomPrice($upfrontPrice);
                        $item->setOriginalCustomPrice($upfrontPrice);
                        $item->getProduct()->setIsSuperMode(true);
                    }
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('SetPlanOptions error');
            $this->logger->critical($e);
        }
    }
}
