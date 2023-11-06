<?php
namespace Asiacell\Order\Helper;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Asiacell\GeneralConfig\Helper\GeneralConfig;

class Data extends AbstractHelper
{
   const XML_Order_PATH = 'order/order_sms_settings/order';
   const XML_Ordership_PATH = 'order/order_sms_settings/ship';
   const XML_Orderdelivery_PATH = 'order/order_sms_settings/deliver';
   const SMS_API_URL = 'sms_settings/sms_settings/api_url';
   const SENDER_NAME = 'otp/smsapisettings/sender_name';
   public function __construct(
      \Psr\Log\LoggerInterface $logger,
      GeneralConfig $generalConfigHelper,
      \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
      \Magento\Store\Model\StoreManagerInterface $storeManager
    ) { 
        $this->storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;
        $this->logger = $logger;
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
    }

   public function getOrderSms()
    {
        return $this->scopeConfig->getValue(self::XML_Order_PATH,ScopeInterface::SCOPE_STORE);
    }
   public function getOrderShip()
    {
        return $this->scopeConfig->getValue(self::XML_Ordership_PATH,ScopeInterface::SCOPE_STORE);
    }
   public function getOrderDelivery()
    {
        return $this->scopeConfig->getValue(self::XML_Orderdelivery_PATH,ScopeInterface::SCOPE_STORE);
    }
    public function getOrderSmsStore($storeid)
    {
      return $this->scopeConfig->getValue("order/order_sms_settings/order",\Magento\Store\Model\ScopeInterface::SCOPE_STORE,$storeid);
    }
    public function getOrderShipStore($storeid)
    {
      return $this->scopeConfig->getValue("order/order_sms_settings/ship",\Magento\Store\Model\ScopeInterface::SCOPE_STORE,$storeid);
    }
    public function getOrderDeliveryStore($storeid)
    {
      return $this->scopeConfig->getValue("order/order_sms_settings/deliver",\Magento\Store\Model\ScopeInterface::SCOPE_STORE,$storeid);
    }
    public function getsmsApiUrl()
    {
       return $this->scopeConfig->getValue(self::SMS_API_URL, $this->storeScope);
    }
    public function getsenderName()
    {
       return $this->scopeConfig->getValue(self::SENDER_NAME, $this->storeScope);
    }
    public function getLanguageNumber($storeId)
    {
        $storeData=$this->storeManager->getStore($storeId);
       $language=$storeData->getCode();
       switch ($language) {
       case 'default':
           $languageNumber=3;
           break;

       case 'ar':
           $languageNumber=1;
           break;

       case 'ku':
           $languageNumber=2;
           break;
   }
   return $languageNumber;
    }
    /**
     * Send notification message
     *
     * @param string $reciver
     * @param string $message
     * @return void
     */
    public function sendOrderMessage($reciver, $message, $language)
    { 
      $this->saveLog($reciver);
      $this->saveLog($message);
      $this->saveLog($language);
      try {
       $sms_api_url = $this->getsmsApiUrl();
       $sender_name = $this->getsenderName();
      
      if ($reciver) {
        if(strpos($reciver, '964') === false){
          $reciver = '964'.$reciver;
        }
         $api_request = '{ 
                "msisdn": "'.str_replace("+", "", $reciver).'",
                "senderid": "'.$sender_name.'", 
                "languageid": "'.$language.'",
                "comment": "ihorizone-service",
                "messagerequest": "'.$message.'",
                "channel": "'.$sender_name.'",
                "messageid": -1 
              }';
      }
      $this->saveLog("Order SMS API Request Data");
      $this->saveLog($api_request); //print_r($api_request); //exit();
      $response = $this->_generalConfigHelper->callAPIRequest($sms_api_url, $api_request);
      $this->saveLog("Order SMS API Response Data");
      $this->saveLog($response);
      if ($response) {
      $responseDataDecoded = (array)json_decode($response);
      //echo "<pre>"; print_r($response); print_r($responseDataDecoded); exit();
      if (!empty($responseDataDecoded)) {
        if ( isset($responseDataDecoded['status']) && $responseDataDecoded['status'] == 'Error') {
           return $result = ['error_msg' => 'SMS Api Error','error' => true, 'success' => false, 'message' => $responseDataDecoded['resultdesc']];
        }   
      $result = (array)$responseDataDecoded['Result'];
      if (isset($responseDataDecoded['resultcode']) && isset($responseDataDecoded['resultdesc']) && $responseDataDecoded['resultcode'] === 0 && $responseDataDecoded['resultdesc'] === 'SUCCEED') {
              //$respond = (array)$result['respond'];
              $result = ['error_msg' => false,'error' => false, 'success' => true, 'message' => $result['description']];
          } else {
              $result = ['error_msg' => 'SMS Api Error','error' => true, 'success' => false, 'message' => $result['description']];
          }
        }else{  $result = ['error_msg' => 'SMS Api Error','error' => true, 'success' => false, 'message' => 'SMS Api Error']; }
      } else {
          $result = ['error_msg' => 'SMS Api Error','error' => true, 'success' => false, 'message' => 'SMS Api Error'];
      }

      } catch (Exception $e) {
         $this->logger->info($e->getMessage());
         
         $result = ['error_msg' => $e->getMessage(),'error' => true, 'success' => false, 'message' => $e->getMessage(), 'response' => ''];
      }
      return $result;
    }
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OrderSMSAPI.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Order SMS Request data => ' . print_r($data, true));
    }
}