<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\SimPurchase\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\App\Action\Context;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Message\ManagerInterface;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\App\RequestInterface;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Quote\Model\QuoteFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;

class UnlockNumberObserver implements ObserverInterface
{
    /**
     * @var PsrLoggerInterface
     */
    private $_logger;
    
    /**
     * @var ManagerInterface
     */
    protected $_messageManager;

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
     * @var QuoteFactory
     */
    protected $_quoteFactory;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @param Context $context
     * @param PsrLoggerInterface $logger
     * @param ManagerInterface $messageManager
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     * @param RequestInterface $request
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param CategoryFactory $categoryFactory
     * @param QuoteFactory $quoteFactory
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     */
    public function __construct(
        Context $context,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        GeneralConfig $generalConfigHelper,
        Json $json,
        SimPurchaseData $simPurchaseHelperData,
        RequestInterface $request,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        CategoryFactory $categoryFactory,
        QuoteFactory $quoteFactory,
        CustomerRepositoryInterface $customerRepositoryInterface
    ) {
        $this->_logger = $logger;
        $this->_messageManager = $messageManager;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
        $this->_request = $request;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_categoryFactory = $categoryFactory;
        $this->_quoteFactory = $quoteFactory;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) !== '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) !== '')
            && (
                (isset($data['selected_number_price']) && trim($data['selected_number_price']['value']) !== '')
                || (isset($data['sim_type']) && trim($data['sim_type']['value']) !== '')
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
            )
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
                $this->saveLog('Match Category Ids');
                $this->saveLog($matchValue);

                if (!empty($matchValue)) {
                    $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                    $options = $optionCollection->getOptionsByItem($quoteItem);
                    $additionalOptions = [];
                    foreach ($options as $option) {
                        if ($option->getCode() == 'additional_options') {
                            $additionalOptions = $this->_json->unserialize($option->getValue());
                        }
                    }
                    $this->saveLog('additionalOptions');
                    $this->saveLog($additionalOptions);
                    if (!empty($additionalOptions)) {
                        $validatePostData = $this->validatePostData($additionalOptions);
                        if ($validatePostData) {
                            try {
                                $requestData = [];
                                $responseData = [];
                                $quoteId = $quoteItem->getQuoteId();
                                
                                $token = $this->_generalConfigHelper->getGeneratedToken();
                                $authToken = "Bearer ".$token;
                                $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                                $hostURL = $this->_generalConfigHelper->getHostURL();
                                $lockUnlockAPI = $this->_simPurchaseHelperData->getNumberLockUnlockApiUrl();
                                $numberLockUnlockAPI = $hostURL.$lockUnlockAPI;

                                $vanityMsisdn = '964'.$additionalOptions['selected_number']['value'];
                                $requestData = '{
                                    "msisdn": "'.$this->getCustomerNumber($quoteId).'",
                                    "action": "'.$this->_simPurchaseHelperData->getNumberUnLockAction().'",
                                    "extra_data": {"VANITY_MSISDN":"'.$vanityMsisdn.'", "REASON":"Number has been removed from the cart either by customer or cron"},
                                    "channelid": "'.$this->_simPurchaseHelperData->getNumberLockUnlockChannelId().'"
                                }';
                                $requestDataJson = trim($requestData);
                                $this->saveLog('Request Data Json');
                                $this->saveLog($requestDataJson);
            
                                $headers = [
                                    'Authorization: '.$authToken,
                                    'x-apikey: '.$merchantApiKey,
                                    'Content-Type: application/json; charset=utf-8',
                                    'Content-Length: '.strlen($requestDataJson)
                                ];

                                $curl = curl_init();
                                curl_setopt_array($curl, array(
                                    CURLOPT_URL => $numberLockUnlockAPI,
                                    CURLOPT_RETURNTRANSFER => true,
                                    CURLOPT_ENCODING => "",
                                    CURLOPT_MAXREDIRS => 10,
                                    CURLOPT_TIMEOUT => 30,
                                    CURLOPT_FOLLOWLOCATION => true,
                                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                                    CURLOPT_CUSTOMREQUEST => "POST",
                                    CURLOPT_POSTFIELDS => $requestDataJson,
                                    CURLOPT_HTTPHEADER => $headers
                                ));
                                $response = curl_exec($curl);
                                $this->saveLog('Response Data Json');
                                $this->saveLog($response);
                                $error = curl_error($curl);
                                $this->saveLog('Response Data Error');
                                $this->saveLog($error);
    
                                if ($error) {
                                    $this->_messageManager->addErrorMessage(__($error));
                                    return $this;
                                } else {
                                    if ($response) {
                                        $responseDataDecoded = $this->_json->unserialize($response);
                                        $this->saveLog("Response Data Decoded");
                                        $this->saveLog($responseDataDecoded);
                                        if (isset($responseDataDecoded['resultcode'])) {
                                            if ($responseDataDecoded['resultcode'] == '0') {
                                                //$this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked and removed from the cart.", $additionalOptions['selected_number']['value']));
                                            } else if ($responseDataDecoded['resultcode'] == '2821') {
                                                //$this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked and removed from the cart.", $additionalOptions['selected_number']['value']));
                                            }
                                        }
                                    }
                                    return $this;
                                }
                            } catch (\Exception $e) {
                                $this->_messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
                                $this->_logger->critical('UnLock Number error!');
                                $this->_logger->critical($e);
                                $this->saveLog('UnLock Number Exception');
                                $this->saveLog($e);
                                return $this;
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Get customer number based on quote
     */
    public function getCustomerNumber($quoteId)
    {
        $quoteCollection = $this->_quoteFactory->create()->getCollection()
            ->addFieldToFilter('entity_id', ["in" => [$quoteId]])
            ->addFieldToSelect('customer_id');
         
        $msisdn = '9647701180504';
        if (count($quoteCollection) > 0) {
            $customerId = '';
            foreach ($quoteCollection as $quote) {
                $customerId = $quote->getCustomerId();
            }

            if ($customerId != '') {
                $customerData = $this->_customerRepositoryInterface->getById($order->getCustomerId());
                $this->saveLog("customerData");
                $customerCountryCode = '';
                if ($customerData->getCustomAttribute('country_code')) {
                    $customerCountryCode = $customerData->getCustomAttribute('country_code')->getValue();
                }
                if ($customerData->getCustomAttribute('mobile_number')) {
                    $msisdn = $customerData->getCustomAttribute('mobile_number')->getValue();
                }
                if ($customerCountryCode == '' || $customerCountryCode != '964') {
                    $customerCountryCode = '964';
                }
                if (@strlen($msisdn) == 10) {
                    $msisdn = $customerCountryCode.$msisdn;
                }
            }
        }

        $this->saveLog("customer msisdn number");
        $this->saveLog($msisdn);

        return $msisdn;
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/UnlockNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Unlock Number => ' . print_r($data, true));
    }
}
