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
            $secreatePriceKey = $requestPost['product_session_id'];
            $decodesecreatePrice = $this->decodePrice($secreatePriceKey);
            $secreatePriceArray = explode('#',$decodesecreatePrice);
            $secreatePrice = explode('||', $secreatePriceArray[0]);
            $mnumber = $secreatePrice[0];
            $simPrice = $secreatePrice[1];
            $reserPrice = $secreatePrice[2];

            $upfrontPrice = '';
            if (isset($requestPost['pay_type']) && $requestPost['pay_type'] == 'pay from balance') {
                $upfrontPrice = isset($requestPost['full_price']) ? $requestPost['full_price'] : '';
                if($upfrontPrice==$simPrice){
                    $upfrontPrice = $upfrontPrice;
                }else{
                    $upfrontPrice = $simPrice;
                }
            } else {
                $upfrontPrice = isset($requestPost['upfront_price']) ? $requestPost['upfront_price'] : '';
                /*if(isset($requestPost['upfront_price'])){
                    if (array_key_exists('number_price', $requestPost)) {
                        if($upfrontPrice==$simPrice){
                            $upfrontPrice = $upfrontPrice;
                        }else{
                            $upfrontPrice = $simPrice;
                        }
                    }
                    if (array_key_exists('reservation_price', $requestPost)) {
                        if($upfrontPrice==$reserPrice){
                            $upfrontPrice = $upfrontPrice;
                        }else{
                            $upfrontPrice = $reserPrice;
                        }
                    }
                }*/
            }

            if (isset($requestPost['pay_type']) && $requestPost['pay_type'] != '') {
                if (isset($requestPost['reservation_price']) && $requestPost['reservation_price'] != '') {
                    $upfrontPrice = $requestPost['full_price'] + $requestPost['reservation_price'];
                    $fullPridct= $simPrice + $reserPrice;
                    if($upfrontPrice==$fullPridct){
                        $upfrontPrice = $upfrontPrice;
                    }else{
                        $upfrontPrice = $fullPridct;
                    }
                }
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
