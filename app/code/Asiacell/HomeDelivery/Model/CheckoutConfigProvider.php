<?php
/**
 * @category   Asiacell
 * @package    Asiacell_HomeDelivery
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
declare(strict_types=1);
namespace Asiacell\HomeDelivery\Model;
use \Magento\Checkout\Model\ConfigProviderInterface;
use \Magento\Customer\Model\Url;
class CheckoutConfigProvider implements ConfigProviderInterface
{
    /**
     * @var Url
     */
    protected $_customerUrl;
    /**
     * @param Url $url
     */
    public function __construct(Url $url)
    {
        $this->_customerUrl = $url;
    }
    public function getConfig()
    {
        $configArray = [];
        $configArray['customer_login_url'] = $this->_customerUrl->getLoginUrl();
        return $configArray;
    }
}