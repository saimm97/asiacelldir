<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\SSOLogin\Api;

/**
 * @api
 * @since 100.0.2
 */
interface CustomerLoginTokenInterface
{
    /**
     * Get customer login token by msisdn number
     * 
     * @return string
     */
    public function getToken();
}
