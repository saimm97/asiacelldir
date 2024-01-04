<?php
/**
 * @category   Asiacell
 * @package    Asiacell_DeliveryFee
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\DeliveryFee\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * General Configuration Helper
 */
class DeliveryFeeHelper extends AbstractHelper
{
    const SIM_CLASS_IDS = 'carriers/delivery_fee/sim_class_ids';

    /**
     * @param Context $context
     */
    public function __construct(
        Context $context
    ) {
        parent::__construct($context);
    }

    /**
     * Return comma separated sim class id
     *
     * @return string
     */
    public function getSimCalssIds()
    {
        $simClassIds = $this->scopeConfig->getValue(self::SIM_CLASS_IDS, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        return $simClassIds;
    }
}
