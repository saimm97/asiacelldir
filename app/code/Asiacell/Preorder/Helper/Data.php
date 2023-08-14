<?php
namespace Asiacell\Preorder\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Data extends \Magento\Framework\App\Helper\AbstractHelper
{
    const PREORDER_ATTRIBUTE_SET = 'asiacellpreorder_settings/asiacell_preorder_config/preorder_attribute_set';

    
    protected $_scopeConfig;
    private $storeManager;
    private $logger;
    protected $attributeSet;

    public function __construct(
        Context $context,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger,
        \Magento\Eav\Api\AttributeSetRepositoryInterface $attributeSet,
        \Magento\Catalog\Model\ProductFactory $productFactory

    ) {
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
        $this->attributeSet = $attributeSet;
        $this->productFactory = $productFactory;
    }

    public function getpreOrderAttrSetId()
    {
        $preOrderAttrSet = $this->scopeConfig->getValue(
            self::PREORDER_ATTRIBUTE_SET,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );
        return $preOrderAttrSet;
    }
    
    public function getpreOrderAttrSetName()
    {
        $attrSetId = $this->getpreOrderAttrSetId();
        $attributeSetRepository = $this->attributeSet->get($attrSetId);
        return $attributeSetRepository->getAttributeSetName();
    }
        public function getPriceUpdated($price)
    {
        $newPrice = $price;
        $priceNumber = floor($price);
        $fraction = $price - $priceNumber;
        if ($fraction > 0 && $fraction < 1) {
            $precision = 3;
        } else {
            $precision = 0;
        }
        $newPrice = number_format($price, $precision);
        return $newPrice;
    }
        /* Get Label by option id */
    public function getOptionLabelByValue($attributeCode,$optionId)
    {
        $product = $this->productFactory->create();
        $isAttributeExist = $product->getResource()->getAttribute($attributeCode); 
        $optionText = '';
        if ($isAttributeExist && $isAttributeExist->usesSource()) {
            $optionText = $isAttributeExist->getSource()->getOptionText($optionId);
        }
        return $optionText;
    }

   /* Get Option id by Option Label */
    public function getOptionIdByLabel($attributeCode,$optionLabel)
    {
        $product = $this->productFactory->create();
        $isAttributeExist = $product->getResource()->getAttribute($attributeCode);
        $optionId = '';
        if ($isAttributeExist && $isAttributeExist->usesSource()) {
            $optionId = $isAttributeExist->getSource()->getOptionId($optionLabel);
        }
        return $optionId;
    }
}
