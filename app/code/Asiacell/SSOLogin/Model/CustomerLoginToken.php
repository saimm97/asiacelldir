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
        $response = [];
        $requestBody = $this->_request->getBodyParams();
        $mobile = '';
        if (isset($requestBody['msisdn']) && $requestBody['msisdn'] != '') {
            $mobile = $requestBody['msisdn'];
        } else {
            $response['success'] = false;
            $response['message'] = "MSISDN number is required.";
            $jsonResponse = json_encode($response);
            return $jsonResponse;
        }

        $generatedToken = $this->_ssoDataHelper->generateTokenAndMakeAutoLogin($mobile);
        if ($generatedToken == '') {
            $response['success'] = false;
            $response['message'] = "Something went wrong. Token is not generated for provided MSISDN number.";
        } else {
            $response['success'] = true;
            $response['message'] = "Customer login token generated successfully.";
            $response['autoLoginToken'] = $generatedToken;
        }
        $jsonResponse = json_encode($response);
        return $jsonResponse;
    }
}
