<?php

namespace Asiacell\Onboarding\ViewModel;

use Magento\Framework\App\Http\Context;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Phrase;
use Magento\Catalog\Api\AttributeSetRepositoryInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Eav\Model\Config;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Catalog\Block\Product\ImageBuilder;
use Magento\Catalog\Model\Product\Option;
use Magento\Checkout\Helper\Cart as CartHelper;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Model\StoreManagerInterface;
use Ana\Onboarding\Service\DiscoveryApi;
use Ana\Nationality\Model\NationalityFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Payment\Api\PaymentMethodListInterface;
use Asiacell\Onboarding\Helper\Data;

class SimOnboarding implements ArgumentInterface
{
    private $httpContext;

    private $attributeSetRepository;

    private $productRepository;

    private $eavConfig;

    private $searchCriteriaBuilder;

    private $filterBuilder;

    private $filterGroupBuilder;

    private $redirectInterface;

    private $imageBuilder;

    private $productOptions;

    private $cartHelper;

    private $customerRepository;

    private $customerSession;

    private $storeManager;

    private $priceCurrency;

    private $discoveryApi;

    private $nationalityFactory;

    private $scopeConfig;

    private $paymentMethodList;

    private $helperData;

    public function __construct(
        Context $httpContext,
        ResourceConnection $resourceConnection,
        AttributeSetRepositoryInterface $attributeSetRepository,
        ProductRepositoryInterface $productRepository,
        Config $eavConfig,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        FilterBuilder $filterBuilder,
        FilterGroupBuilder $filterGroupBuilder,
        RedirectInterface $redirectInterface,
        ImageBuilder $imageBuilder,
        Option $productOptions,
        CartHelper $cartHelper,
        CustomerRepositoryInterface $customerRepository,
        Session $customerSession,
        PriceCurrencyInterface $priceCurrency,
        StoreManagerInterface $storeManager,
        DiscoveryApi $discoveryApi,
        NationalityFactory $nationalityFactory,
        ScopeConfigInterface $scopeConfig,
        PaymentMethodListInterface $paymentMethodList,
        Data $helperData
    ) {
        $this->httpContext = $httpContext;
        $this->resourceConnection = $resourceConnection;
        $this->attributeSetRepository = $attributeSetRepository;
        $this->productRepository = $productRepository;
        $this->eavConfig = $eavConfig;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->filterBuilder = $filterBuilder;
        $this->filterGroupBuilder = $filterGroupBuilder;
        $this->redirectInterface = $redirectInterface;
        $this->imageBuilder = $imageBuilder;
        $this->productOptions = $productOptions;
        $this->cartHelper = $cartHelper;
        $this->customerRepository = $customerRepository;
        $this->customerSession = $customerSession;
        $this->priceCurrency = $priceCurrency;
        $this->storeManager = $storeManager;
        $this->discoveryApi = $discoveryApi;
        $this->nationalityFactory = $nationalityFactory;
        $this->scopeConfig = $scopeConfig;
        $this->paymentMethodList = $paymentMethodList;
        $this->helperData = $helperData;
    }

    public function getLoadedProduct($productId)
    {
        $product = '';
        if (isset($productId) && $productId > 0) {
            try {
                $product = $this->productRepository->getById($productId);
            } catch (NoSuchEntityException $e) {
                $product = '';
            }
        }

        return $product;
    }

    public function getAnaOffers()
    {
        return $this->discoveryApi->getAnaPlans();
    }

