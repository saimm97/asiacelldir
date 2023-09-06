<?php
namespace Asiacell\Preorder\Block\Index;

use Magento\Catalog\Block\Product\AbstractProduct;
use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Block\Product\ImageBuilder;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Catalog\Model\Product\Attribute\Source\Status AS ProductStatus;
use Magento\Catalog\Model\Product\Visibility AS ProductVisibility;
use Magento\Framework\View\LayoutFactory;
use Magento\Framework\App\ObjectManager;
use Magento\Catalog\Helper\Image;
use Magento\Framework\Data\Form\FormKey;

class Index extends AbstractProduct 
{
    const PREORDER_ATTRIBUTE_SET = 'asiacell_preorder_settings/asiacell_preorder_config/preorder_attribute_set';

    protected $productCollection;

    protected $storeManager;

    protected $scopeConfig;

    protected $productStatus;

    protected $productVisibility;

    protected $layoutFactory;

    protected $rendererListBlock;

    protected $imageHelper;
    protected $productFactory;
    public function __construct(
        Context $context,
        ImageBuilder $imageBuilder,
        CollectionFactory $productCollection,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        ProductStatus $productStatus,
        ProductVisibility $productVisibility,
        LayoutFactory $layoutFactory = null,
        FormKey $formKey,
        Image $imageHelper,
        \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productFactory,
        array $data = []
    ) {
        $this->imageBuilder = $imageBuilder;
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->productCollection = $productCollection;
        $this->productStatus = $productStatus;
        $this->productVisibility = $productVisibility;
        $this->layoutFactory = $layoutFactory ?: ObjectManager::getInstance()->get(LayoutFactory::class);
        $this->imageHelper = $imageHelper;
        $this->productFactory = $productFactory;
        $this->formKey = $formKey;
        parent::__construct($context, $data);
    }

    protected function getDetailsRendererList()
    {
        if (empty($this->rendererListBlock)) {
            /** @var $layout LayoutInterface */
            $layout = $this->layoutFactory->create(['cacheable' => false]);
            $layout->getUpdate()->addHandle('catalog_widget_product_list')->load();
            $layout->generateXml();
            $layout->generateElements();

            $this->rendererListBlock = $layout->getBlock('category.product.type.widget.details.renderers');
        }
        return $this->rendererListBlock;
    }
    public function getFormKey()
    {
        return $this->formKey->getFormKey();
    }
    protected function _beforeToHtml()
    {
        $this->setProductCollection($this->createCollection());
        return parent::_beforeToHtml();
    }

    public function createCollection()
    {
        /** @var $collection Collection */
        //$collection = $this->productCollection->create(); 
        $collection = $this->getProCollection();  
        //$collection->setStoreId($this->storeManager->getStore()->getId());

        $preOrderAttrSet = $this->scopeConfig->getValue(
            self::PREORDER_ATTRIBUTE_SET,
            ScopeInterface::SCOPE_STORE,
            $this->storeManager->getStore()->getId()
        );

        $collection->setVisibility($this->productVisibility->getVisibleInSiteIds());
        $collection = $this->_addProductAttributesAndPrices($collection)
            ->addStoreFilter()
            ->addAttributeToFilter('status', ['in' => $this->productStatus->getVisibleStatusIds()])
            //->addAttributeToFilter('type_id', 'configurable')
            ->addAttributeToFilter('preorder', 1)
            ->addFieldToFilter('attribute_set_id', $preOrderAttrSet)
			->addAttributeToSort('pre_order_position', 'asc');
        $collection->distinct(true);
        return $collection;
    }
    
    public function getProductImageUrl($product)
    {
        $url = $this->imageHelper->init($product, 'product_thumbnail_image')->getUrl();
        return $url;
    }

    public function getProductImage($product, $imageId, $attributes = [])
    {
        return $this->imageBuilder->create($product, $imageId, $attributes);
    }
    public function getProCollection()
    {
        $collection = $this->productFactory->create();
        return $collection;
    }
}
