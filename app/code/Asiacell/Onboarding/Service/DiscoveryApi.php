<?php

namespace Asiacell\Onboarding\Service;

use Magento\Framework\App\Http\Context;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Encryption\Encryptor;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Stdlib\DateTime\DateTimeFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Model\CustomerFactory as CustomerModelFactory;
use Magento\Customer\Model\Session;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Asiacell\Onboarding\Helper\Data;
use Webkul\Otp\Api\OtpRepositoryInterface;
use Webkul\Otp\Api\Data\OtpInterface;
use Magento\Framework\Exception\NoSuchEntityException;

class DiscoveryApi
{
    private $httpContext;

    private $searchCriteriaBuilder;

    private $encryptor;

    private $curlClient;

    private $dateTimeFactory;

    private $productRepository;

    private $customerRepository;

    private $customerFactory;

    private $customerModelFactory;

    private $customerSession;

    private $storeManager;

    private $logger;

    private $helperData;

    private $otpRepositoryInterface;

    private $otpInterface;

    public function __construct(
        Context $httpContext,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        Encryptor $encryptor,
        Curl $curl,
        DateTimeFactory $dateTimeFactory,
        ProductRepositoryInterface $productRepository,
        CustomerRepositoryInterface $customerRepository,
        CustomerInterfaceFactory $customerFactory,
        CustomerModelFactory $customerModelFactory,
        Session $customerSession,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger,
        Data $helperData,
        OtpRepositoryInterface $otpRepositoryInterface,
        OtpInterface $otpInterface
    ) {
        $this->httpContext = $httpContext;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->encryptor = $encryptor;
        $this->curlClient = $curl;
        $this->dateTimeFactory = $dateTimeFactory;
        $this->productRepository = $productRepository;
        $this->customerRepository = $customerRepository;
        $this->customerFactory = $customerFactory;
        $this->customerModelFactory = $customerModelFactory;
        $this->customerSession = $customerSession;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
        $this->helperData = $helperData;
        $this->otpRepositoryInterface = $otpRepositoryInterface;
        $this->otpInterface = $otpInterface;
    }

    public function getGenerateToken(){
        $apiUrl = $this->helperData->getConfigValue(Data::DISCOVERY_API_URL);
        $xapikey = $this->helperData->getConfigValue(Data::DISCOVERY_XAPIKEY);
        $authorization = $this->helperData->getConfigValue(Data::DISCOVERY_AUTHORIZATION);

        $this->curlClient->addHeader("Content-Type", "application/json; charset=utf-8");
        $this->curlClient->addHeader("x-apikey", $xapikey);
        $this->curlClient->addHeader("Authorization : "."Basic ".$authorization );
        $this->curlClient->get($apiUrl);
        return $response = $this->curlClient->getBody();

    }

