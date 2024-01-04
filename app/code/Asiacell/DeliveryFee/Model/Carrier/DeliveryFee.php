<?php
/**
 * @category   Asiacell
 * @package    Asiacell_DeliveryFee
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\DeliveryFee\Model\Carrier;

use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Psr\Log\LoggerInterface;
use Magento\Shipping\Model\Rate\ResultFactory;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Webkul\Marketplace\Helper\Data as MarketplaceHelperData;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\DeliveryFee\Helper\DeliveryFeeHelper;

/**
 * Class DeliveryFee
 */
class DeliveryFee extends AbstractCarrier implements CarrierInterface
{
    /**
     * @var string
     */
    protected $_code = 'delivery_fee';

    /**
     * @var bool
     */
    protected $_isFixed = true;

    /**
     * @var ResultFactory
     */
    protected $_rateResultFactory;

    /**
     * @var MethodFactory
     */
    protected $_rateMethodFactory;

    /**
     * @var ErrorFactory
     */
    protected $_rateErrorFactory;

    /**
     * @var MarketplaceHelperData
     */
    private $_marketplaceHelperData;

    /**
     * @var CheckoutSession
     */
    protected $_checkoutSession;

    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var DeliveryFeeHelper
     */
    protected $_deliveryFeeHelper;

    /**
     * @param ScopeConfigInterface $scopeConfig,
     * @param ErrorFactory $rateErrorFactory
     * @param LoggerInterface $logger
     * @param ResultFactory $rateResultFactory
     * @param MethodFactory $rateMethodFactory
     * @param MarketplaceHelperData $marketplaceHelperData
     * @param CheckoutSession $checkoutSession
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param Json $json
     * @param DeliveryFeeHelper $deliveryFeeHelper
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        ResultFactory $rateResultFactory,
        MethodFactory $rateMethodFactory,
        MarketplaceHelperData $marketplaceHelperData,
        CheckoutSession $checkoutSession,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        Json $json,
        DeliveryFeeHelper $deliveryFeeHelper,
        array $data = []
    ) {
        $this->_rateResultFactory = $rateResultFactory;
        $this->_rateMethodFactory = $rateMethodFactory;
        $this->_rateErrorFactory = $rateErrorFactory;
        $this->_marketplaceHelperData = $marketplaceHelperData;
        $this->_checkoutSession = $checkoutSession;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_json = $json;
        $this->_deliveryFeeHelper = $deliveryFeeHelper;
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function collectRates(RateRequest $request)
    {
        if (!$this->getConfigFlag('active')) {
            return false;
        }

        /** @var \Magento\Quote\Model\Quote\Address\RateResult\Method $method */
        $method = $this->_rateMethodFactory->create();

        $method->setCarrier($this->_code);
        $method->setCarrierTitle($this->getConfigData('title'));

        $method->setMethod($this->_code);
        $method->setMethodTitle($this->getConfigData('name'));
        
        if ($this->isOtherVendor()) {
            $shippingCost = (float)$this->getConfigData('fee');
        } else if ($this->isSpecificSimClassProductOnly()) {
            $shippingCost  = 0;
        } else {
            $shippingCost  = $request->getFreeShipping() ? 0 : (float) $this->getConfigData('fee');
        }
        $method->setPrice($shippingCost);
        $method->setCost($shippingCost);

        /** @var \Magento\Shipping\Model\Rate\Result $result */
        $result = $this->_rateResultFactory->create();
        $result->append($method);

        return $result;
    }

    /**
     * Validate the add to cart request
     */
    public function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) !== '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) !== '')
            && (
                (isset($data['selected_number_price']) && trim($data['selected_number_price']['value']) !== '')
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== ''))
            && (isset($data['selected_number_class_id']) && trim($data['selected_number_class_id']['value']) !== '')
        ) {
            $simClassId = trim($data['selected_number_class_id']['value']);
            $simClassIdsTemp1 = $this->_deliveryFeeHelper->getSimCalssIds();
            $simClassIdsTemp2 = str_replace(' ', '', $simClassIdsTemp1);
            $simClassIds = (explode(",", $simClassIdsTemp2));
            if (in_array($simClassId, $simClassIds)) {
                $validate = true;
            }
        }
        return $validate;
    }

    /**
     * Check specific sim class product
     * 
     * @return bool
     */
    protected function isSpecificSimClassProductOnly()
    {
        $isSpecificProduct = false;
        $quote = $this->_checkoutSession->getQuote();
        if ($quote->getItemsCount() == 1) {
            $quoteItems = $quote->getAllItems();
            foreach ($quoteItems as $quoteItem) {
                //$this->saveLog('Checkout options passed');
                $checkoutOptionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                if($checkoutOptionCollection->getSize() > 0){
                    $checkoutOptions = $checkoutOptionCollection->getOptionsByItem($quoteItem);
                    if ($checkoutOptions) {
                        //$this->saveLog('Checkout options passed');
                        $checkoutAdditionalOptions = [];
                        foreach ($checkoutOptions as $checkoutOption) {
                            if ($checkoutOption->getCode() == 'additional_options') {
                                $checkoutAdditionalOptions = $this->_json->unserialize($checkoutOption->getValue());
                            }
                        }
                        //$this->saveLog('Checkout option foreach passed');
                        if (count($checkoutAdditionalOptions) > 0) {
                            $validatePostData = $this->validatePostData($checkoutAdditionalOptions);
                            if ($validatePostData) {
                                $isSpecificProduct = true;
                            }
                        }
                    }
                }
            }
        }
        return $isSpecificProduct;
    }

    /**
     * Checked the vendor whether it is asiacell or not
     * 
     * @return bool
     */
    protected function isOtherVendor()
    {
        $isSeller = false;
        $quote = $this->_checkoutSession->getQuote();
        if ($quote->getItemsCount() > 0) {
            $quoteItems = $quote->getAllVisibleItems();
            foreach ($quoteItems as $quoteItem) {
                if (!$isSeller) {
                    $sellerId = '';
                    $ownerId = '';
                    //$marketplaceProduct = $this->_marketplaceHelperData->getSellerProductDataByProductId($quoteItem->getProduct()->getId());
                    $sellerId = $this->_marketplaceHelperData->getSellerIdByProductId($quoteItem->getProduct()->getId());
                    /* $this->saveLog($marketplaceProduct->getData());
                    foreach ($marketplaceProduct as $value) {
                        $sellerId = $value['seller_id'];
                        if (isset($value['owner_id'])) {
                            $ownerId = $value['owner_id'];
                        }
                    }
                    if ($sellerId != "" && $ownerId != "") {
                        $isSeller = true;
                    } */
                    if ($sellerId != '') {
                        $isSeller = true;
                    }
                } else {
                    break;
                }
            }
        }
        return $isSeller;
    }

    /**
     * getAllowedMethods
     *
     * @return  array
     */
    public function getAllowedMethods()
    {
        return [$this->_code => $this->getConfigData('name')];
    }

    /**
     * @param string|null $errorMsg
     *
     * @return bool|Error
     */
    private function showErrorResult($errorMsg = null)
    {
        if (!$this->getConfigData('showmethod')) {
            return false;
        }

        return $this->_rateErrorFactory->create()->setData([
            'carrier'       => $this->_code,
            'carrier_title' => $this->getConfigData('title'),
            'error_message' => $errorMsg ?: $this->getConfigData('specificerrmsg'),
        ]);
    }

    /**
     * Print log
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/DeliveryFee.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Request data model => '.print_r($data, true));
    }
}
