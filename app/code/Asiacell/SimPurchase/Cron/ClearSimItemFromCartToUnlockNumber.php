<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Cron;

use Magento\Quote\Model\QuoteRepository;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartItemRepositoryInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\App\ResourceConnection;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Customer\Api\CustomerRepositoryInterface;

/**
 * Clear Sim Item Class
 */
class ClearSimItemFromCartToUnlockNumber
{
    /**
     * @var QuoteRepository
     */
    protected $_quoteRepository;

    /**
     * @var CollectionFactory
     */
    protected $_quoteCollectionFactory;

    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var CartItemRepositoryInterface
     */
    protected $_cartItemRepository;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseData;

    /**
     * @var ResourceConnection
     */
    protected $_resourceConnection;

    /**
     * @var GeneralConfig
     */
    protected $_generalConfigHelper;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @param QuoteRepository $quoteRepository
     * @param CollectionFactory $quoteCollectionFactory
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param Json $json
     * @param CartItemRepositoryInterface $cartItemRepository
     * @param DateTime $date
     * @param TimezoneInterface $timezoneInterface
     * @param SimPurchaseData $simPurchaseData
     * @param ResourceConnection $resourceConnection
     * @param GeneralConfig $generalConfigHelper
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     */
    public function __construct(
        QuoteRepository $quoteRepository,
        CollectionFactory $quoteCollectionFactory,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        Json $json,
        CartItemRepositoryInterface $cartItemRepository,
        DateTime $date,
        TimezoneInterface $timezoneInterface,
        SimPurchaseData $simPurchaseData,
        ResourceConnection $resourceConnection,
        GeneralConfig $generalConfigHelper,
        CustomerRepositoryInterface $customerRepositoryInterface
    ) {
        $this->_quoteRepository = $quoteRepository;
        $this->_quoteCollectionFactory = $quoteCollectionFactory;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_json = $json;
        $this->_cartItemRepository = $cartItemRepository;
        $this->_date = $date;
        $this->_timezoneInterface = $timezoneInterface;
        $this->_simPurchaseData = $simPurchaseData;
        $this->_resourceConnection = $resourceConnection;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
    }

