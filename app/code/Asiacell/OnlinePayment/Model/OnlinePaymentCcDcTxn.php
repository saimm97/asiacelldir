<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Model;

/**
 * OnlinePaymentCcDcTxn model
 */
class OnlinePaymentCcDcTxn extends \Magento\Framework\Model\AbstractModel implements \Magento\Framework\DataObject\IdentityInterface
{
    /**
     * Onlone Payment Cc Dc Transaction tag name
     */
    protected const CACHE_TAG = 'online_payment_cc_dc_transaction';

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
        $this->_init('Asiacell\OnlinePayment\Model\ResourceModel\OnlinePaymentCcDcTxn');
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