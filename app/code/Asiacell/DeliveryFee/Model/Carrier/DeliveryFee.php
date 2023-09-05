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
use Magento\Checkout\Model\Cart as CheckoutCart;
use Webkul\Marketplace\Helper\Data as MarketplaceHelperData;
use Magento\Checkout\Model\Session as CheckoutSession;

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
     * @var CheckoutCart
     */
    protected $_checkoutCart;

    /**
     * @var MarketplaceHelperData
     */
    private $_marketplaceHelperData;

    /**
     * @var CheckoutSession
     */
    protected $_checkoutSession;

    /**
     * @param ScopeConfigInterface $scopeConfig,
     * @param ErrorFactory $rateErrorFactory
     * @param LoggerInterface $logger
     * @param ResultFactory $rateResultFactory
     * @param MethodFactory $rateMethodFactory
     * @param CheckoutCart $checkoutCart
     * @param MarketplaceHelperData $marketplaceHelperData
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        ResultFactory $rateResultFactory,
        MethodFactory $rateMethodFactory,
        CheckoutCart $checkoutCart,
        MarketplaceHelperData $marketplaceHelperData,
        CheckoutSession $checkoutSession,
        array $data = []
    ) {
        $this->_rateResultFactory = $rateResultFactory;
        $this->_rateMethodFactory = $rateMethodFactory;
        $this->_rateErrorFactory = $rateErrorFactory;
        $this->_checkoutCart = $checkoutCart;
        $this->_marketplaceHelperData = $marketplaceHelperData;
        $this->_checkoutSession = $checkoutSession;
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
        
        $isReservation = $this->checkReservation();
        if ($isReservation) {
            $shippingCost = 0;   
        } else if ($this->isOtherVendor()) {
            $shippingCost = (float)$this->getConfigData('fee');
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
     * Check the reservation purchase
     */
    public function checkReservation()
    {
        $quote = $this->_checkoutSession->getQuote();
        $quoteItems = $quote->getAllItems();
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $this->_simPurchaseHelperData = $objectManager->get('Asiacell\SimPurchase\Helper\SimPurchaseData');
        $this->_categoryFactory = $objectManager->get('Magento\Catalog\Model\CategoryFactory');
        $this->_itemOptionCollectionFactory = $objectManager->get('Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory');
        $this->_json = $objectManager->get('Magento\Framework\Serialize\Serializer\Json');

        foreach ($quoteItems as $quoteItem) {
            $categoryIds = $quoteItem->getProduct()->getCategoryIds();
            $simPurchaseCatId = $this->_simPurchaseHelperData->getSPCatId();
            $category = $this->_categoryFactory->create()->load($simPurchaseCatId);
            $subCategories = $category->getChildrenCategories();
            $this->saveLog('AdditionalOptions');

            if (count($subCategories) > 0) {
                $subCategorieIds = [];
                foreach ($subCategories as $subCategorie) {
                    $subCategorieIds[] = $subCategorie->getId();
                }
                $matchValue = array_intersect($subCategorieIds, $categoryIds);
                $this->saveLog('Match Category Ids');
                $this->saveLog($matchValue);
                if (!empty($matchValue)) {
                    $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                    $options = $optionCollection->getOptionsByItem($quoteItem);
                    $additionalOptions = [];
                    foreach ($options as $option) {
                        if ($option->getCode() == 'additional_options') {
                            $additionalOptions = $this->_json->unserialize($option->getValue());
                        }
                    }
                    $this->saveLog('additionalOptions');
                    $this->saveLog($additionalOptions);
                    if (!empty($additionalOptions)) {
                        $validatePostData = $this->validatePostData($additionalOptions);
                        if ($validatePostData) {
                            return true;
                        } else {
                            return false;
                        }
                    }
                }
            }
        }
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) != '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) != '')
            && (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) != '')
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Checked the vendor whether it is asiacell or not
     * 
     * @return bool
     */
    private function isOtherVendor() {
        $isSeller = false;
        $quote = $this->_checkoutSession->getQuote();
        if ($quote->getItemsCount() > 0) {
            $quoteItems = $quote->getAllVisibleItems();
            foreach ($quoteItems as $quoteItem) {
                if (!$isSeller) {
                    $sellerId = '';
                    $ownerId = '';
                    $marketplaceProduct = $this->_marketplaceHelperData->getSellerProductDataByProductId($quoteItem->getProduct()->getId());
                    $this->saveLog($marketplaceProduct->getData());
                    foreach ($marketplaceProduct as $value) {
                        $sellerId = $value['seller_id'];
                        if (isset($value['owner_id'])) {
                            $ownerId = $value['owner_id'];
                        }
                    }
                    if ($sellerId != "" && $ownerId != "") {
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
