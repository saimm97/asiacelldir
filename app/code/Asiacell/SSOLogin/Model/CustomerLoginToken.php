<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SSOLogin\Model;

use Psr\Log\LoggerInterface;
use Asiacell\SSOLogin\Api\CustomerLoginTokenInterface;
use Asiacell\SSOLogin\Helper\Data as SSODataHelper;

class CustomerLoginToken implements CustomerLoginTokenInterface
{
    /**
     * @var LoggerInterface
     */
    protected $_logger;

    /**
     * @var SSODataHelper
     */
    protected $_ssoDataHelper;

    /**
     * @param LoggerInterface $logger
     */
    public function __construct(
        LoggerInterface $logger,
        SSODataHelper $ssoDataHelper
    ){
        $this->_logger = $logger;
        $this->_ssoDataHelper = $ssoDataHelper;
    }

    /**
     * @inheritdoc
     */
    public function getToken()
    {
        $mobile = '';
        if (isset($_SERVER['HTTP_MSISDN']) && $_SERVER['HTTP_MSISDN'] != '') {
            $mobile = $_SERVER['HTTP_MSISDN'];
        } else {
            $mobile = 9638991503;
        }
        $generatedToken = $this->_ssoDataHelper->generateTokenAndMakeAutoLogin($mobile);
        $response = [];
        if ($generatedToken == '') {
            $response['success'] = false;
        } else {
            $response['success'] = true;
            $response['autoLoginToken'] = $generatedToken;
        }
        $jsonResponse = json_encode($response);
        return $jsonResponse;
    }
}
