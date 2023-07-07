<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Model;

/**
 * Comment model
 */
class Comment extends \Magento\Framework\Model\AbstractModel implements \Magento\Framework\DataObject\IdentityInterface
{
    /**
     * Sales order status history tag name
     */
	const CACHE_TAG = 'sales_order_status_history';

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
		$this->_init('Asiacell\MainBalance\Model\ResourceModel\Comment');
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