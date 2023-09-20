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
        $authenticate = $this->authenticateSourceIp($headersData);
        if ($authenticate) {
            $response = [];
            $xApiKey = $this->_ssoDataHelper->getXApiKey();
            if (isset($headersData['x-apikey']) && $headersData['x-apikey'] != '' && $headersData['x-apikey'] == $xApiKey) {
                $requestBody = $this->_request->getBodyParams();
                $mobile = '';
                if (isset($requestBody['msisdn']) && $requestBody['msisdn'] != '') {
                    $mobile = @mb_substr($requestBody['msisdn'], -10);
                } else {
                    throw new \Magento\Framework\Webapi\Exception(
                        __('Specified request cannot be processed.'),
                        0,
                        \Magento\Framework\Webapi\Exception::HTTP_BAD_REQUEST
                    );
                }
        
                $generatedToken = $this->_ssoDataHelper->generateTokenAndMakeAutoLogin($mobile);
                if ($generatedToken == '') {
                    throw new \Magento\Framework\Webapi\Exception(
                        __('Specified request cannot be processed.'),
                        0,
                        \Magento\Framework\Webapi\Exception::HTTP_UNAUTHORIZED
                    );
                } else {
                    $response['success'] = true;
                    $response['message'] = "Customer login token generated successfully.";
                    $response['autoLoginToken'] = $generatedToken;
                }
                $jsonResponse = json_encode($response);
                return $jsonResponse;
            } else {
                throw new \Magento\Framework\Webapi\Exception(
                    __('Specified request cannot be processed.'),
                    0,
                    \Magento\Framework\Webapi\Exception::HTTP_UNAUTHORIZED
                );
            }
        } else {
            throw new \Magento\Framework\Webapi\Exception(
                __('Specified request cannot be processed.'),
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
        if (isset($headersData['x-forwarded-ip']) && $headersData['x-forwarded-ip'] != '') {
            $sourceIp = $this->_ssoDataHelper->getWhitelistedIPs();
            foreach($sourceIp as $ip) {
                if ($headersData['x-forwarded-ip'] == $ip) {
                    $authenticate = true;
                }
            }
        } else {
            return $authenticate;
        }
        return $authenticate;
    }
}