    /**
     * Clear Cart On Every 2 Hours to UnLock Number
     *
     * @return void
     */
    public function execute()
    {
        $timeAllocation = $this->_simPurchaseData->getNumberUnlockTimeAllocation();
        $timeAllocation += 180;
        $formatedTimeAllocation = " -".$timeAllocation." minutes";        
        $date = $this->_timezoneInterface->date()->format('Y-m-d H:i:s'); // current date
        $fromDateTime = $this->_date->date('Y-m-d H:i:s', strtotime($date.$formatedTimeAllocation)); //before 2 hours
        $this->saveLog('fromDateTime');
        $this->saveLog($fromDateTime);

        try {
            $connection = $this->_resourceConnection->getConnection();
            $quoteTable = $connection->getTableName('quote');
            $quoteItemTable = $connection->getTableName('quote_item');
            $simProductIds = $this->_simPurchaseData->getSimProductIds();
            $selectQuery = "SELECT quote.entity_id, quote.items_count, quote.items_qty, quote.customer_id, quote_item.item_id, quote_item.qty FROM ".$quoteTable." AS quote LEFT JOIN ".$quoteItemTable." AS quote_item ON quote.entity_id = quote_item.quote_id WHERE quote.is_active=1 AND quote.updated_at<='".$fromDateTime."' AND quote_item.product_id IN(".$simProductIds.")";
            //$this->saveLog($selectQuery);
            $itemCollection = $connection->fetchAll($selectQuery);
            $this->saveLog("Quote Collection Count");
            //$this->saveLog($itemCollection);
            $this->saveLog(count($itemCollection));
    
            if (count($itemCollection) > 0) {
                foreach ($itemCollection as $item) {
                    $quoteItems = $this->_cartItemRepository->getList($item['entity_id']);
                    foreach ($quoteItems as $quoteItem) {
                        $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                        if ($optionCollection->getSize() > 0){
                            $this->saveLog('optionCollection passed');
                            $options = $optionCollection->getOptionsByItem($quoteItem);
                            if ($options) {
                                $additionalOptions = [];
                                foreach ($options as $option) {
                                    if ($option->getCode() === 'additional_options') {
                                        $additionalOptions = $this->_json->unserialize($option->getValue());
                                    }
                                }
                                $this->saveLog('option foreach passed');
                                if (count($additionalOptions) > 0) {
                                    if (isset($additionalOptions['selected_number']['value'])) {
                                            
                                        $requestData = [];
                                        $responseData = [];

                                        $token = $this->_generalConfigHelper->getGeneratedToken();
                                        $authToken = "Bearer ".$token;
                                        $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                                        $hostURL = $this->_generalConfigHelper->getHostURL();
                                        $lockUnlockAPI = $this->_simPurchaseData->getNumberLockUnlockApiUrl();
                                        $numberLockUnlockAPI = $hostURL.$lockUnlockAPI;

                                        $vanityMsisdn = '964'.$additionalOptions['selected_number']['value'];
                                        $requestData = '{
                                            "msisdn": "'.$this->getCustomerNumber($item['customer_id']).'",
                                            "action": "'.$this->_simPurchaseData->getNumberUnLockAction().'",
                                            "extra_data": {"VANITY_MSISDN":"'.$vanityMsisdn.'", "REASON":"Number has been removed from the cart either by customer or cron"},
                                            "channelid": "'.$this->_simPurchaseData->getNumberLockUnlockChannelId().'"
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
                                            //$this->_messageManager->addErrorMessage(__($error));
                                            return $this;
                                        } else {
                                            if ($response) {
                                                $responseDataDecoded = $this->_json->unserialize($response);
                                                //$this->saveLog("Response Data Decoded");
                                                //$this->saveLog($responseDataDecoded);
                                                if (isset($responseDataDecoded['resultcode'])) {
                                                    if ($responseDataDecoded['resultcode'] == '0') {
                                                        $deleteQuery = "DELETE FROM quote_item WHERE item_id=".$quoteItem->getItemId()." AND quote_id=".$item['entity_id'];
                                                        $connection->query($deleteQuery);
                                                        if ($item['items_count'] == '1') {
                                                            $deleteQuery = "DELETE FROM quote WHERE entity_id=".$item['entity_id'];
                                                            $connection->query($deleteQuery);
                                                        } else {
                                                            $itemsCount = $item['items_count'] - 1;
                                                            //$this->saveLog("itemsCount");
                                                            //$this->saveLog($itemsCount);
                                                            $itemsQty = $item['items_qty'];
                                                            //$this->saveLog("itemQty");
                                                            //$this->saveLog($itemsQty);
                                                            $itemsQty = ((int)$itemsQty)-1;
                                                            //$this->saveLog($itemsQty);
                                                            $updateQuery = "UPDATE quote SET items_count=".$itemsCount.", items_qty=".$itemsQty." WHERE entity_id=".$item['entity_id'];
                                                            //$this->saveLog($updateQuery);
                                                            $connection->query($updateQuery);
                                                        }
                                                        //$this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked and removed from the cart.", $additionalOptions['selected_number']['value']));
                                                    } else if ($responseDataDecoded['resultcode'] == '2821') {
                                                        //$this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked and removed from the cart.", $additionalOptions['selected_number']['value']));
                                                    }
                                                }
                                            }
                                            return $this;
                                        }

                                    }
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Exceptio $e) {
            $this->saveLog("Exception");
            $this->saveLog($e);
            return $this;
        }       


        /*$quoteCollection = $this->_quoteCollectionFactory->create();
        $quoteCollection->addFieldToFilter('is_active', true);
        //$quoteCollection->addFieldToFilter('is_unlock', false);
        $quoteCollection->addFieldToFilter('updated_at', ['lteq' => $fromDateTime]);
 
        if($quoteCollection->getSize() > 0) {
            foreach ($quoteCollection as $quote) {
                if ($quote->getIsActive()) {
                    $quoteFullObject = $this->_quoteRepository->get($quote->getId());
                    $quoteItems = $quoteFullObject->getAllVisibleItems();
                    if (!is_null($quoteItems)) {
                        foreach ($quoteItems as $quoteItem) {
                            $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                            if($optionCollection->getSize() > 0){
                                $this->saveLog('optionCollection passed');
                                $options = $optionCollection->getOptionsByItem($quoteItem);
                                if ($options) {
                                    $additionalOptions = [];
                                    foreach ($options as $option) {
                                        if ($option->getCode() === 'additional_options') {
                                            $additionalOptions = $this->_json->unserialize($option->getValue());
                                        }
                                    }
                                    $this->saveLog('option foreach passed');
                                    if (count($additionalOptions) > 0) {
                                        $validatePostData = $this->validatePostData($additionalOptions);
                                        if ($validatePostData) {
                                            $this->saveLog('additionalOptions');
                                            $this->saveLog($additionalOptions, true);
                                            $this->saveLog('Quote Id');
                                            $this->saveLog($quote->getId(), true);
                                            $this->saveLog('Quote Item Id');
                                            $this->saveLog($quoteItem->getItemId(), true);
                                            try {
                                                $this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                                            } catch (\Exception $e) {
                                                $this->saveLog($e->getMessage());
                                                $this->saveLog($e);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    $quoteFullObject->setIsUnlock(true);
                    $quoteFullObject->save($quote);
                }
            }
        }*/
    }

    /**
     * Get customer number based on quote
     */
    public function getCustomerNumber($customerId)
    {      
        $msisdn = '9647701180504';
        if ($customerId != '') {
            $customerData = $this->_customerRepositoryInterface->getById($customerId);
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
        $this->saveLog("customer msisdn number");
        $this->saveLog($msisdn);

        return $msisdn;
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
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
            )
        ) {
            $validate = true;
        }
        return $validate;
    }
    
    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/UnlockNumberOnTime.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Unlock Number On Time => ' . print_r($data, true));
    }
}