    public function getAvailableNumbers($params = [])
    {
        $writer = new \Zend\Log\Writer\Stream(BP . '/pub/NumbersApi.txt');
        $logger = new \Zend\Log\Logger();
        $logger->addWriter($writer);
        $logger->info('getAvailableNumbers');
        $this->logger->debug('getAvailableNumbers');
        $result = [];
        if (is_array($params) && !empty($params)) {
            $this->logger->debug('params');
            $this->logger->debug(print_r($params, true));
            $apiUrl = $this->helperData->getAvailableNumbersApiUrl();
            $startingPrice = 0; // - For Free this value will '0'for Special it will be 1 – to be configured
            $endPrice = 0; // - For Free this value will '0' for Special it will be 10000 – to be configured
            $numberClass = 'NORMAL'; // - For Free this value will 'NORMAL' for the special the value will be 'ROYAL' - To be configured
            $dealerId = $this->helperData->getAvailableNumbersDealerId(); 
            $poolType = $this->helperData->getAvailableNumbersPoolType(); 
            $queryParam = ''; // - The value will be “%{three digits added by the customer}% for both Free and Special, in case we don't have a number we will remove the <ser:QUERY_PATTERN> tag completely from request - Client side Hide/Show 10 by 10
            if (strtolower($params['number_type']) == 'special') {
                $startingPrice = 1;
                $endPrice = 10000;
                //$numberClass = 'ROYAL';
            }
            if (strtolower($params['number_type']) == 'premium') {
                $poolType = $this->helperData->getConfigValue(Data::AVAILNUMBERS_POOL_TYPE_PREMIUM);
            }
            $xml_post_string = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ser="http://services.nil.wataniya.com/">
                <soapenv:Header/>
                <soapenv:Body>
                    <ser:GetAvailableNumbersRequest>
                        <ser:getAvailableNumbersBeanIn>
                            <ser:STARTING_PRICE>'.$startingPrice.'</ser:STARTING_PRICE>
                            <ser:END_PRICE>'.$endPrice.'</ser:END_PRICE>
                            <ser:CLASS_NAME>'.$numberClass.'</ser:CLASS_NAME>
                            <ser:DEALER_ID>'.$dealerId.'</ser:DEALER_ID>
                            <ser:POOL_TYPE>'.$poolType.'</ser:POOL_TYPE>
                            <ser:RESULT_RANGE>100</ser:RESULT_RANGE>
                        </ser:getAvailableNumbersBeanIn>
                    </ser:GetAvailableNumbersRequest>
                </soapenv:Body>
            </soapenv:Envelope>';
            if (isset($params['number_search']) && trim($params['number_search']) != '') {
                $queryParam = "MNM_MOBILE_NUMBER LIKE '%".$params['number_search']."%'";
                $xml = new \SimpleXMLElement($xml_post_string);
                $nmOpts = $xml->getNamespaces(true);
                $xml->registerXPathNamespace('ser', $nmOpts['ser']);
                $child = $xml->xpath('//ser:getAvailableNumbersBeanIn')[0]->addChild('ser:QUERY_PATTERN', $queryParam);
                $xml_post_string = $xml->asXML();
            }

            try {
                $logger->info('apiUrl');
                $logger->info($apiUrl);
                $logger->info('xml_post_string');
                $logger->info($xml_post_string);
                $this->logger->debug('xml_post_string');
                $this->logger->debug($xml_post_string);
                $this->curlClient->addHeader("Content-Type", "text/xml");
                $this->curlClient->post($apiUrl, $xml_post_string);
                $response = $this->curlClient->getBody();
                $logger->info('response');
                $logger->info($response);
                /* $response = '<env:Envelope xmlns:env="http://schemas.xmlsoap.org/soap/envelope/">
                    <env:Header/>
                    <env:Body>
                        <GetAvailableNumbersResponse xmlns="http://services.nil.wataniya.com/">
                            <getAvailableNumbers>
                                <listOfAvailableNumbers>
                                    <AvailableNumbers MSISDN="60636587" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60692162" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66867451" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65935478" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60358879" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60359914" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65875374" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66359308" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66359368" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60476612" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60470558" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60613612" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60695309" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60697258" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60645349" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60647036" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60429012" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60650256" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60438298" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60725905" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60654972" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60714021" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60725842" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60714897" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60659038" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60494729" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60658064" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60498039" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60659210" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60681702" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60681569" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60684517" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60378125" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65882485" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60623504" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60624315" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60623076" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60614586" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65869790" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65872318" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65877421" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65876280" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60689637" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65874650" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65895664" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65869640" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60636853" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60729839" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60685298" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65972824" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66359307" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60679054" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60617682" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65874181" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66043873" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65877833" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60639619" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65957410" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66286358" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60389728" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60665940" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60665947" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60664798" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60663209" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60665814" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65871739" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66980101" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65878551" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65879910" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65878338" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60614536" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60616457" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60621823" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60623894" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60620956" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60621072" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65881096" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65869849" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65876330" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65872074" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65874931" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60630698" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="66400926" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65877372" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65874583" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65876823" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65873051" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65880736" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60652870" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60652913" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65876553" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60637166" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60656251" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60735058" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60679041" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60427612" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="60438263" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65880433" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65879430" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <AvailableNumbers MSISDN="65887914" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Matrix Pool"/>
                                    <Status>SUCCESS</Status>
                                    <ErrorCode>NIL1001</ErrorCode>
                                    <ErrorMessage>Positive NMS Response - Order(s) can be processed sucessfully.</ErrorMessage>
                                </listOfAvailableNumbers>
                            </getAvailableNumbers>
                        </GetAvailableNumbersResponse>
                    </env:Body>
                </env:Envelope>';
                if (strtolower($params['number_type']) == 'special') {
                    $response = '<env:Envelope xmlns:env="http://schemas.xmlsoap.org/soap/envelope/">
                        <env:Header/>
                        <env:Body>
                            <GetAvailableNumbersResponse xmlns="http://services.nil.wataniya.com/">
                                <getAvailableNumbers>
                                    <listOfAvailableNumbers>
                                        <AvailableNumbers MSISDN="66689476" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66610389" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66649153" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66648027" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66647763" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66646792" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66647835" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66645806" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66612781" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66652493" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66618457" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66649256" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641247" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66649218" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66643597" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66643598" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641556" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66638398" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66636859" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66638106" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66636095" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66634857" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66603927" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66649056" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66649085" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66685329" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66647769" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66647842" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66615371" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66614698" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66640586" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66638502" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637914" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637919" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66620534" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66620536" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66642635" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66648173" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66632577" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66618743" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66672839" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66659162" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66645851" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66618953" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66623849" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66625438" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66623394" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66623098" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66618628" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66638078" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637351" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66635473" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66608672" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641704" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641794" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66634308" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66649452" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637093" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66649054" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66638392" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66639352" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66642975" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66631550" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66647738" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66648835" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66624961" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66643876" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66634228" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66643368" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66643075" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66648557" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66648559" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66642096" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66642098" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637834" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66638275" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66639746" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66639328" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66638317" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637531" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66635931" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66645031" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66687431" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66647655" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66659463" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66673641" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66621979" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66635432" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641355" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641816" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66698261" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66648655" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637051" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637152" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637293" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66647713" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66648685" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641647" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66641576" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66637546" CLASS_TYPE="NORMAL" PRICE="5.0" POOL_TYPE="Matrix Pool"/>
                                        <Status>SUCCESS</Status>
                                        <ErrorCode>NIL1001</ErrorCode>
                                        <ErrorMessage>Positive NMS Response - Order(s) can be processed sucessfully.</ErrorMessage>
                                    </listOfAvailableNumbers>
                                </getAvailableNumbers>
                            </GetAvailableNumbersResponse>
                        </env:Body>
                    </env:Envelope>';
                }
                if (strtolower($params['number_type']) == 'premium') {
                    $response = '<env:Envelope xmlns:env="http://schemas.xmlsoap.org/soap/envelope/">
                        <env:Header/>
                        <env:Body>
                            <GetAvailableNumbersResponse xmlns="http://services.nil.wataniya.com/">
                                <getAvailableNumbers>
                                    <listOfAvailableNumbers>
                                        <AvailableNumbers MSISDN="12345678" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66123456" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66165789" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66225587" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66117475" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66745897" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66654787" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66564793" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66197536" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66753697" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66698243" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66173654" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66134982" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66273941" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66652975" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66926483" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66736482" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <AvailableNumbers MSISDN="66167964" CLASS_TYPE="NORMAL" PRICE="2000.0" POOL_TYPE="Matrix Pool"/>
                                        <Status>SUCCESS</Status>
                                        <ErrorCode>NIL1001</ErrorCode>
                                        <ErrorMessage>Positive NMS Response - Order(s) can be processed sucessfully.</ErrorMessage>
                                    </listOfAvailableNumbers>
                                </getAvailableNumbers>
                            </GetAvailableNumbersResponse>
                        </env:Body>
                    </env:Envelope>';
                } */

                $doc = new \DOMDocument();
                $doc->loadXML($response);
                $availableNumbers = $doc->getElementsByTagName("AvailableNumbers");
                $i = 0;
                foreach ($availableNumbers as $availableNumber) {
                    $result[$i]['msisdn'] = $availableNumber->getAttribute('MSISDN');
                    $result[$i]['price'] = $availableNumber->getAttribute('PRICE');
                    $i++;
                }
                shuffle($result);
            } catch (\Exception $e) {
                $this->logger->critical('getAvailableNumbers Error message', ['exception' => $e]);
            }
        }

        return $result;
    }

