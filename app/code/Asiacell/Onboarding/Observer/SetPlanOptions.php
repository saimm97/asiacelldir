<?php

namespace Asiacell\Onboarding\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;

class SetPlanOptions implements ObserverInterface
{
    private $logger;

    private $request;

    private $_serializer;

    private $simonboarding;
    
    protected $_date;

    public function __construct(
        PsrLoggerInterface $logger,
        RequestInterface $request,
        Json $_serializer,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $date
    ) {
        $this->logger = $logger;
        $this->request = $request;
        $this->_serializer = $_serializer;
        $this->_date =  $date;
    }

    public function execute(
        Observer $observer
    ) {
        try {
            $reqeustPost = $this->request->getPost();            
            $productId = isset($reqeustPost['product_id']) ? $reqeustPost['product_id'] : '';
            $configProductId = isset($reqeustPost['config_product_id']) ? $reqeustPost['config_product_id'] : '';
            $selectedNumber = isset($reqeustPost['number']) ? $reqeustPost['number'] : '';
            $selectedNumberPrice = isset($reqeustPost['number_price']) ? (float) $reqeustPost['number_price'] : '';
            $selectedNumberReserve = isset($reqeustPost['reservation_price']) ? (float) $reqeustPost['reservation_price'] : '';
            $simType = isset($reqeustPost['sim_type']) ? $reqeustPost['sim_type'] : '';
            $portinNumber = isset($reqeustPost['portin_number']) ? $reqeustPost['portin_number'] : '';
            $simId = isset($reqeustPost['sim_id']) ? $reqeustPost['sim_id'] : '';
            $additionalSimNumbers = isset($reqeustPost['additional_sim_numbers']) ? $reqeustPost['additional_sim_numbers'] : '';
            
            $quote = $observer->getQuote();
            if ($productId != ''  && ($selectedNumber != '')
            ) {
                foreach ($quote->getAllVisibleItems() as $quoteItem) {
                    if ($quoteItem->getProductId() == $productId) {
                        $additionalOptions = [];
                        if ($configProductId != '') {
                            $additionalOptions['config_product_id'] = [
                                'label' => 'Config Product Id',
                                'value' => $configProductId
                            ];
                        }
                        if ($selectedNumber != '') {
                            $additionalOptions['selected_number'] = [
                                'label' => 'Number',
                                'value' => $selectedNumber
                            ];
                        }
                        if ($selectedNumberPrice != '' && $selectedNumberPrice > 0) {
                            $additionalOptions['selected_number_price'] = [
                                'label' => 'Number Price',
                                'value' => $selectedNumberPrice
                            ];
                        }
                        if ($selectedNumberReserve != '' && $selectedNumberReserve > 0) {
                            $additionalOptions['selected_number_reserve'] = [
                                'label' => 'Reservation Price',
                                'value' => $selectedNumberReserve
                            ];
                        }
                        if ($simType != '') {
                            $additionalOptions['sim_type'] = [
                                'label' => 'Sim Type',
                                'value' => $simType
                            ];
                        }
                        if ($portinNumber != '') {
                            $additionalOptions['portin_number'] = [
                                'label' => 'Portin Number',
                                'value' => $portinNumber
                            ];
                        }
                        if ($simId != '') {
                            $additionalOptions['sim_id'] = [
                                'label' => 'Sim Id',
                                'value' => $simId
                            ];
                        }
                        if ($additionalSimNumbers != '') {
                            $additionalOptions['additional_sim_numbers'] = [
                                'label' => 'Additional Sim Numbers',
                                'value' => $additionalSimNumbers
                            ];
                        }
                        if (count($additionalOptions) > 0) {
                            $quoteItem->addOption([
                                'product_id' => $quoteItem->getProductId(),
                                'code' => 'additional_options',
                                'value' => $this->_serializer->serialize($additionalOptions)
                            ]);
                        }
                    }
                }  
            }
        } catch (\Exception $e) {
            $this->logger->critical('SetPlanOptions error');
            $this->logger->critical($e);
        }
    }
}
