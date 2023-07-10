<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Model\ResourceModel;

/**
 * MainBalanceTxn resource model
 */
class MainBalanceTxn extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
	/**
     * Primary Constructor call
     */
	public function __construct(
		\Magento\Framework\Model\ResourceModel\Db\Context $context
	)
	{
		parent::__construct($context);
	}

	/**
     * Secondary Constructor call
     */
	protected function _construct()
	{
		$this->_init('main_balance', 'entity_id');
	}
}