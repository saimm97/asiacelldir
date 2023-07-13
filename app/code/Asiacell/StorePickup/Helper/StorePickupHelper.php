<?php
/**
 * @category   Asiacell
 * @package    Asiacell_StorePickup
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\StorePickup\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * StorePickupHelper class
 */
class StorePickupHelper extends \Magento\Framework\App\Helper\AbstractHelper
{
    const ASIACELL_SHOP_API_URL = 'magedelight_storepickup/cron/asiacell_shop_api';

    /**
     * @var ScopeConfigInterface
     */
    protected $_scopeConfig;

    /**
     * @param Context $context
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Context $context,
        ScopeConfigInterface $scopeConfig,
    ) {
        $this->_scopeConfig = $scopeConfig;
        parent::__construct($context);
    }
    
    /**
     * Return asiacell shop api url
     * 
     * @return string
     */
    public function getAsiacellShopApiUrl()
    {
        $generatedToken = $this->_scopeConfig->getValue(self::ASIACELL_SHOP_API_URL, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $generatedToken;
    }
}
