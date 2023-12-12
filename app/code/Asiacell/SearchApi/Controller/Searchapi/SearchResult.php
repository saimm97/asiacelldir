<?php
namespace Asiacell\SearchApi\Controller\Searchapi;

use Magento\Framework\App\Action\HttpGetActionInterface;

class SearchResult extends \Asiacell\SearchApi\Controller\AbstractAction implements HttpGetActionInterface
{ 
    public function execute()
    {
        $lang = 'en';
        try {
            $param = $this->getRequest()->getParams();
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
            
            $this->_storeManager->setCurrentStore($store_id);

            if (!isset($param['query']) || empty($param['query'])) {
                throw new \Exception(__('Please pass search term'));
            }
            $query_param = strip_tags($param['query']);
            /* $query_param = explode(' ', $query_param); */

            $baseurl = $this->_storeManager->getStore()->getBaseUrl();
            if (isset($request['subcat'])) {
                $subcat_ids = explode(',', $request['subcat']);
            } else {
                $subcat_ids = [];
            }
            $search_result = array();
            $pro_data = array();
            $page = (isset($param['p'])) ? $param['p'] : 1;
            $pageSize = $this->_scopeConfig->getValue('catalog/frontend/grid_per_page', \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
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
                    $product = $this->_productRepository->getById($product->getId());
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
                        $imgUrl = $this->_storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . 'catalog/product' . $product->getImage();
                    }

                    if ($product->getThumbnail() && (($product->getThumbnail()) != 'no_selection')) {
                        $thumbimgUrl = $this->_storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . 'catalog/product' . $product->getThumbnail();
                    }

                    /* End For price_html */
                    if ($product->getTypeId() == 'grouped') {
                        $minprice = '';

                        $minprice = $this->_groupedProductPrice->getCatalogPrice($product);
                        $pro_data['products'][$i]['final_price'] = $minprice;
                    } elseif ($product->getTypeId() == 'bundle') {
                        $tierprice = [];

                        $tierprice = $this->_bundleProductPrice->getTotalPrices($product);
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
            $data['filters'] = [];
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
        $result = $this->jsonResultFactory->create();
        $result->setData($jsonArray);
        return $result;
    }

}
