<?php
/**
 * @category   Asiacell
 * @package    Asiacell_GeneralConfig
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\GeneralConfig\Cron;

class GenerateToken
{
    /**
     * @var \Asiacell\GeneralConfig\Helper\GeneralConfig
     */
    private $_generalConfigHelper;

    /**
     * @var \Magento\Framework\Math\Random
     */
    protected $_mathRandom;

    /**
     * @param \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper
     */
    public function __construct(
        \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper,
        \Magento\Framework\Math\Random $mathRandom
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_mathRandom = $mathRandom;
    }

    /**
     * Generate Token every 15 minute
     *
     * @return void
     */
    public function execute()
    {
        $hostURL = $this->_generalConfigHelper->getHostURL();
        $merchantApiKey = $this->_generalConfigHelper->getMerchantApiKey();
        $generateTokenUrl = $hostURL."/v1/apigee/generatetoken";
        $curlAuthToken = curl_init();
        $userId = $this->_generalConfigHelper->getMerchantApiKey();
        $authorizationToken = 'Basic '.base64_encode($userId.":".$merchantApiKey);
        $baseKey = 'Basic '.$this->_generalConfigHelper->getBase64Key();
        $this->saveLog("baseKey");
        $this->saveLog($baseKey);
        curl_setopt_array($curlAuthToken, array(
            CURLOPT_URL => $generateTokenUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => array(
                'Authorization: '.$baseKey,
                'Content-Type: application/json; charset=utf-8',
                'x-apikey: '.$merchantApiKey
            )
        ));
        $curlAuthTokenresponse = curl_exec($curlAuthToken);
        $this->saveLog('Success');
        $this->saveLog($curlAuthTokenresponse);
        $curlAuthTokenErr = curl_error($curlAuthToken);
        $this->saveLog('Error');
        $this->saveLog($curlAuthTokenErr);
        curl_close($curlAuthToken);
        
        $generatedRandomString = '';
        if ($curlAuthTokenErr) {
            $this->saveLog($curlAuthTokenErr);
            $generatedRandomString = $this->_mathRandom->getRandomString(40, null);
        } else {
            $authTokenResponse = json_decode($curlAuthTokenresponse);
            $this->saveLog($authTokenResponse);
            if ($authTokenResponse->status === 'Verified' && $authTokenResponse->accessToken !== '') {
                $generatedRandomString = $authTokenResponse->accessToken;
            } else {
                $this->saveLog(array('else error'));
                $generatedRandomString = $this->_mathRandom->getRandomString(40, null);
            }
        }

        $this->setGeneratedToken($generatedRandomString);
    }

    /**
     * Set generated token at required path of system configuration
     * 
     * @return void
     */
    public function setGeneratedToken($token) {
        $this->saveLog(array("token_before_save" => $token));
        $this->_generalConfigHelper->setDataToSystemConfiguration($token);
    }
    
    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/generateToken.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Exception');
        $logger->info('Token Authentication Data => ' . print_r($data, true));
    }
}
