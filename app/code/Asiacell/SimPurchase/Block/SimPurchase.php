<?php
namespace Asiacell\SimPurchase\Block;

use Magento\Framework\View\Element\Template\Context;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Catalog\Model\CategoryRepository;
use Magento\Catalog\Model\ProductRepository;
use Magento\Catalog\Helper\Output as CatalogHelper;
use Magento\Catalog\Model\CategoryFactory;

class SimPurchase extends \Magento\Framework\View\Element\Template
{
    private $helperData;
    
    protected $categoryRepository;
    
    protected $productRepository;
    
    protected $catalogHelper;

    protected $categoryFactory;

    public function __construct(
        Context $context,
        SimPurchaseData $helperData,
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        CatalogHelper $catalogHelper,
        CategoryFactory $categoryFactory,
        array $data = []
    ) {
        $this->helperData = $helperData;
        $this->categoryRepository = $categoryRepository;
        $this->productRepository = $productRepository;
        $this->catalogHelper = $catalogHelper;
        $this->categoryFactory = $categoryFactory;
        parent::__construct($context, $data);
    }
    
    public function getSPcatId()
    {
        return $this->helperData->getSPCatId();
    }
    
    public function getCurrentCurrency()
    {
        return $this->helperData->getCurrentCurrency();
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

    public function getSimPurchaseProductdetails($pid)
    {
        $productData = [];
        $product = $this->productRepository->getById($pid);
        $pDescription = $this->catalogHelper->productAttribute($product, $product->getDescription(), 'description');
        $productData["id"] = $product->getId();
        $productData["name"] = $product->getName();
        $productData["price"] = $product->getFinalPrice();
        $productData["shortdescription"] = $product->getShortDescription();
        $productData["description"] = $pDescription;
        return $productData;
    }
}