    public function sendSmsForOtp($params = [])
    {
        $result = [];
        if (is_array($params) && !empty($params)) {
            $apiUrl = $this->helperData->getConfigValue(Data::SMS_API_URL);
            $username = $this->helperData->getConfigValue(Data::API_USERNAME);
            $password = $this->helperData->getConfigValue(Data::API_PASSWORD);
            $originator = $this->helperData->getConfigValue(Data::SMS_ORIGINATOR);
            $channel = $this->helperData->getConfigValue(Data::SMS_CHANNEL);
            $msisdn = $params['user_msisdn'];
            $otp = rand(1000, 9999);

            try {
                $otpCollection = $this->otpRepositoryInterface->getByEmail($msisdn);
                if (is_array($otpCollection->getData())) {
                    $otpCollection->setEmail($msisdn);
                    $otpCollection->setOtp($otp);
                    $otpCollection->save($otpCollection);
                } else {
                    $this->otpInterface->setEmail($msisdn);
                    $this->otpInterface->setOtp($otp);
                    $this->otpRepositoryInterface->save($this->otpInterface);
                }

                $xml_post_string = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
                    <soap:Header xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
                        <wataniya:auth xmlns:wataniya="http://osb.wataniya.com">
                            <username>'.$username.'</username>
                            <password>'.$password.'</password>
                        </wataniya:auth>
                    </soap:Header>
                    <soapenv:Body>
                        <unif:UnifySendSMSRequest xmlns:unif="http://www.test.com.kw/UnifySendSMS">
                            <unif:Msisdn>'.$msisdn.'</unif:Msisdn>
                            <unif:Originator>'.$originator.'</unif:Originator>
                            <!--Optional:-->
                            <unif:Message>Your One Time Password is '.$otp.'</unif:Message>
                            <!--Optional:-->
                            <unif:Channel>'.$channel.'</unif:Channel>
                            <unif:SecondaryOriginator>Fasttelco</unif:SecondaryOriginator>
                        </unif:UnifySendSMSRequest>
                    </soapenv:Body>
                </soapenv:Envelope>';

                $this->curlClient->addHeader("Content-Type", "text/xml");
                $this->curlClient->post($apiUrl, $xml_post_string);
                $response = $this->curlClient->getBody();

                $xml = new \SimpleXMLElement($response);
                $result['responseCode'] = $xml->xpath('//ResponseCode')[0]->__toString();
                $result['responseMessage'] = $xml->xpath('//ResponseMessage')[0]->__toString();
            } catch (\Exception $e) {
                $this->logger->critical('sendSmsForOtp Error message', ['exception' => $e]);
            }
        }

        return $result;
    }

  