    public function getOoredooPlanProducts($all = false, $storeId = '')
    {
        $ooredooPlanProducts = [];
        $simOnboardingAttributeSets = $this->helperData->getSimOnboardingAttributeAets($storeId);

        if (count($simOnboardingAttributeSets) > 0) {
            $statusFilter = $this->filterBuilder
                ->setField("status")
                ->setValue(1)
                ->setConditionType("eq")
                ->create();
            $statusFilterGroup = $this->filterGroupBuilder
                ->addFilter($statusFilter)
                ->create();

            $attributeSetIdFilter = $this->filterBuilder
                ->setField("attribute_set_id")
                ->setValue($simOnboardingAttributeSets)
                ->setConditionType("in")
                ->create();
            $attributeSetIdFilterGroup = $this->filterGroupBuilder
                ->addFilter($attributeSetIdFilter)
                ->create();

            if ($all) {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$attributeSetIdFilterGroup])
                    ->create();
            } else {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$statusFilterGroup, $attributeSetIdFilterGroup])
                    ->create();
            }

            $products = $this->productRepository->getList($searchCriteria)->getItems();
            if ($products) {
                foreach ($products as $product) {
                    $ooredooPlanProducts[] = $product;
                }
            }
        }

        return $ooredooPlanProducts;
    }

    public function getVisibleProductAttributes($product)
    {
        $data = [];
        $attributes = $product->getAttributes();
        foreach ($attributes as $attribute) {
            if ($attribute->getIsVisibleOnFront()) {
                $value = $attribute->getFrontend()->getValue($product);

                if ($value instanceof Phrase) {
                    $value = (string)$value;
                } elseif ($attribute->getFrontendInput() == 'price' && is_string($value)) {
                    $value = $this->priceCurrency->convertAndFormat($value);
                }

                if (is_string($value) && strlen(trim($value))) {
                    $data[$attribute->getAttributeCode()] = [
                        'label' => $attribute->getStoreLabel(),
                        'value' => $value,
                        'code' => $attribute->getAttributeCode(),
                    ];
                }
            }
        }

        return $data;
    }

    public function getAnaProducts($all = false)
    {
        $anaProducts = [];
        $attributeSetId = 0;
        $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('attribute_set_name', 'Pre-Defined ANA Plans', 'eq')
                ->create();
        $attributeSetList = $this->attributeSetRepository->getList($searchCriteria)->getItems();
        if ($attributeSetList) {
            foreach ($attributeSetList as $attributeSet) {
                $attributeSetId = $attributeSet->getAttributeSetId();
            }
        }

        if ($attributeSetId > 0) {
            $statusFilter = $this->filterBuilder
                ->setField("status")
                ->setValue(1)
                ->setConditionType("eq")
                ->create();
            $statusFilterGroup = $this->filterGroupBuilder
                ->addFilter($statusFilter)
                ->create();

            $attributeSetIdFilter = $this->filterBuilder
                ->setField("attribute_set_id")
                ->setValue($attributeSetId)
                ->setConditionType("eq")
                ->create();
            $attributeSetIdFilterGroup = $this->filterGroupBuilder
                ->addFilter($attributeSetIdFilter)
                ->create();

            $offerIdFilter = $this->filterBuilder
                ->setField("offer_id")
                ->setConditionType("notnull")
                ->create();
            $offerIdFilterGroup = $this->filterGroupBuilder
                ->addFilter($offerIdFilter)
                ->create();

            if ($all) {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$attributeSetIdFilterGroup, $offerIdFilterGroup])
                    ->create();
            } else {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$statusFilterGroup, $attributeSetIdFilterGroup, $offerIdFilterGroup])
                    ->create();
            }

            $products = $this->productRepository->getList($searchCriteria)->getItems();
            if ($products) {
                foreach ($products as $product) {
                    $offerId = $product->getOfferId();
                    $anaProducts[$offerId] = $product;
                }
            }
        }

        return $anaProducts;
    }

    public function getCustomizedAnaProducts($all = false)
    {
        $customizedAnaProducts = [];
        $attributeSetId = 0;
        $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('attribute_set_name', 'Customized ANA Plans', 'eq')
                ->create();
        $attributeSetList = $this->attributeSetRepository->getList($searchCriteria)->getItems();
        if ($attributeSetList) {
            foreach ($attributeSetList as $attributeSet) {
                $attributeSetId = $attributeSet->getAttributeSetId();
            }
        }

        if ($attributeSetId > 0) {
            $statusFilter = $this->filterBuilder
                ->setField("status")
                ->setValue(1)
                ->setConditionType("eq")
                ->create();
            $statusFilterGroup = $this->filterGroupBuilder
                ->addFilter($statusFilter)
                ->create();

            $attributeSetIdFilter = $this->filterBuilder
                ->setField("attribute_set_id")
                ->setValue($attributeSetId)
                ->setConditionType("eq")
                ->create();
            $attributeSetIdFilterGroup = $this->filterGroupBuilder
                ->addFilter($attributeSetIdFilter)
                ->create();

            $offerIdFilter = $this->filterBuilder
                ->setField("offer_id")
                ->setConditionType("notnull")
                ->create();
            $offerIdFilterGroup = $this->filterGroupBuilder
                ->addFilter($offerIdFilter)
                ->create();

            if ($all) {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$attributeSetIdFilterGroup, $offerIdFilterGroup])
                    ->create();
            } else {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$statusFilterGroup, $attributeSetIdFilterGroup, $offerIdFilterGroup])
                    ->create();
            }

            $products = $this->productRepository->getList($searchCriteria)->getItems();
            if ($products) {
                foreach ($products as $product) {
                    $offerId = $product->getOfferId();
                    $customizedAnaProducts[$offerId] = $product;
                }
            }
        }

        return $customizedAnaProducts;
    }

    public function getAddonProducts($all = false)
    {
        $addOnProducts = [];
        $attributeSetId = 0;
        $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('attribute_set_name', 'Addon Customized ANA Plans', 'eq')
                ->create();
        $attributeSetList = $this->attributeSetRepository->getList($searchCriteria)->getItems();
        if ($attributeSetList) {
            foreach ($attributeSetList as $attributeSet) {
                $attributeSetId = $attributeSet->getAttributeSetId();
            }
        }

        if ($attributeSetId > 0) {
            $statusFilter = $this->filterBuilder
                ->setField("status")
                ->setValue(1)
                ->setConditionType("eq")
                ->create();
            $statusFilterGroup = $this->filterGroupBuilder
                ->addFilter($statusFilter)
                ->create();

            $attributeSetIdFilter = $this->filterBuilder
                ->setField("attribute_set_id")
                ->setValue($attributeSetId)
                ->setConditionType("eq")
                ->create();
            $attributeSetIdFilterGroup = $this->filterGroupBuilder
                ->addFilter($attributeSetIdFilter)
                ->create();

            $offerIdFilter = $this->filterBuilder
                ->setField("offer_id")
                ->setConditionType("notnull")
                ->create();
            $offerIdFilterGroup = $this->filterGroupBuilder
                ->addFilter($offerIdFilter)
                ->create();

            if ($all) {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$attributeSetIdFilterGroup, $offerIdFilterGroup])
                    ->create();
            } else {
                $searchCriteria = $this->searchCriteriaBuilder
                    ->setFilterGroups([$statusFilterGroup, $attributeSetIdFilterGroup, $offerIdFilterGroup])
                    ->create();
            }

            $products = $this->productRepository->getList($searchCriteria)->getItems();
            if ($products) {
                foreach ($products as $product) {
                    $offerId = $product->getOfferId();
                    $addOnProducts[$offerId] = $product;
                }
            }
        }

        return $addOnProducts;
    }

    public function getProductOptionFromId($productId)
    {
        $productOptions = '';
        $product = $this->getLoadedProduct($productId);
        if ($product instanceof \Magento\Catalog\Model\Product) {
            $options = $this->productOptions->getProductOptionCollection($product);
            $productOptions = $options->getData();
        }

        return $productOptions;
    }

    public function getAddToCartUrlForProduct($productId)
    {
        $cartUrl = '';
        $product = $this->getLoadedProduct($productId);
        if ($product instanceof \Magento\Catalog\Model\Product) {
            $cartUrl = $this->cartHelper->getAddUrl($product);
        }

        return $cartUrl;
    }

    public function getFormattedPrice($price, $includeContainer = false, $precision = 2)
    {
        $priceNumber = floor($price);
        $fraction = $price - $priceNumber;
        if ($fraction > 0 && $fraction < 1) {
            //do nothing, use default
        } else {
            $precision = 0;
        }

        return $this->priceCurrency->format($price, $includeContainer, $precision);
    }

    public function getCurrencySymbol()
    {
        return $this->priceCurrency->getCurrencySymbol();
    }

    public function getCustomerGenderOptions()
    {
        $attribute = $this->eavConfig->getAttribute('customer', 'gender');
        $options = $attribute->getSource()->getAllOptions();
        return $options;
    }

    public function getNationalityOptions()
    {
        $lang_code = 'en';
        $storeId = $this->storeManager->getStore()->getId();
        if ($storeId == 2) {
            $lang_code = 'ar';
        }
        /* $nationalityCollection = $this->nationalityFactory
            ->create()
            ->getCollection()
            ->addFieldToFilter('lang_code', ['eq' => $lang_code])
            ->getData(); */

        $connection = $this->resourceConnection->getConnection(); 
        $query = "SELECT * FROM nationality where lang_code = '$lang_code'";
        $nationalityCollection = $connection->fetchAll($query);

        $countryCollection = [];
        $countryCollection[] = [
            'value' => '',
            'label' => ''
        ];
        foreach ($nationalityCollection as $nationalityInfo) {
            $option = [
                'value' => $nationalityInfo['value_cod'],
                'label' => $nationalityInfo['displaytext']
            ];
            $countryCollection[] = $option;
        }

        return $countryCollection;
    }

    public function getCustomerNationalityOptionsName($nationality)
    {

        $connection = $this->resourceConnection->getConnection(); 
        $query = "SELECT * FROM nationality where value_cod = '$nationality'";
        $nationalityCollection = $connection->fetchAll($query);
        $countryname=array_shift($nationalityCollection);
        if (!$countryname) {
            return "Not Set Nationality";
        } else {
            return $countryname['value_fulfilment'];
        }
        
    }

    public function getMediaUrl()
    {
        return $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
    }
    
    public function getCivilImage()
    {
        $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;

        return $this->scopeConfig->getValue('discovery_api/civil_id/image_upload', $storeScope);
    }

    public function getActivePaymentMethods()
    {
        $paymentMethodlists = [];
        $storeId = $this->storeManager->getStore()->getId();
        $activePaymentMethodList = $this->paymentMethodList->getActiveList($storeId);
        $i = 0;
        foreach ($activePaymentMethodList as $payment) {
            if ($payment->getCode() == "ccavenue" || $payment->getCode() == "ana_tap" || $payment->getCode() == "ana_tap_vault") {
                $paymentMethodlists[$i]['payment_code'] = $payment->getCode();
                $paymentMethodlists[$i]['title'] = $payment->getTitle();
            }
            $i++;
        }
        return $paymentMethodlists;
    }

    public function getCustomerMsisdn()
    {
        $result = [];
        $isLoggedIn = $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
        if ($isLoggedIn) {
            $customerId = $this->customerSession->getCustomer()->getId();
            $existingCustomer = $this->customerRepository->getById($customerId);
            $countryCode = '';
            $customerMobileNo = '';
            if ($existingCustomer->getCustomAttribute('country_code')) {
                $countryCode = $existingCustomer->getCustomAttribute('country_code')->getValue();
            }
            if ($existingCustomer->getCustomAttribute('mobile_number')) {
                $customerMobileNo = $existingCustomer->getCustomAttribute('mobile_number')->getValue();
            }
            $result['countryCode'] = $countryCode;
            $result['customerMobileNo'] = $customerMobileNo;
            $result['customerMsisdn'] = $countryCode.$customerMobileNo;
        }

        return $result;
    }

    public function getProductImage($product, $imageId, $attributes = [])
    {
        return $this->imageBuilder->create($product, $imageId, $attributes);
    }

    public function getRefererUrl()
    {
        return $this->redirectInterface->getRefererUrl();
    }
}
