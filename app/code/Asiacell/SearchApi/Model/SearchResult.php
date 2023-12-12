<?php
namespace Asiacell\SearchApi\Model;

use Asiacell\SearchApi\Api\SearchResultManagementInterface;
use Magento\Framework\Webapi\Rest\Request;

class SearchResult implements SearchResultManagementInterface
{
    /**
     * @var Request
     */
    protected $_request;
    protected $storeManager;
    protected $scopeConfig;
    protected $productCollectionFactory;
    protected $groupedProductPrice;
    protected $bundleProductPrice;
    protected $jsonResultFactory;
    protected $productRepository;

    /**
     * @param SSODataHelper $ssoDataHelper,
     * @param Request $request
     */
    public function __construct(
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        \Magento\GroupedProduct\Model\Product\CatalogPrice $GroupedProductPrice,
        \Magento\Bundle\Model\Product\Price $BundleProductPrice,
        \Magento\Framework\Controller\Result\JsonFactory $jsonResultFactory,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        Request $request
    ){
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->groupedProductPrice = $GroupedProductPrice;
        $this->bundleProductPrice = $BundleProductPrice;
        $this->jsonResultFactory = $jsonResultFactory;
        $this->productRepository = $productRepository;
        $this->_request = $request;
    }

    /**
     * @inheritdoc
     */
    public function getSearchResult()
    {
        //$post = $this->_request->getRequestData();
        //print_r($post); exit;
        $lang = 'en';
        try {
            $param = $this->_request->getRequestData();
            $objectManager =  \Magento\Framework\App\ObjectManager::getInstance();
            $storeManager = $objectManager->create("\Magento\Store\Api\StoreRepositoryInterface");
            if (isset($param['lang']) && $param['lang'] != '') {
                $lang = $param['lang'];
            }
            if ($lang == 'ar') {
                $store = $storeManager->get('ar');
                $currency = $store->getCurrentCurrency();
                $currencyCode=' دينار‏';//$currency->getCurrencyCode();
                $store_id = $store->getId();
            }
            if ($lang == 'en') {
                $store = $storeManager->get('default');
                $currency = $store->getCurrentCurrency();
                $currencyCode= 'IQD';//$currency->getCurrencyCode();
                $store_id = $store->getId();
            }
            if ($lang == 'ku') {
                $store = $storeManager->get('ku');
                $currency = $store->getCurrentCurrency();
                $currencyCode=' دينار‏'; //$currency->getCurrencyCode();
                $store_id = $store->getId();
            }
            
            $this->storeManager->setCurrentStore($store_id);

            if (!isset($param['query']) || empty($param['query'])) {
                throw new \Exception(__('Please pass search term'));
            }
            $query_param = strip_tags($param['query']);
            /* $query_param = explode(' ', $query_param); */

            $baseurl = $this->storeManager->getStore()->getBaseUrl();
            if (isset($request['subcat'])) {
                $subcat_ids = explode(',', $request['subcat']);
            } else {
                $subcat_ids = [];
            }
            $search_result = array();
            $pro_data = array();
            $page = (isset($param['p'])) ? $param['p'] : 1;
            $pageSize = $this->scopeConfig->getValue('catalog/frontend/grid_per_page', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
            $search_collection = $this->productCollectionFactory->create();
            //$search_collection->addFieldToFilter('entity_id', ['IN' => $pro_ids1]);
            if (sizeof($subcat_ids) > 0) {
                $search_collection->addCategoriesFilter(['in' => $subcat_ids]);
            }
            $search_collection->addAttributeToSelect('*');
            $search_collection->addAttributeToFilter('visibility', \Magento\Catalog\Model\Product\Visibility::VISIBILITY_BOTH);
            $search_collection->addAttributeToFilter('status', \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED);

            $search_array = array();
            $search_array[0]['like'] = '%' . trim($query_param) . '%';
            /* $i = 0;
            foreach ($query_param as $param) {
                $search_array[$i]['like'] = '%' . trim($param) . '%';
                $i++;
            } */
            $search_collection->addFieldToFilter('name', [$search_array]);
            // $search_collection->addAttributeToFilter(
            //     array(
            //         array('attribute' => 'name', [$search_array]),
            //         array('attribute' => 'description', [$search_array]),
            //         array('attribute' => 'sku', [$search_array])
            //     )
            // );
            // $search_collection->setCurPage($page);
            // $search_collection->setPageSize($pageSize);

            $i = 0;
            $total_pages = $search_collection->getLastPageNumber();
            $pro_data['products_per_page'] = $pageSize;
            $pro_data['current_page'] = $page;
            $pro_data['total_pages'] = $total_pages;
            if ($search_collection->getSize() > 0) {
                $search_collectionCount = $search_collection->count();
                $pro_data['product_count'] = $search_collectionCount;
                $i = 0;
                foreach ($search_collection as $product) {
                    $product = $this->productRepository->getById($product->getId());
                    $pro_data['products'][$i]['product_id'] = $product->getId();
                    $pro_data['products'][$i]['sku'] = $product->getSku();
                    $pro_data['products'][$i]['name'] = $product->getName();
                    $pro_data['products'][$i]['product_url'] = $product->getProductUrl();
                    $pro_data['products'][$i]['final_price'] = $product->getFinalPrice();
                    $pro_data['products'][$i]['discount_price'] = $product->getSpecialPrice();
                    $pro_data['products'][$i]['price'] = $product->getPrice();
                    $pro_data['products'][$i]['currency'] = $currencyCode;
                    $imgUrl = $thumbimgUrl = '';

                    if ($product->getImage() && (($product->getImage()) != 'no_selection')) {
                        $imgUrl = $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . 'catalog/product' . $product->getImage();
                    }

                    if ($product->getThumbnail() && (($product->getThumbnail()) != 'no_selection')) {
                        $thumbimgUrl = $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . 'catalog/product' . $product->getThumbnail();
                    }

                    /* End For price_html */
                    if ($product->getTypeId() == 'grouped') {
                        $minprice = '';

                        $minprice = $this->groupedProductPrice->getCatalogPrice($product);
                        $pro_data['products'][$i]['final_price'] = $minprice;
                    } elseif ($product->getTypeId() == 'bundle') {
                        $tierprice = [];

                        $tierprice = $this->bundleProductPrice->getTotalPrices($product);
                        if (is_array($tierprice)) {
                            $pro_data['products'][$i]['price_html'] = __('From %1 - Upto %2', $tierprice[0], $tierprice[1]);
                        } else {
                            $pro_data['products'][$i]['final_price'] = $tierprice;
                            $product->setFinalPrice($tierprice);
                        }
                    }

                    if (floatval($product->getPrice()) > 0 && floatval($product->getPriceInfo()->getPrice('final_price')->getValue()) < floatval($product->getPrice())) {
                        $pro_data['products'][$i]['final_disc'] = number_format(100 - (floatval($product->getPriceInfo()->getPrice('final_price')->getValue()) / floatval($product->getPrice()) * 100), 2);
                    }

                    $pro_data['products'][$i]['image'] = $imgUrl;
                    $pro_data['products'][$i]['thumbnail_image'] = $thumbimgUrl;
                    $pro_data['products'][$i]['in_stock'] = $product->isSalable();
                    $pro_data['products'][$i]['discount_start_date '] = $product->getData('special_from_date');
                    $pro_data['products'][$i]['discount_end_date '] = $product->getData('special_to_date');

                    ++$i;
                }
            }
            $data['product_data'] = $pro_data;
            $jsonArray['data'] = $data;
            $jsonArray['message'] = 'success';
            $jsonArray['status'] = "success";
            $jsonArray['status_code'] = 200;
        } catch (\Exception $e) {
            /*code start*/
            $generic_msg = "Something went wrong. Please try again later";
            $respMsg=$e->getMessage();
            if ($lang == 'arabic') {
            $respMsg = $this->get_string($arrayget, $respMsg);
            $generic_msg = "حدث خطأ ما. يرجى المحاولة مرة أخرى لاحقاً";
            }
            /*close code*/
            $jsonArray['data'] = null;
            $jsonArray['message'] = $generic_msg;
            $jsonArray['sys_msg'] = $e->getMessage();
            $jsonArray['status'] = "fail";
            $jsonArray['status_code'] = 0;
        }
       // $result = $this->jsonResultFactory->create();
        //$result->setData($jsonArray);
        return $jsonArray;
        
    }

}