    public function getBillDetails($params = [])
    {
        $result = [];
        if (is_array($params) && !empty($params)) {
            $apiUrl = $this->helperData->getConfigValue(Data::GET_BILL_DETAILS_API_URL);
            $username = $this->helperData->getConfigValue(Data::API_USERNAME);
            $password = $this->helperData->getConfigValue(Data::API_PASSWORD);
            $customerMsisdn = $params['msisdn'];
            $customerMsisdnWithCountryCode = '965'.$params['msisdn'];
            $channel = $this->helperData->getConfigValue(Data::API_CHANNEL_WEB);
            $customerId = $params['customer_id'];
            $contractId = $params['contract_id'];
            $xml_post_string = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
                <soap:Header xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
                    <wataniya:auth xmlns:wataniya="http://osb.wataniya.com">
                        <username>'.$username.'</username>
                        <password>'.$password.'</password>
                    </wataniya:auth>
                </soap:Header>
                <soapenv:Body>
                    <get:getBillInfo xmlns:get="http://osb.ws.wataniya.com/GetTotalDuesService">
                        <!--Optional:-->
                        <msisdn>'.$customerMsisdnWithCountryCode.'</msisdn>
                    </get:getBillInfo>
                </soapenv:Body>
            </soapenv:Envelope>';

            try {
                $this->curlClient->addHeader("Content-Type", "text/xml");
                $this->curlClient->post($apiUrl, $xml_post_string);
                $response = $this->curlClient->getBody();
                /* $response = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
                    <soap:Header xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"/>
                    <soapenv:Body>
                        <ns2:getBillInfoResponse xmlns:ns2="http://osb.ws.wataniya.com/GetTotalDuesService">
                            <getTotalDuesResult>
                                <onlineBillInfoDTO>
                                    <customerId>25075594</customerId>
                                    <msisdn>96565594137</msisdn>
                                    <totalDueAmount>5.742</totalDueAmount>
                                </onlineBillInfoDTO>
                                <responseStatusDTO>
                                    <response_code>GEN000</response_code>
                                    <response_message>Transaction Successful</response_message>
                                </responseStatusDTO>
                            </getTotalDuesResult>
                        </ns2:getBillInfoResponse>
                    </soapenv:Body>
                </soapenv:Envelope>'; */

                $xml = new \SimpleXMLElement($response);
                $result['totalUnbilledAmount'] = $xml->xpath('//totalDueAmount') ? $xml->xpath('//totalDueAmount')[0]->__toString() : '';
                $result['responseCode'] = $xml->xpath('//response_code') ? $xml->xpath('//response_code')[0]->__toString() : '';
                $result['responseMessage'] = $xml->xpath('//response_message') ? $xml->xpath('//response_message')[0]->__toString() : '';
                $totalUnbilledAmount = $this->helperData->getFormattedPrice($result['totalUnbilledAmount']);
                $result['outstandingBalaceMessage'] = __('Note: The outstanding balance of your number %1 is %2. This will be added in your bill', $customerMsisdn, $totalUnbilledAmount);
            } catch (\Exception $e) {
                $this->logger->critical('getBillDetails Error message', ['exception' => $e]);
            }
        }

        return $result;
    }

