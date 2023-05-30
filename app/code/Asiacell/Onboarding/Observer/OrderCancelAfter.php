<?php

namespace Asiacell\Onboarding\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Ana\NonTelchoItem\Helper\Data;
use Psr\Log\LoggerInterface as PsrLoggerInterface;

class OrderCancelAfter implements ObserverInterface
{
    private $nonTelchoItemHelperData;
    private $logger;

    public function __construct(
        Data $nonTelchoItemHelperData,
        PsrLoggerInterface $logger
    ) {
        $this->nonTelchoItemHelperData = $nonTelchoItemHelperData;
        $this->logger = $logger;
    }

    public function execute(
        Observer $observer
    ) {
        try {
            $order = $observer->getEvent()->getOrder();
            if ($order && $order->getId()) {
                $status = $order->getStatus();
                if ($status == 'canceled') {
                     $this->nonTelchoItemHelperData->checkAndReleaseSerial($order);
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('OrderCancelAfter error');
            $this->logger->critical($e);
        }
    }
}