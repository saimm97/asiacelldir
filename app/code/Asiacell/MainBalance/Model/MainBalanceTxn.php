<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Model;

/**
 * MainBalanceTxn model
 */
class MainBalanceTxn extends \Magento\Framework\Model\AbstractModel implements \Magento\Framework\DataObject\IdentityInterface
{
    /**
     * Onlone Payment Cc Dc Transaction tag name
     */
    protected const CACHE_TAG = 'main_balance_transaction';

    /**
     * @var string
     */
    protected $_cacheTag = self::CACHE_TAG;

    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix = self::CACHE_TAG;

    /**
     * Constructor call
     */
    protected function _construct()
    {
        $this->_init('Asiacell\MainBalance\Model\ResourceModel\MainBalanceTxn');
    }

    /**
     * Get Identities values
     * 
     * @return string
     */
    public function getIdentities()
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * Get default values
     * 
     * @return array
     */
    public function getDefaultValues()
    {
        $values = [];
        return $values;
    }
}