    private function getFormatDate($month = 0, $zTime = false)
    {
        $dateModel = $this->dateTimeFactory->create();
        if ($zTime) {
            return $dateModel->gmtDate('Y-m-d\TH:i:s.000\Z', strtotime('+'.$month.' month'));
        }

        return $dateModel->gmtDate('Y-m-d', strtotime('+'.$month.' month'));
    }

    public function generateString($length = 64)
    {
        $keyspace = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        if ($length < 1) {
            return '';
        }
        $pieces = [];
        $max = mb_strlen($keyspace, '8bit') - 1;
        for ($i = 0; $i < $length; ++$i) {
            $pieces[] = $keyspace[random_int(0, $max)];
        }

        return implode('', $pieces);
    }

    public function createNewCustomer($customerData)
    {
        $newCustomer = null;
        try {
            $customer = $this->customerModelFactory->create();
            $customer->setWebsiteId($this->storeManager->getStore()->getWebsiteId());
            $customer->setEmail($customerData['emailaddress']);
            $customer->setFirstname($customerData['firstname']);
            $customer->setLastname($customerData['lastname']);
            $customer->setPassword($customerData['password']);
            $customerDataModel = $customer->getDataModel();
            $customerDataModel->setCustomAttribute('country_code', '965');
            $customerDataModel->setCustomAttribute('mobile_number', $customerData['mobile_number']);
            $customer->updateData($customerDataModel);
            $customer->save();
            $newCustomer = $this->customerRepository->getById($customer->getId());
        } catch (\Exception $e) {
            $this->logger->critical('createNewCustomer Error message', ['exception' => $e]);
        }

        return $newCustomer;
    }

    public function getCustomerByMobileNumber($mobileNumber)
    {
        $existingCustomer = null;
        try {
            $searchCriteria = $this->searchCriteriaBuilder
                    ->addFilter('mobile_number', $mobileNumber, 'eq')
                    ->addFilter('website_id', $this->storeManager->getStore()->getWebsiteId(), 'eq')
                    ->create();
            $customersList = $this->customerRepository->getList($searchCriteria)->getItems();
            if ($customersList) {
                foreach ($customersList as $customer) {
                    $existingCustomer = $customer;
                }
            }
        } catch (\Exception $e) {
            $this->logger->critical('getCustomerByMobileNumber Error message', ['exception' => $e]);
        }

        return $existingCustomer;
    }
}
