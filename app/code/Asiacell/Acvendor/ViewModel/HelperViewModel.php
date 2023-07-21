<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Acvendor
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\Acvendor\ViewModel;

class HelperViewModel implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    /**
     * @var \Magento\Framework\Json\Helper\Data
     */
    private $_jsonHelper;

    /**
     * @var \Magento\Catalog\Model\ProductFactory
     */
    private $_productFactory;

    /**
     * Construct
     *
     * @param \Magento\Framework\Json\Helper\Data $jsonHelper
     * @param \Magento\Catalog\Model\ProductFactory $productFactory
     */
    public function __construct(
        \Magento\Framework\Json\Helper\Data $jsonHelper,
        \Magento\Catalog\Model\ProductFactory $productFactory
    ) {
        $this->_jsonHelper = $jsonHelper;
        $this->_productFactory = $productFactory;
    }

    /**
     * Get Json Helper Data
     *
     * @return \Magento\Framework\Json\Helper\Data
     */
    public function getJsonHelper()
    {
        return $this->_jsonHelper;
    }

    /**
     * Get Product Data By Store Id
     *
     * @return array;
     */
    public function getProductData($storeId, $productId)
    {
        $productCollection = $this->_productFactory->create()
            ->setStoreId($storeId)
            ->getCollection()
            ->addFieldToFilter('entity_id', ['in' => array($productId)])
            ->addAttributeToSelect(['name', 'description', 'short_description']);
        $productData = [];
        foreach($productCollection as $product) {
            $productData['product']['name'] = trim($product->getName());
            $productData['product']['description'] = trim($product->getDescription());
            $productData['product']['short_description'] = trim($product->getShortDescription());
        }
        return $productData;
    }
}
