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
use Magento\Framework\Exception\LocalizedException;
use Asiacell\GeneralConfig\Helper\GeneralConfig;
use Magento\Framework\Serialize\Serializer\Json;
use Asiacell\SimPurchase\Helper\SimPurchaseData;

class NumberReservationObserver implements ObserverInterface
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
     * @param Context $context
     * @param PsrLoggerInterface $logger,
     * @param ManagerInterface $messageManager,
     * @param GeneralConfig $generalConfigHelper,
     * @param Json $json
     * @param SimPurchaseData $simPurchaseHelperData
     */
    public function __construct(
        Context $context,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        GeneralConfig $generalConfigHelper,
        Json $json,
        SimPurchaseData $simPurchaseHelperData
    ) {
        $this->_logger = $logger;
        $this->_messageManager = $messageManager;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_json = $json;
        $this->_simPurchaseHelperData = $simPurchaseHelperData;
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
            && (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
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
        $order = $observer->getOrder();
        try {
            foreach ($order->getItems() as $orderItem) {
                $this->saveLog('AdditionalOptions');
                $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
                $this->saveLog($additionalOptions);
                $validatePostData = $this->validatePostData($additionalOptions);
                if ($validatePostData) {
                    $requestData = [];
                    $responseData = [];
                    $token = $this->_generalConfigHelper->getGeneratedToken();
                    $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
                    $authToken = "Bearer ".$token;
                    $hostURL = $this->_generalConfigHelper->getHostURL();
                    $reservationAPI = $this->_simPurchaseHelperData->getNumberReservationApiUrl();
                    $numberReservationAPI = $hostURL.$reservationAPI;

                    $msisdn = "9647702119995";
                    //$msisdn = $this->_generalConfigHelper->getCustomerNumber();
                    $vanityNumber = '964'.$additionalOptions['selected_number']['value'];
                    $requestDataJson = '{
                        "msisdn": "'.$msisdn.'",
                        "operation_name": "'.$this->_simPurchaseHelperData->getNumberReservationOperationName().'",
                        "product_id": "'.$this->_simPurchaseHelperData->getNumberReservationProductId().'",
                        "channelid": "'.$this->_simPurchaseHelperData->getNumberReservationChannelId().'",
                        "origin_node_type": "'.$this->_simPurchaseHelperData->getNumberReservationOriginNodeType().'",
                        "extra_data": { "sub_product_name": "Silver","vanity_number": "'.$vanityNumber.'","full_paid": 1, "payment_method": 9}
                    }';

                    $this->saveLog("Request Data Json");
                    $this->saveLog($requestDataJson);
    
                    $headers = [
                        'Authorization: '.$authToken,
                        'x-apikey: '.$merchantApiKey,
                        'Content-Type: application/json; charset=utf-8',
                        'Content-Length: '.strlen($requestDataJson)
                    ];

                    $curl = curl_init();
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => $numberReservationAPI,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => "",
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => "POST",
                        CURLOPT_POSTFIELDS => $requestDataJson,
                        CURLOPT_HTTPHEADER => $headers
                    ));
                    $response = curl_exec($curl);
                    $this->saveLog("Response Data Json");
                    $this->saveLog($response);
                    $error = curl_error($curl);
                    $this->saveLog('Response Data Error');
                    $this->saveLog($error);
                    
                    if ($error) {
                        $this->_messageManager->addErrorMessage(__("Something Went Wrong. Your number has not been reserved. Please try after some time."));
                        return $this;
                    } else {
                        if ($response) {
                            $responseDataDecoded = $this->_json->unserialize($response);
                            $this->saveLog("Response Data Decoded");
                            $this->saveLog($responseDataDecoded);
                            if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'successfully') {
                                $this->_messageManager->addSuccessMessage(__("Your number has been reserved suceessfully. Asiacell Team will contact you soon."));
                            } else {
                                $this->_messageManager->addErrorMessage(__("Something Went Wrong. Your number has not been reserved. Please try after some time."));
                            }
                        } else {
                            $this->_messageManager->addErrorMessage(__("Something Went Wrong. Your number has not been reserved. Please try after some time."));
                        }
                        return $this;
                    }
                }
            }
        } catch (\Exception $e) {
            $this->_messageManager->addErrorMessage(__("%1. Asiacell Team will contact you soon", $e->getMessage()));
            $this->_logger->critical('Number Reservation error!');
            $this->_logger->critical($e);
            $this->saveLog("Number Reservation Exception");
            $this->saveLog($e);
            return $this;
        }
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ReservationNumberApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('NumberReservation: => ' . print_r($data, true));
    }
}
