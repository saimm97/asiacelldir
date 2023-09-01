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

class UnlockNumberOnOrderCancel implements ObserverInterface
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
     * @param Context $context
     * @param PsrLoggerInterface $logger
     * @param ManagerInterface $messageManager
     * @param GeneralConfig $generalConfigHelper
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     * @param RequestInterface $request
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param CategoryFactory $categoryFactory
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
        CategoryFactory $categoryFactory
    ) {
        $this->_logger = $logger;
        $this->_messageManager = $messageManager;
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
        $this->_logger->debug('UnLock Number');

        $order = $observer->getOrder();
        foreach ($order->getItems() as $quoteItem) {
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
                        /*$optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                        $options = $optionCollection->getOptionsByItem($quoteItem);
                        $additionalOptions = [];
                        foreach ($options as $option) {
                            if ($option->getCode() === 'additional_options') {
                                $additionalOptions = $this->_json->unserialize($option->getValue());
                            }
                        }*/
                        $additionalOptions = $quoteItem->getProductOptionByCode('additional_options');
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

                                    $vanityMsisdn = '964'.$additionalOptions['selected_number']['value'];
                                    $requestData = '{
                                        "msisdn": "'.$this->_generalConfigHelper->getCustomerNumber().'",
                                        "action": "'.$this->_simPurchaseHelperData->getNumberUnLockAction().'",
                                        "extra_data": {"VANITY_MSISDN":"'.$vanityMsisdn.'", "REASON":"The payment is declined"},
                                        "channelid": "'.$this->_simPurchaseHelperData->getNumberLockUnlockChannelId().'"
                                    }';
                                    $requestDataJson = trim($requestData);
                                    $logger->info('Request Data Json');
                                    $logger->info(print_r($requestDataJson, true));
                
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
                                    $logger->info('Response Data Json');
                                    $logger->info(print_r($response, true));
                                    $error = curl_error($curl);
                                    $logger->info('Response Data Error');
                                    $logger->info(print_r($error, true));
        
                                    if ($error) {
                                        $this->_messageManager->addErrorMessage(__($error));
                                        return $this;
                                    } else {
                                        if ($response) {
                                            $responseDataDecoded = $this->_json->unserialize($response);
                                            $logger->info($responseDataDecoded);
                                            if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc'])) {
                                                if ($responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'Success') {
                                                    $this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked.", $additionalOptions['selected_number']['value']));
                                                } else if ($responseDataDecoded['resultcode'] === 2821) {
                                                    $this->_messageManager->addErrorMessage(__("Your selected number (%1) has been unlocked.", $additionalOptions['selected_number']['value']));
                                                }
                                            }
                                        }
                                        return $this;
                                    }
                                } catch (\Exception $e) {
                                    $this->_messageManager->addErrorMessage(__("%1. Something Went Wrong!. Please try again later.", $e->getMessage()));
                                    $this->_logger->critical('UnLock Number error!');
                                    $this->_logger->critical($e);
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
}
