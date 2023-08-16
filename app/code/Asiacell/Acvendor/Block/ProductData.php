<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Acvendor
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\Acvendor\Block;

use Webkul\Marketplace\Model\ResourceModel\Product\CollectionFactory as mpProductCollectionFactory;
use Webkul\Marketplace\Model\ResourceModel\Seller\CollectionFactory as sellerCollectionFactory;

class ProductData extends \Magento\Framework\View\Element\Template
{
    /**
     * @var Magento\Framework\Registry
     */
    protected $_coreRegistry;

    /**
     * @var mpProductCollectionFactory
     */
    protected $_mpProductCollectionFactory;

    /**
     * @var sellerCollectionFactory
     */
    protected $_sellerCollectionFactory;

    /**
     * Constructor
     *
     * @param \Magento\Framework\View\Element\Template\Context $context
     * @param mpProductCollectionFactory $mpProductCollectionFactory
     * @param sellerCollectionFactory $sellerCollectionFactory
     * @param array $data
     *
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        \Magento\Catalog\Block\Product\Context $context,
        mpProductCollectionFactory $mpProductCollectionFactory,
        sellerCollectionFactory $sellerCollectionFactory,
        array $data = []
    ) {
        $this->_coreRegistry = $context->getRegistry();
        $this->_mpProductCollectionFactory = $mpProductCollectionFactory;
        $this->_sellerCollectionFactory = $sellerCollectionFactory;
        parent::__construct($context, $data);
    }

    /**
     * Get Shop Title
     *
     * @return string|null|object|array
     */
    public function getSellerShopTitle()
    {
        $currentProduct = $this->_coreRegistry->registry('product');
        /* Get Seller Product Collection for current Store Id */
        $mpProductCollection = $this->_mpProductCollectionFactory->create()
        ->addFieldToFilter(
            'mageproduct_id',
            $currentProduct->getId()
        )->addFieldToSelect(
            ['seller_id']
        );

        $sellerShopData = [];
        if (count($mpProductCollection) > 0) {
            $sellerId = '';
            foreach ($mpProductCollection as $mpProduct) {
                $sellerId = $mpProduct->getSellerId();
            }
    
            if ($sellerId !== '') {
                $shopDataCollection = $this->_sellerCollectionFactory->create()
                ->addFieldToFilter(
                    'seller_id',
                    $sellerId
                )->addFieldToSelect(
                    ['seller_id', 'shop_url', 'shop_title']
                );

                if (count($shopDataCollection) > 0) {
                    foreach($shopDataCollection as $shopData) {
                        $sellerShopData = $shopData->getData();
                    }
                }
            }
        }
        return $sellerShopData;
    }    
}
