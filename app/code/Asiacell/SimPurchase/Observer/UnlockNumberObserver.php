<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\SimPurchase\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\App\Action\Context;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\HTTP\Client\Curl;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\App\RequestInterface;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Catalog\Model\CategoryFactory;

class UnlockNumberObserver implements ObserverInterface
{
    /**
     * @var PsrLoggerInterface
     */
    private $logger;
    
    /**
     * @var ManagerInterface
     */
    protected $messageManager;

    /**
     * @var Curl
     */
    private $_curlClient;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseHelperData;

    /**
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var CategoryFactory
     */
    protected $_categoryFactory;

    /**
     * @param Context $context
     * @param PsrLoggerInterface $logger
     * @param ManagerInterface $messageManager
     * @param Curl $curlClient
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     * @param RequestInterface $request
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     */
    public function __construct(
        Context $context,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        Curl $curlClient,
        GeneralConfig $generalConfigHelper,
        Json $json,
        SimPurchaseData $simPurchaseHelperData,
        RequestInterface $request,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        CategoryFactory $categoryFactory
    ) {
        $this->logger = $logger;
        $this->messageManager = $messageManager;
        $this->_curlClient = $curlClient;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_request = $request;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_categoryFactory = $categoryFactory;
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && array_key_exists('config_product_id', $data)
            && array_key_exists('selected_number', $data)
            && array_key_exists('selected_number_price', $data)
            && isset($data['config_product_id'])
            && trim($data['config_product_id']['value']) !== '' 
            && isset($data['selected_number'])
            && trim($data['selected_number']['value']) !== ''
            && isset($data['selected_number_price'])
            && trim($data['selected_number_price']['value']) !== ''
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/UnlockNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('UnLock Number');
        $this->logger->debug('UnLock Number');

        $quoteItem = $observer->getQuoteItem();
        if ($quoteItem){
            $categoryIds = $quoteItem->getProduct()->getCategoryIds();
            $simPurchaseCatId = $this->_simPurchaseHelperData->getSPCatId();
            $category = $this->_categoryFactory->create()->load($simPurchaseCatId);
            $subCategories = $category->getChildrenCategories();
            
            if (count($subCategories) > 0) {
                $subCategorieIds = [];
                foreach ($subCategories as $subCategorie) {
                    $subCategorieIds[] = $subCategorie->getId();
                }
                $matchValue = array_intersect($subCategorieIds, $categoryIds);
                $logger->info('Match Category Ids');
                $logger->info(print_r($matchValue, true));

                if (!empty($matchValue)) {
                    $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                    $options = $optionCollection->getOptionsByItem($quoteItem);
                    $additionalOptions = [];
                    foreach ($options as $option) {
                        if ($option->getCode() === 'additional_options') {
                            $additionalOptions = $this->_json->unserialize($option->getValue());
                        }
                    }
                    $logger->info('additionalOptions');
                    $logger->info(print_r($additionalOptions, true));
                    if (!empty($additionalOptions)) {
                        $validatePostData = $this->validatePostData($additionalOptions);
                        if ($validatePostData) {
                            try {
                                $requestData = [];
                                $responseData = [];
                                
                                $token = $this->_generalConfigHelper->getGeneratedToken();
                                $authToken = "Bearer ".$token;
                                $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                                $hostURL = $this->_generalConfigHelper->getHostURL();
                                $lockUnlockAPI = $this->_simPurchaseHelperData->getNumberLockUnlockApiUrl();
                                $numberLockUnlockAPI = $hostURL.$lockUnlockAPI;
            
                                $requestData['msisdn'] = $this->_simPurchaseHelperData->getCustomerNumber();
                                $requestData['channelid'] = $this->_simPurchaseHelperData->getNumberLockUnlockChannelId();
                                $requestData['action'] = $this->_simPurchaseHelperData->getNumberUnLockAction();
            
                                $requestExtraData['VANITY_MSISDN'] = $additionalOptions['selected_number']['value'];
                                $requestExtraData['REASON'] = 'The payment is declined';
                                $requestData['extra_data'] = $this->_json->serialize($requestExtraData);
                                $requestDataJson = $this->_json->serialize($requestData);
                                $logger->info('Request Data Json');
                                $logger->info(print_r($requestDataJson, true));
            
                                $headers = [
                                    'Authorization: '.$authToken,
                                    'x-apikey: '.$merchantApiKey,
                                    'Content-Type: application/json; charset=utf-8',
                                    'Content-Length: '.strlen($requestDataJson)
                                ];
                                
                                /* $this->_curlClient->setOption(CURLOPT_RETURNTRANSFER, 1);
                                $this->_curlClient->setOption(CURLOPT_ENCODING, "");
                                $this->_curlClient->setOption(CURLOPT_MAXREDIRS, 10);
                                $this->_curlClient->setOption(CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
                                $this->_curlClient->setTimeout(1);
                                $this->_curlClient->setHeaders($headers);
                                $this->_curlClient->post($numberLockUnlockAPI, $requestDataJson);
                                $response = $this->_curlClient->getBody();
                                $logger->info('Response Data Json');
                                $logger->info(print_r($response, true)); */

                                $curl = curl_init();
                                curl_setopt_array($curl, array(
                                    CURLOPT_URL => $numberLockUnlockAPI,
                                    CURLOPT_RETURNTRANSFER => true,
                                    CURLOPT_ENCODING => "",
                                    CURLOPT_MAXREDIRS => 10,
                                    CURLOPT_TIMEOUT => 1,
                                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                                    CURLOPT_CUSTOMREQUEST => "POST",
                                    CURLOPT_POSTFIELDS => $requestDataJson,
                                    CURLOPT_HTTPHEADER => $headers
                                ));
                                $response = curl_exec($curl);
                                $logger->info('Response Data Json');
                                $logger->info(print_r($response, true));
                                $error = curl_error($curl);
                                $logger->info('Response Data Error');
                                $logger->info(print_r($error, true));
    
                                if ($error) {
                                    return $this;
                                } else {
                                    if ($response) {
                                        $responseDataDecoded = $this->_json->unserialize($response);
                                        $logger->info($responseDataDecoded);
                                        if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                                            $this->messageManager->addSuccessMessage(__("Your selected number (%1) has been removed.", $data['number']));
                                        } else {
                                            $this->messageManager->addErrorMessage(__("Something Went Wrong. Please try again later."));
                                        }
                                    } else {
                                        $this->messageManager->addErrorMessage(__("Something Went Wrong. Please try again later."));
                                    }
                                    return $this;
                                }
                            } catch (\Exception $e) {
                                $this->messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
                                $this->logger->critical('UnLock Number error!');
                                $this->logger->critical($e);
                                $logger->info('UnLock Number error!', ['exception' => $e]);
                                return $this;
                            }
                        }
                    }
                }
            }
        }
    }
}
