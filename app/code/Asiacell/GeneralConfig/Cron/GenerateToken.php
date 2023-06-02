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
     * @var \Magento\Framework\Serialize\Serializer\Json
     */
    protected $_json;

    /**
     * @var \Magento\Framework\Math\Random
     */
    protected $_mathRandom;

    /**
     * @param \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper
     */
    public function __construct(
        \Asiacell\GeneralConfig\Helper\GeneralConfig $generalConfigHelper,
        \Magento\Framework\Serialize\Serializer\Json $josn,
        \Magento\Framework\Math\Random $mathRandom
    ) {
        $this->_generalConfigHelper = $generalConfigHelper;
        $this->_mathRandom = $mathRandom;
        $this->_json = $josn;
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
        $generateTokenUrl = "https://".$hostURL."/v1/apigee/generatetoken";
        $curlAuthToken = curl_init();
        curl_setopt_array($curlAuthToken, array(
            CURLOPT_URL => $generateTokenUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => array(
                'Authorization: Basic VjlkQXRBdFJFWHlXNXZ5NjN6OTY3ZUNPb3FpVDZvT0c6ZTJVRVV1RDJpcFdUVm5kdQ==',
                'Content-Type: application/json; charset=utf-8',
                'x-apikey: '.$merchantApiKey
            )
        ));
        $curlAuthTokenresponse = curl_exec($curlAuthToken);
        $curlAuthTokenErr = curl_error($curlAuthToken);
        curl_close($curlAuthToken);
        
        $generatedRandomString = '';
        if ($curlAuthTokenErr) {
            $this->saveLog($curlAuthTokenErr);
            $generatedRandomString = $this->_mathRandom->getRandomString(40, null);
        } else {
            $authTokenResponse = $_json->unserialize($curlAuthTokenresponse);
            if (isset($authTokenResponse) && !empty($authTokenResponse)) {
                if ($authTokenResponse['status'] == 'Error') {
                    $error['resultCode'] = $authTokenResponse['resultCode'];
                    $error['resultDesc'] = $authTokenResponse['resultDesc'];
                    $this->saveLog($error);
                    $generatedRandomString = $this->_mathRandom->getRandomString(40, null);
                } else if ($authTokenResponse['status'] == 'Verified') {
                    $this->saveLog($authTokenResponse);
                    $generatedRandomString = $authTokenResponse['accessToken'];
                } else {
                    $this->saveLog(array('error'));
                    $generatedRandomString = $this->_mathRandom->getRandomString(40, null);
                }
            } else {
                $this->saveLog(array('error'));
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
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/generateToken.log');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Token Authentication Data => ' . print_r($data, true));
    }
}
