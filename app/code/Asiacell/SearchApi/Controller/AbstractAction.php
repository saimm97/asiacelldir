<?php
    namespace Asiacell\SearchApi\Controller;

    use Magento\Framework\App\RequestInterface;
    use Magento\Framework\App\ResponseInterface;
    use Magento\Framework\Exception\NotFoundException;
    use Magento\Catalog\Model\Layer\Category\FilterableAttributeList;
    use Magento\Catalog\Model\Layer\FilterListFactory;
    use Magento\Catalog\Model\Layer\Resolver as layerResolver;
    use Psr\Log\LoggerInterface as Logger;
    use Magento\Customer\Api\AccountManagementInterface;
    use Magento\Framework\App\ResourceConnection;
    use Magento\Framework\App\CsrfAwareActionInterface;
    use Magento\Framework\App\Request\InvalidRequestException;
    use Mirasvit\Brand\Repository\BrandPageRepository;
    use Magento\Customer\Model\Customer;
    use Magento\Customer\Model\ResourceModel\CustomerFactory;
    use Magento\Quote\Api\CartRepositoryInterface;
    use Magento\Sales\Api\OrderManagementInterface;
    use Magento\Framework\Api\SearchCriteriaBuilder;
    
    abstract class AbstractAction extends \Magento\Framework\App\Action\Action implements CsrfAwareActionInterface
    {
        public $countryCode = "kw";
        protected $_storeManager; 
        protected $session;
        protected $logger;
        protected $__customerSession;  
        protected $customerAccountManagement; 
        protected $_customerRepositoryInterface;
        protected $tokenModelFactory;
        protected $_customerFactory;
        protected $customerCollectionFactory;
        protected $currencyHelper;
        protected $brandPageRepository;
        protected $_recommendedsFactory;
        protected $_productRepository;
        protected $_groupedProductPrice;
        protected $_bundleProductPrice;
        protected $_categoryFactory; 
        protected $filterableAttributes;    
        protected $layerResolver;
        protected $filterListFactory;
        protected $_scopeConfig;
        protected $jsonResultFactory;
        protected $currency;
        protected $curlObj;
        protected $productCollectionFactory;
        protected $productFactory;
        protected $productsFactory;
        protected $registry;
        protected $_filterProvider;
        protected $actionBuilder;
        protected $_quoteLoader;   
        protected $_checkoutSession;
        protected $quoteRepository;
        protected $_addressFactory;
        protected $_countryFactory;
        protected $_encryptor;  
        protected $_customerRegistry;
        protected $customerUrl;
        protected $customerModel;
        protected $customerResourceFactory;
        protected $cartRepository;
        protected $orderManagement;
        protected $attributeSetRepository;
        protected $datetime;
        protected $_ignoredAttributeCodes = array('global' => array('entity_id', 'attribute_set_id', 'entity_type_id'));

        public function __construct(
                \Magento\Framework\App\Action\Context $context,
                \Magento\Store\Model\StoreManagerInterface $storeManager,
                \Magento\Framework\Session\SessionManagerInterface $session,
                Logger $logger, 
                \Magento\Customer\Model\Session $__customerSession, 
                AccountManagementInterface $customerAccountManagement,     
                \Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface, 
                ResourceConnection $resourceConnection,
                \Magento\Integration\Model\Oauth\TokenFactory $tokenModelFactory, 
                \Magento\Customer\Model\CustomerFactory $customerFactory,
                \Magento\Customer\Model\ResourceModel\Customer\CollectionFactory $customerCollectionFactory,
                \Magento\Framework\Pricing\Helper\Data $currencyHelper,
                BrandPageRepository $BrandPageRepository,   
                \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
                \Magento\GroupedProduct\Model\Product\CatalogPrice $GroupedProductPrice,
                \Magento\Bundle\Model\Product\Price $BundleProductPrice,
                \Magento\Catalog\Model\CategoryFactory $categoryFactory,
                FilterableAttributeList $filterableAttributes,
                layerResolver $layerResolver,
                FilterListFactory $filterListFactory,
                \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
                \Magento\Framework\Controller\Result\JsonFactory $jsonResultFactory,
                \Magento\Directory\Model\Currency $currency,
                \Magento\Framework\HTTP\Client\Curl $curlObj,
                \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
                \Magento\Catalog\Model\ResourceModel\ProductFactory $productFactory,
                \Magento\Catalog\Model\Product $productsFactory,
                \Magento\Framework\Registry $registry,
                \Magento\Cms\Model\Template\FilterProvider $filterProvider,
                \Magento\Framework\UrlInterface $actionBuilder,
                \Magento\Quote\Model\Quote $quoteLoader,   
                \Magento\Checkout\Model\Session $_checkoutSession,
                \Magento\Quote\Model\QuoteRepository $quoteRepository,
                \Magento\Customer\Model\AddressFactory $addressFactory,
                \Magento\Directory\Model\CountryFactory $countryFactory,
                \Magento\Framework\Encryption\Encryptor $encryptor, 
                \Magento\Customer\Model\CustomerRegistry $customerRegistry,
                \Magento\Customer\Model\Url $customerUrl,
                Customer $customerModel,
                CustomerFactory $customerResourceFactory,
                CartRepositoryInterface $cartRepository,
                OrderManagementInterface $orderManagement,
                SearchCriteriaBuilder $searchCriteriaBuilder,
                \Magento\Eav\Api\AttributeSetRepositoryInterface $attributeSetRepository,
                \Magento\Framework\Stdlib\DateTime\TimezoneInterface $datetime
             )
        {
            parent::__construct($context);
          
            $this->_storeManager = $storeManager;      
            $this->session = $session;
            $this->logger = $logger;     
            $this->__customerSession = $__customerSession;    
            $this->customerAccountManagement = $customerAccountManagement; 
            $this->_customerRepositoryInterface = $customerRepositoryInterface;
            $this->tokenModelFactory = $tokenModelFactory;
            $this->_customerFactory = $customerFactory;
            $this->customerCollectionFactory = $customerCollectionFactory;
            $this->currencyHelper = $currencyHelper;
            $this->_productRepository = $productRepository;
            $this->_groupedProductPrice = $GroupedProductPrice;
            $this->_bundleProductPrice = $BundleProductPrice;
            $this->_categoryFactory = $categoryFactory;
            $this->filterableAttributes = $filterableAttributes;
            $this->layerResolver = $layerResolver;
            $this->filterListFactory = $filterListFactory;
            $this->_scopeConfig = $scopeConfig;
            $this->jsonResultFactory = $jsonResultFactory;
            $this->brandPageRepository              = $BrandPageRepository;  
            $this->currency = $currency;
            $this->curlObj = $curlObj;
            $this->productCollectionFactory = $productCollectionFactory;
            $this->productFactory = $productFactory;
            $this->productsFactory = $productsFactory;
            $this->registry = $registry;
            $this->_filterProvider = $filterProvider;
            $this->actionBuilder = $actionBuilder;
            $this->_quoteLoader = $quoteLoader; 
            $this->_checkoutSession = $_checkoutSession;
            $this->resourceConnection = $resourceConnection;
            $this->quoteRepository = $quoteRepository;
            $this->_addressFactory = $addressFactory;
            $this->_countryFactory = $countryFactory;
            $this->_encryptor = $encryptor; 
            $this->_customerRegistry   = $customerRegistry;
            $this->customerUrl = $customerUrl;
            $this->customerModel = $customerModel;
            $this->customerResourceFactory = $customerResourceFactory;
            $this->cartRepository = $cartRepository;
            $this->orderManagement = $orderManagement;
            $this->attributeSetRepository = $attributeSetRepository;
            $this->searchCriteriaBuilder = $searchCriteriaBuilder;
            $this->datetime = $datetime;
        }
        protected function _getCustomerSession(){
            return $this->__customerSession;
        }
         
        public function createCsrfValidationException(RequestInterface $request): ? InvalidRequestException
        {
          return null;
        }

        public function validateForCsrf(RequestInterface $request): ?bool
        {
             return true;
        }

        public function getToken($email, $password)
        {
            $baseurl = $this->_storeManager->getStore()->getBaseUrl();
            $url = $baseurl . 'rest/V1/integration/customer/token';
            $Data = array(
                "username" => $email,
                "password" => $password
            );
            $jsonencode = json_encode($Data);


            // $this->curlObj->addHeader("Content-Type", "application/json");
            // $this->curlObj->post($url, $jsonencode);
            // $token = $this->curlObj->getBody();       
            $token = '';
            return $token;
        }

        public function getCustomerByEmail($email){
            $customerCollection = $this->customerCollectionFactory->create()->addFieldToFilter('email',$email)->getFirstItem();     
            return $customerCollection;
        }

        public function getCustomerByPhoneNumber($number, $country_code ){
            $customerCollection = $this->customerCollectionFactory->create()
                    ->addAttributeToSelect('*')                    
                    ->addAttributeToFilter('mobile_number', $number)
                    ->addAttributeToFilter('country_code', $country_code)
                    ->getFirstItem();  
            $cust_data = $customerCollection->getData();
            if(!$cust_data){
                 $customerCollection = $this->customerCollectionFactory->create()
                    ->addAttributeToSelect('*')                    
                    ->addAttributeToFilter('secondary_mobile_number', $number)
                    ->addAttributeToFilter('country_code', $country_code)
                    ->getFirstItem(); 
            }
            return $customerCollection;
        }

        public function getCustomerCustomAttributes($customer_id){
            $social = 0;
            $social_accounts = array();
            $cust_data =  array();
            $socialCollection = $this->_objectManager->create('Amasty\SocialLogin\Model\ResourceModel\Social\Collection');
            $collection = $socialCollection
                    ->addFieldToSelect('type')
                    ->addFieldToFilter('customer_id', $customer_id)
                    ->load();

            $social_data = $collection->getData();
            if(count($social_data) > 0){
                 $social = 1;
                 
                 foreach ($social_data as  $value) {
                    $social_accounts[] =  $value['type'];
                 }
            }
            $cust_data['social'] = $social;
                $cust_data['social_accounts'] = $social_accounts;
                        
            $customer =$this->_customerRepositoryInterface->getById($customer_id);
            $customerCustomAttributes = $customer->getCustomAttributes();
            foreach ($customerCustomAttributes as $key => $attr) {
                $cust_data[$key] = $attr->getValue();                      
            }
            if(!isset($cust_data['mobile_number'])){
                $cust_data['mobile_number'] = '';
            }
            return  $cust_data;
        }

        public function getcustomerfromToken() {
            $custModel = $this->_objectManager->get("Magento\Customer\Model\Customer");
            $baseurl = $this->_storeManager->getStore()->getBaseUrl();
            $auth_token = (string)$this->getRequest()->getHeader('Authorization');    
            // curl to get data from token of customer
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $baseurl . "rest/V1/customers/me");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
            $headers = array();
            $headers[] = "Authorization:" . $auth_token;
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $result = curl_exec($ch);
            $resess = json_decode($result); 
            if (curl_errno($ch)) {
                // echo 'Error:' . curl_error($ch);
                return false;
            }
            curl_close($ch);
            $cust_id = '';
            if (isset($resess->id)) {
                return $resess;           
            } else {
                return false;
            }
        }
        protected function checkInWishilist($_productid, $customer_id) {

            $witemid = '';
            if ($customer_id and $_productid) {
                $WishlistCollectionFactory = $this->_objectManager->get("Magento\Wishlist\Model\ResourceModel\Item\CollectionFactory");
                    
                $wishlist = $WishlistCollectionFactory->create();
                $wishlist->addCustomerIdFilter($customer_id);
                $wishlist->addFieldToFilter('product_id',$_productid  );
                $witemid = $wishlist->getFirstItem()->getWishlistItemId();
            }        
            return $witemid;
        }

        protected function isProductNew($product) {
            $newsFromDate = $product->getNewsFromDate();
            $newsToDate = $product->getNewsToDate();
            $localResolver = $this->_objectManager->create("Magento\Framework\Stdlib\DateTime\TimezoneInterface");
            if (!$newsFromDate && !$newsToDate) {
                return false;
            }
            return $localResolver->isScopeDateInInterval($product->getStore(), $newsFromDate, $newsToDate);
        }

        public function getMinimalPrice($product) {
            $minimal_price = '';
            try {
                $websitePRices = [];
                $currentWebsiteId = $this->_storeManager->getStore()->getWebsiteId();
                $priceCurrency = $this->_objectManager->create('Magento\Framework\Pricing\PriceCurrencyInterface');
                $tier_price = $product->getPriceInfo()->getPrice('tier_price')->getTierPriceList();
                if (count($tier_price) > 0) {
                    foreach ($tier_price as $pirces) {
                        if (isset($pirces['website_price']) and !empty($pirces['website_price'])) {
                            $websitePRices[(int)$pirces['website_id']][] = (float)$pirces['website_price'];
                        } else {
                            $websitePRices[(int)$pirces['website_id']][] = (float)$pirces['price']->getValue();
                        }
                    }
                    if (isset($websitePRices[(int)$currentWebsiteId])) {
                        return __('As low as') . " " . strip_tags($priceCurrency->convertAndFormat(min($websitePRices[(int)$currentWebsiteId])));
                    } else {
                        return __('As low as') . " " . strip_tags($priceCurrency->convertAndFormat(min($websitePRices[0])));
                    }
                }
                return $product->getPriceModel()->getTierPrices($product);
            }
            catch(\Exception $e) {
                $minimal_price = '';
            }
            return $minimal_price;
        }  

         public function getAllProductReviews($productId) {
            $rating = $this->_objectManager->get("Magento\Review\Model\ResourceModel\Review\CollectionFactory");
            $collection = $rating->create()->addEntityFilter('product', $productId)->addStatusFilter(\Magento\Review\Model\Review::STATUS_APPROVED)->setDateOrder();
            $reviewArr = array();
            $i = 0;
            foreach ($collection as $review) {
                $ReviewId = $review->getReviewId();
                $RatingInfo = $this->getReviewRatingInfo($ReviewId);
                $reviewArr[$i]['author'] = $review->getNickname();
                $reviewArr[$i]['comment'] = $review->getDetail();
                $reviewArr[$i]['info'] = $RatingInfo;
                $i++;
            }
            return $reviewArr;
        }
        public function getReviewRatingInfo($ReviewId) {
            $RateArr = array();
            $ratingCollection = $this->_objectManager->create('Magento\Review\Model\ResourceModel\Rating\Option\Vote\Collection')->addRatingInfo()->addFieldToFilter('review_id', $ReviewId);
            $i = 0;
            foreach ($ratingCollection as $ratingVal) {
                $RateArr[$i]['name'] = $ratingVal->getRatingCode();
                $RateArr[$i]['value'] = $ratingVal->getValue();
                $i++;
            }
            return $RateArr;
        }

        /**
         * @param  $quote
         * @return bool
         */
        public function prepareCustomerForQuote(&$quote) {
            $isNewCustomer = false;
            switch ($quote->getCheckoutMethod()) {
                case \Magento\Checkout\Model\Type\Onepage::METHOD_GUEST:
                    $this->_prepareGuestQuote($quote);
                    break;
                case \Magento\Checkout\Model\Type\Onepage::METHOD_REGISTER:
                    $this->_prepareNewCustomerQuote($quote);
                    $isNewCustomer = true;
                    break;
                default:
                    $this->_prepareCustomerQuote($quote);
                    break;
            }
            return $isNewCustomer;

        }

        /** 
         * Prepare quote for guest checkout order submit    
         *  
         * @param $quote    
         * @return  
         */ 
        protected function _prepareGuestQuote(&$quote) {    
            $quote->setCustomerId(null)->setCustomerEmail($quote->getBillingAddress()->getEmail())->setCustomerIsGuest(true)->setCustomerGroupId(\Magento\Customer\Model\Group::NOT_LOGGED_IN_ID);  
            return $this;   
        }   
        /** 
         * Prepare quote for customer registration and customer order submit    
         *  
         * @param  $quote   
         * @return  
         */ 
        protected function _prepareNewCustomerQuote(&$quote) {  
            $billing = $quote->getBillingAddress(); 
            $shipping = $quote->isVirtual() ? null : $quote->getShippingAddress();  
            //$customer = Mage::getModel('customer / customer');    
            $customer = $quote->getCustomer();  
            /* @var $customer Magento\Customer\Model\Customer */    
            $customerBilling = $billing->exportCustomerAddress();   
            $customer->addAddress($customerBilling);    
            $billing->setCustomerAddress($customerBilling); 
            $customerBilling->setIsDefaultBilling(true);    
            if ($shipping && !$shipping->getSameAsBilling()) {  
                $customerShipping = $shipping->exportCustomerAddress(); 
                $customer->addAddress($customerShipping);   
                $shipping->setCustomerAddress($customerShipping);   
                $customerShipping->setIsDefaultShipping(true);  
            } else {    
                $customerBilling->setIsDefaultShipping(true);   
            }   
            $this->_objectManager->create('Magento\Framework\DataObject\Copy')->copyFieldsetToTarget('checkout_onepage_quote', 'to_customer', $quote, $customer);   
            $customer->setPassword($customer->decryptPassword($quote->getPasswordHash()));  
            $quote->setCustomer($customer)->setCustomerId(true);    
            return $this;   
        }

        /**
         * Involve new customer to system
         *
         * @return $this
         */
        protected function _involveNewCustomer($quote) {
            $customer = $quote->getCustomer();
            $confirmationStatus = $this->_objectManager->create("Magento\Customer\Api\AccountManagementInterface")->getConfirmationStatus($customer->getId());
            if ($confirmationStatus === \Magento\Customer\Model\AccountManagement::ACCOUNT_CONFIRMATION_REQUIRED) {
                $url = $this->_objectManager->get('Magento\Customer\Model\Url')->getEmailConfirmationUrl($customer->getEmail());

                // @codingStandardsIgnoreStart
                return __(
                        'You must confirm your account. Please check your email for the confirmation link or <a href="%1">click here</a> for a new link.', $url
                );
                // @codingStandardsIgnoreEnd
            }
            return $this;
        }

        /**
         * Prepare quote for customer order submit
         *
         * @param  $quote
         * @return
         */
        protected function _prepareCustomerQuote(&$quote) {
            $billing = $quote->getBillingAddress();
            $shipping = $quote->isVirtual() ? null : $quote->getShippingAddress();
            $customer = $quote->getCustomer();
            if (!$billing->getCustomerId() || $billing->getSaveInAddressBook()) {
                $customerBilling = $billing->exportCustomerAddress();
                // $customer->addAddress($customerBilling);
                $billing->setCustomerAddress($customerBilling);
                $billing->setCustomerAddressId($customerBilling->getId());
            }
            if ($shipping && ((!$shipping->getCustomerId() && !$shipping->getSameAsBilling()) || (!$shipping->getSameAsBilling() && $shipping->getSaveInAddressBook()))) {
                $customerShipping = $shipping->exportCustomerAddress();
                //$customer->addAddress($customerShipping);
                $shipping->setCustomerAddress($customerShipping);
                $shipping->setCustomerAddressId($customerShipping->getId());
            }
            if (isset($customerBilling) && !$customer->getDefaultBilling()) {
                $customerBilling->setIsDefaultBilling(true);
            }
            if ($shipping && isset($customerShipping) && !$customer->getDefaultShipping()) {
                $customerShipping->setIsDefaultShipping(true);
            } else if (isset($customerBilling) && !$customer->getDefaultShipping()) {
                $customerBilling->setIsDefaultShipping(true);
            }
            $quote->setCustomer($customer);
            return $this;
        }

        protected function saveLinkPurchaged($orderItem) {
            $product = $orderItem->getProduct();
            if ($product && $product->getTypeId() != \Magento\Downloadable\Model\Product\Type::TYPE_DOWNLOADABLE) {
                return $this;
            }
            $linkPModel = $this->_objectManager->get('Magento\Downloadable\Model\Link\Purchased');
            if ($linkPModel->load($orderItem->getId(), 'order_item_id')->getId()) {
                return $this;
            }
            if (!$product) {
                $product = $this->productFactory->setStoreId($orderItem->getOrder()->getStoreId())->load($orderItem->getProductId());
            }
        }


        public function parse_csv_file($csvfile) {
            $csv = Array();
            try {
                $rowcount = 0;
                if (($handle = fopen($csvfile, "r")) !== FALSE) {            
                
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) 
                    {       
                            $k = stripslashes($data[0]); $v = stripslashes($data[1]);
                            
                            if($k != ""){
                                if($v == ""){ $v= $k; }
                                $csv[$k] = $v; 
                            }
                            
                    }
                    fclose($handle);
                } else { 
                    $this->logger->critical("csvreader: Could not read CSV");
                    error_log("csvreader: Could not read CSV ");
                    return $csv;
                }
            } catch (\Exception $e) {
                $this->logger->critical('Error on csv file:');
                $this->logger->critical($e);
                $this->logger->critical($e->getMessage());
                return $csv;               
            }
            return $csv;
        }

        public function getMediaUrl(){

            $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
            $directoryList = $objectManager->get('Magento\Framework\App\Filesystem\DirectoryList'); 
            $media_dir = $directoryList->getPath('media');

            return $media_dir;
        }

        public function get_string( $arrayget, $value) {
            
            $text_return  = isset($arrayget[$value])?$arrayget[$value]:"";
            if ( $text_return == "") {
                return $value;
            }
            
            return $text_return;
            
        }

        /**
         * Retrieve entity attributes values
         *
         * @param Mage_Core_Model_Abstract $object
         * @param array $attributes
         * @return Mage_Sales_Model_Api_Resource
         */
        protected function _getAttributes($object, $type, array $attributes = null) {
            $result = [];
            if (!is_object($object)) {
                return $result;
            }
            foreach ($object->getData() as $attribute => $value) {
                if ($this->_isAllowedAttribute($attribute, $type, $attributes)) {
                    $result[$attribute] = $value;
                }
            }
            if (isset($this->_attributesMap['global'])) {
                foreach ($this->_attributesMap['global'] as $alias => $attributeCode) {
                    $result[$alias] = $object->getData($attributeCode);
                }
            }
            if (isset($this->_attributesMap[$type])) {
                foreach ($this->_attributesMap[$type] as $alias => $attributeCode) {
                    $result[$alias] = $object->getData($attributeCode);
                }
            }
            return $result;
        }

        /**
        * Check is attribute allowed to usage
         *
         * @param Mage_Eav_Model_Entity_Attribute_Abstract $attribute
         * @param string $entityType
         * @param array $attributes
         * @return boolean
         */
        protected function _isAllowedAttribute($attributeCode, $type, array $attributes = null) {
            if (!empty($attributes) && !(in_array($attributeCode, $attributes))) {
                return false;
            }
            if (in_array($attributeCode, $this->_ignoredAttributeCodes['global'])) {
                return false;
            }
            if (isset($this->_ignoredAttributeCodes[$type]) && in_array($attributeCode, $this->_ignoredAttributeCodes[$type])) {
                return false;
            }
            return true;
        }
      
    }
