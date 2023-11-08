<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SSOLogin\Model;

use Asiacell\SSOLogin\Api\CustomerLoginTokenInterface;
use Asiacell\SSOLogin\Helper\Data as SSODataHelper;
use Magento\Framework\Webapi\Rest\Request;

class CustomerLoginToken implements CustomerLoginTokenInterface
{
    /**
     * @var SSODataHelper
     */
    protected $_ssoDataHelper;

    /**
     * @var Request
     */
    protected $_request;

    /**
     * @param SSODataHelper $ssoDataHelper,
     * @param Request $request
     */
    public function __construct(
        SSODataHelper $ssoDataHelper,
        Request $request
    ){
        $this->_ssoDataHelper = $ssoDataHelper;
        $this->_request = $request;
    }

    /**
     * @inheritdoc
     */
    public function getToken()
    {
        $headersData = getallheaders();
        $this->saveLog("headersData");
        $this->saveLog($headersData);
        $authenticate = $this->authenticateSourceIp($headersData);
        if ($authenticate) {
            $this->saveLog("authenticate");
            $response = [];
            $xApiKey = $this->_ssoDataHelper->getXApiKey();
            if (isset($headersData['X-Apikey']) && $headersData['X-Apikey'] != '' && $headersData['X-Apikey'] == $xApiKey) {
                $this->saveLog("X-apikey validated");
                $requestBody = $this->_request->getBodyParams();
                $this->saveLog("requestBody");
                $this->saveLog($requestBody);
                $mobile = '';
                if (isset($requestBody['msisdn']) && $requestBody['msisdn'] != '') {
                    if (@strlen($requestBody['msisdn']) >= 10 && @strlen($requestBody['msisdn']) <= 13) {
                        $mobile = @mb_substr($requestBody['msisdn'], -10);
                        $checkZero = @mb_substr($mobile, 0, 1);
                        if ($checkZero == '0') {
                            throw new \Magento\Framework\Webapi\Exception(
                                __('Zero(0) is not allowed at starting of the number. Please remove zero(0) and enter valid iraqy number.'),
                                0,
                                \Magento\Framework\Webapi\Exception::HTTP_BAD_REQUEST
                            );
                        }
                    } else {
                        throw new \Magento\Framework\Webapi\Exception(
                            __('Specified msisdn number should be either 10 or 13(including country code 964) digit.'),
                            0,
                            \Magento\Framework\Webapi\Exception::HTTP_BAD_REQUEST
                        );
                    }
                } else {
                    throw new \Magento\Framework\Webapi\Exception(
                        __('Specified request cannot be processed. Msisdn number is missing.'),
                        0,
                        \Magento\Framework\Webapi\Exception::HTTP_BAD_REQUEST
                    );
                }
        
                $this->saveLog("All authentication condition has been passed");
                $generatedToken = $this->_ssoDataHelper->generateTokenAndMakeAutoLogin($mobile);
                if ($generatedToken == '') {
                    $this->saveLog("Generated token is null");
                    $this->saveLog($generatedToken);
                    throw new \Magento\Framework\Webapi\Exception(
                        __('Specified request cannot be processed. Authentication Failed.'),
                        0,
                        \Magento\Framework\Webapi\Exception::HTTP_UNAUTHORIZED
                    );
                } else {
                    $response['success'] = true;
                    $response['message'] = "Customer login token generated successfully.";
                    $response['autoLoginToken'] = $generatedToken;
                }
                $this->saveLog("Response");
                $this->saveLog($response);
                $jsonResponse = json_encode($response);
                return $jsonResponse;
            } else {
                $this->saveLog("X-apikey not validated");
                throw new \Magento\Framework\Webapi\Exception(
                    __('Specified request cannot be processed. Authentication Failed.'),
                    0,
                    \Magento\Framework\Webapi\Exception::HTTP_UNAUTHORIZED
                );
            }
        } else {
            $this->saveLog("Not authenticate");
            throw new \Magento\Framework\Webapi\Exception(
                __('Specified request cannot be processed. Authentication Failed.'),
                0,
                \Magento\Framework\Webapi\Exception::HTTP_UNAUTHORIZED
            );
        }
    }

    /**
     * Authenticate Source IP
     */
    public function authenticateSourceIp($headersData)
    {
        $authenticate = false;
        if (isset($headersData['X-Forwarded-For']) && $headersData['X-Forwarded-For'] != '') {
            $sourceIp = $this->_ssoDataHelper->getWhitelistedIPs();
            $this->saveLog("sourceIp");
            $this->saveLog($sourceIp);
            $ipList = str_replace(' ', '', $headersData['X-Forwarded-For']);
            $xForwardedForIps = (explode(",", $ipList));
            foreach ($xForwardedForIps as $key => $value) {
                if ($value == '127.0.0.1') {
                    unset($xForwardedForIps[$key]);
                }
            }
            $this->saveLog($xForwardedForIps);
            foreach($sourceIp as $key => $ip) {
                if (in_array($ip, $xForwardedForIps)) {
                    $authenticate = true;
                }
                /* if ($headersData['x-forwarded-ip'] == $ip) {
                    $authenticate = true;
                } */
            }
        } else {
            return $authenticate;
        }
        return $authenticate;
    }

    /**
     * Print Log
     * 
     * @return void|null
     */
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SSOLoginMobile.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
}
