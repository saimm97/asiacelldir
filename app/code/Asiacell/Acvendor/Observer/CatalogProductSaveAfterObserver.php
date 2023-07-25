<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Acvendor
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\Acvendor\Observer;

use Magento\Framework\Event\ObserverInterface;
use Webkul\Marketplace\Model\ProductFactory as MpProductFactory;
use Webkul\Marketplace\Helper\Data as MpHelper;
use Webkul\Marketplace\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Catalog\Model\ProductFactory as CatalogProductFactory;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Catalog\Model\Product as ProductModel;

/**
 * Asiacell Vendor CatalogProductSaveAfterObserver Observer.
 */
class CatalogProductSaveAfterObserver implements ObserverInterface
{
    /**
     * @var MpProductFactory
     */
    protected $mpProductFactory;

    /**
     * @var CollectionFactory
     */
    protected $_collectionFactory;

    /**
     * @var \Magento\Framework\Stdlib\DateTime\DateTime
     */
    protected $_date;

    /**
     * @var \Magento\Framework\Message\ManagerInterface
     */
    protected $messageManager;

    /**
     * @var MpHelper
     */
    protected $mpHelper;

    /**
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @var CatalogProductFactory
     */
    protected $_catalogProductFactory;

    /**
     * @var ProductModel
     */
    protected $_productModel;

    /**
     * @param \Magento\Framework\Stdlib\DateTime\DateTime $date
     * @param CollectionFactory                           $collectionFactory
     * @param \Magento\Framework\Message\ManagerInterface $messageManager
     * @param MpProductFactory                            $mpProductFactory
     * @param MpHelper                                    $mpHelper
     * @param RequestInterface                            $request
     * @param ProductModel                                $productModel      
     */
    public function __construct(
        \Magento\Framework\Stdlib\DateTime\DateTime $date,
        CollectionFactory $collectionFactory,
        \Magento\Framework\Message\ManagerInterface $messageManager,
        MpProductFactory $mpProductFactory = null,
        MpHelper $mpHelper = null,
        RequestInterface $request,
        CatalogProductFactory $catalogProductFactory,
        ProductModel $productModel 
    ) {
        $this->_collectionFactory = $collectionFactory;
        $this->_date = $date;
        $this->messageManager = $messageManager;
        $this->mpProductFactory = $mpProductFactory ?: \Magento\Framework\App\ObjectManager::getInstance()
            ->create(MpProductFactory::class);
        $this->mpHelper = $mpHelper ?: \Magento\Framework\App\ObjectManager::getInstance()
            ->create(MpHelper::class);
        $this->_request = $request;
        $this->_catalogProductFactory = $catalogProductFactory;
        $this->_productModel = $productModel;
    }

    /**
     * Product save after event handler.
     *
     * @param \Magento\Framework\Event\Observer $observer
     */
    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        //exit("sadadda");
        try {
            $params = $observer->getData()[0];
            $productId = $params['id'];
            $productFactory = $this->_catalogProductFactory->create()->load($productId);

            // For Arabic
            $arabicStoreId = 4;
            if (isset($params['product']['arabic_name']) && trim($params['product']['arabic_name'] !== '')) {
                $productFactory->addAttributeUpdate("name", $params['product']['arabic_name'], $arabicStoreId);
            }
            if (isset($params['product']['arabic_description']) && trim($params['product']['arabic_description'] !== '')) {
                $productFactory->addAttributeUpdate("description", $params['product']['arabic_description'], $arabicStoreId);
            }
            if (isset($params['product']['arabic_short_description']) && trim($params['product']['arabic_short_description'] !== '')) {
                $productFactory->addAttributeUpdate("short_description", $params['product']['arabic_short_description'], $arabicStoreId);
            }
            if (isset($params['product']['arabic_meta_title']) && trim($params['product']['arabic_meta_title'] !== '')) {
                $productFactory->addAttributeUpdate("meta_title", $params['product']['arabic_meta_title'], $arabicStoreId);
            }
            if (isset($params['product']['arabic_meta_keyword']) && trim($params['product']['arabic_meta_keyword'] !== '')) {
                $productFactory->addAttributeUpdate("meta_keyword", $params['product']['arabic_meta_keyword'], $arabicStoreId);
            }
            if (isset($params['product']['arabic_meta_description']) && trim($params['product']['arabic_meta_description'] !== '')) {
                $productFactory->addAttributeUpdate("meta_description", $params['product']['arabic_meta_description'], $arabicStoreId);
            }

            // For Kurdish
            $kurdishStoreId = 5;
            if (isset($params['product']['kurdish_name']) && trim($params['product']['kurdish_name'] !== '')) {
                $productFactory->addAttributeUpdate("name", $params['product']['kurdish_name'], $kurdishStoreId);
            }
            if (isset($params['product']['kurdish_description']) && trim($params['product']['kurdish_description'] !== '')) {
                $productFactory->addAttributeUpdate("description", $params['product']['kurdish_description'], $kurdishStoreId);
            }
            if (isset($params['product']['kurdish_short_description']) && trim($params['product']['kurdish_short_description'] !== '')) {
                $productFactory->addAttributeUpdate("short_description", $params['product']['kurdish_short_description'], $kurdishStoreId);
            }
            if (isset($params['product']['kurdish_meta_title']) && trim($params['product']['kurdish_meta_title'] !== '')) {
                $productFactory->addAttributeUpdate("meta_title", $params['product']['kurdish_meta_title'], $kurdishStoreId);
            }
            if (isset($params['product']['kurdish_meta_keyword']) && trim($params['product']['kurdish_meta_keyword'] !== '')) {
                $productFactory->addAttributeUpdate("meta_keyword", $params['product']['kurdish_meta_keyword'], $kurdishStoreId);
            }
            if (isset($params['product']['kurdish_meta_description']) && trim($params['product']['kurdish_meta_description'] !== '')) {
                $productFactory->addAttributeUpdate("meta_description", $params['product']['kurdish_meta_description'], $kurdishStoreId);
            }
        } catch (\Exception $e) {
            $this->mpHelper->logDataInLogger(
                "Observer_CatalogProductSaveAfterObserver execute : ".$e->getMessage()
            );
            $this->messageManager->addError($e->getMessage());
        }
    }
}
