<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Onboarding
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\Onboarding\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;

/**
 * It will set different options of various sim plan
 */
class SetPlanOptions implements ObserverInterface
{
    /**
     * @var PsrLoggerInterface
     */
    private $logger;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var Json
     */
    private $_serializer;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @param PsrLoggerInterface $logger
     * @param RequestInterface $request
     * @param Json $_serializer
     * @param SimPurchaseData $simPurchaseHelperData
     */
    public function __construct(
        PsrLoggerInterface $logger,
        RequestInterface $request,
        Json $_serializer,
        SimPurchaseData $simPurchaseHelperData
    ) {
        $this->logger = $logger;
        $this->request = $request;
        $this->_serializer = $_serializer;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
    }

    public function execute(
        Observer $observer
    ) {
        try {
            $reqeustPost = $this->request->getPost();
            $productId = isset($reqeustPost['product_id']) ? $reqeustPost['product_id'] : '';
            $configProductId = isset($reqeustPost['config_product_id']) ? $reqeustPost['config_product_id'] : '';
            $selectedNumber = isset($reqeustPost['number']) ? $reqeustPost['number'] : '';
            // $selectedNumberPrice = isset($reqeustPost['number_price']) ? (float) $reqeustPost['number_price'] : '';
            // $selectedNumberFullPrice = isset($reqeustPost['full_price']) ? (float) $reqeustPost['full_price'] : '';
            // $selectedNumberReserve = isset($reqeustPost['reservation_price']) ? (float) $reqeustPost['reservation_price'] : '';
            $simType = isset($reqeustPost['sim_type']) ? $reqeustPost['sim_type'] : '';
            $portinNumber = isset($reqeustPost['portin_number']) ? $reqeustPost['portin_number'] : '';
            $simId = isset($reqeustPost['sim_id']) ? $reqeustPost['sim_id'] : '';
            $additionalSimNumbers = isset($reqeustPost['additional_sim_numbers']) ? $reqeustPost['additional_sim_numbers'] : '';
            $simCatId = $this->_simPurchaseHelperData->getSPCatId();
            $selectedNumberClassId = isset($reqeustPost['sim_class_id']) ? $reqeustPost['sim_class_id'] : '';
            $selectedNumberClassName = isset($reqeustPost['sim_class_name']) ? $reqeustPost['sim_class_name'] : '';
            $simOptionType = isset($reqeustPost['sim_option_type']) ? $reqeustPost['sim_option_type'] : '';


            if ($simOptionType == 'reservation') {
                $paymentType = isset($reqeustPost['pay_type']) ? $reqeustPost['pay_type'] : '';
                $paymentOptionType = isset($reqeustPost['pay_option_type']) ? $reqeustPost['pay_option_type'] : '';
                if (isset($reqeustPost['reservation_price']) && (float) $reqeustPost['reservation_price'] !== '') {
                    $selectedNumberReserve = (float) $reqeustPost['reservation_price'];
                }
            }

            if ($simOptionType == 'buy') {        
                $paymentType = '';
                $paymentOptionType = '';      
                if (isset($reqeustPost['number_price']) && (float) $reqeustPost['number_price'] !== '') {
                    $selectedNumberPrice = (float) $reqeustPost['number_price'];
                }
            }
            
            if (isset($reqeustPost['full_price']) && (float) $reqeustPost['full_price'] !== '') {
                $selectedNumberFullPrice = (float) $reqeustPost['full_price'];
            }

            /*if ($selectedNumberReserve != '' && $selectedNumberReserve > 0) {
                $paymentType = isset($reqeustPost['pay_type']) ? $reqeustPost['pay_type'] : '';
                $paymentOptionType = isset($reqeustPost['pay_option_type']) ? $reqeustPost['pay_option_type'] : '';
            } else {
                $paymentType = '';
                $paymentOptionType = '';
            }*/
            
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
                        if ($simOptionType == 'buy') {
                            //if ($selectedNumberPrice !== '' && $selectedNumberPrice > 0) {
                                $additionalOptions['selected_number_price'] = [
                                    'label' => 'Number Price',
                                    'value' => $selectedNumberPrice
                                ];
                            //}
                        }
                        if ($selectedNumberFullPrice !== '') {
                            $additionalOptions['selected_number_full_price'] = [
                                'label' => 'SIM Full Price',
                                'value' => $selectedNumberFullPrice
                            ];
                        }
                        if ($simOptionType == 'reservation') {
                            //if ($selectedNumberReserve != '' && $selectedNumberReserve > 0) {
                                $additionalOptions['selected_number_reserve'] = [
                                    'label' => 'Reservation Fee',
                                    'value' => $selectedNumberReserve
                                ];
                            //}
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
                        if ($simCatId != '') {
                            $additionalOptions['sim_purchase_cat_id'] = [
                                'label' => 'Sim Cat Id',
                                'value' => $simCatId
                            ];
                        }
                        if ($selectedNumberClassId != '') {
                            $additionalOptions['selected_number_class_id'] = [
                                'label' => 'Class Id',
                                'value' => $selectedNumberClassId
                            ];
                        }
                        if ($selectedNumberClassName != '') {
                            $additionalOptions['selected_number_class_name'] = [
                                'label' => 'Class Name',
                                'value' => $selectedNumberClassName
                            ];
                        }
                        if ($paymentType != '') {
                            $additionalOptions['sim_payment_type'] = [
                                'label' => 'Payment Method',
                                'value' => $paymentType
                            ];
                        }
                        if ($paymentOptionType != '') {
                            $additionalOptions['sim_payment_option_type'] = [
                                'label' => 'Payment Method Type',
                                'value' => $paymentOptionType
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
