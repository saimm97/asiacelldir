<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Block;

use Magento\Framework\View\Element\Template\Context;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Catalog\Model\CategoryRepository;
use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Helper\Output as CatalogHelper;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Directory\Model\Currency;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;

/**
 * Simpurchase class
 */
class SimPurchase extends \Magento\Framework\View\Element\Template
{
    private $helperData;

    /**
     * @var CategoryRepository
     */
    protected $categoryRepository;

    /**
     * @var ProductRepository
     */
    protected $productRepository;

    /**
     * @var CatalogHelper
     */
    protected $catalogHelper;

    /**
     * @var CategoryFactory
     */
    protected $categoryFactory;

    protected $categoryCollectionFactory;
    /**
     * @param Context $context
     * @param SimPurchaseData $helperData
     * @param CategoryRepository $categoryRepository
     * @param ProductRepository $productRepository
     * @param CatalogHelper $catalogHelper
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        Context $context,
        SimPurchaseData $helperData,
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        CatalogHelper $catalogHelper,
        CategoryFactory $categoryFactory,
        Currency $currency,
        CategoryCollectionFactory $categoryCollectionFactory,
        array $data = []
    ) {
        $this->helperData = $helperData;
        $this->categoryRepository = $categoryRepository;
        $this->productRepository = $productRepository;
        $this->catalogHelper = $catalogHelper;
        $this->categoryFactory = $categoryFactory;
        $this->currency = $currency;
        $this->categoryCollectionFactory=$categoryCollectionFactory;
        parent::__construct($context, $data);
    }

    public function getSPcatId()
    {
        return $this->helperData->getSPCatId();
    }

    /**
     * Return currency code
     */
    public function getBaseCurrencyCode()
    {
        return $this->helperData->getBaseCurrencyCode();
    }
    public function getCurrencyCode()
    {
        return $this->helperData->getCurrentCurrencyCode();
    }
    public function getCurrentCurrencySymbol()
    {
        return $this->currency->getCurrencySymbol();
    }
    /**
     * Return formated price
     */
    public function getFormatedPrice($value)
    {
        return $this->helperData->getFormatedPrice($value);
    }

    /**
     * Return sim purchase reservation fee
     */
    public function getReservationFee()
    {
        return $this->helperData->getSimPurchaseReservationFee();
    }

    public function getSPBanner()
    {
        $catId = $this->getSPcatId();
        $spBanner = '';
        if($catId != '')
        {
            $category = $this->categoryFactory->create()->load($catId);
            $spBanner = $category->getImageUrl();
        }
        return $spBanner;
    }

    public function getSimPurchaseSubCats()
    {
        $catId = $this->getSPcatId();
        $subcats = [];
        if($catId != '')
        {
            $category = $this->categoryFactory->create()->load($catId);
            $subCategories = $category->getChildrenCategories();
            $c = 0;
            foreach($subCategories as $subc)
            {
                $sid = $subc->getId();
                //$subcat = $this->categoryRepository->get($sid);
                $subcat = '';
                $subcat = $this->categoryFactory->create()->load($sid);
                $sname = $subcat->getName();
                $simageurl = $subcat->getImageUrl();
                $sdesc = $this->catalogHelper->categoryAttribute($subcat, $subcat->getDescription(), 'description');;
                $subcats[$c]["id"] = $sid;           
                $subcats[$c]["name"] = $sname;
                $subcats[$c]["imageurl"] = $simageurl ? $simageurl : '';
                $subcats[$c]["description"] = $sdesc;
                 $subcats[$c]["url"] = $this->createUrlKey($sname);
                $productCol = $subcat->getProductCollection()->addAttributeToSelect('*');
                $pId = '';
                foreach($productCol as $pro)
                {
                    $pId = $pro->getId();
                }
                if($pId != '')
                {
                    $subcats[$c]["productData"] = $this->getSimPurchaseProductdetails($pId);
                }
                $c++;
            }
        }
        return $subcats;
    }

    public function getAsiacellProducts($catId)
    {
        $asiacellProducts = [];
        if($catId != '')
        {
            $category = $this->categoryFactory->create()->load($catId);
            $c = 0;
            $productCol = $category->getProductCollection()->addAttributeToSelect('*');
            foreach($productCol as $pro)
            {
                $pId = $pro->getId();
                if($pId != '')
                {
                    $asiacellProducts[$c] = $this->getSimPurchaseProductdetails($pId);
                    $apProductImageUrl = $this->getProductImageUrl($pId);
                    $pname=$pro->getName();
                    $asiacellProducts[$c]['imageurl'] = $apProductImageUrl ? $apProductImageUrl : '';
                    $asiacellProducts[$c]['url'] = $this->createUrlKey($pname);;
                }
                $c++;
            }
        }
        return $asiacellProducts;
    }

    /**
     * Get details of sim
     */
    public function getSimPurchaseProductdetails($pid)
    {
        $productData = [];
        $product = $this->productRepository->getById($pid);
        $pDescription = $this->catalogHelper->productAttribute($product, $product->getDescription(), 'description');
        $productData["id"] = $product->getId();
        $productData["name"] = $product->getName();
        $productData["price"] = $product->getFinalPrice();
        $productData["offer"] = 50;
        $productData["discount"] = 15;
        $productData["discount_percentage"] = 5;
        $productData["vat"] = 12;
        $productData["shortdescription"] = $product->getShortDescription();
        $productData["description"] = $pDescription;
        $productData["sku"] = $product->getSku();
        return $productData;
    }

    public function getProductImageUrl($pId){
        $product = $this->productRepository->getById($pId);
        if($product->getData('image')){
            return $product->getData('image');
        }else{
            return null;
        }
    }
    public function createUrlKey($title) 
        {
            $url = preg_replace('#[^0-9a-z]+#i', '-', $title);
            $urlKey = strtolower($url);
            return $urlKey;
        }
}
