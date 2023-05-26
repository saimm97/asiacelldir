<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Model\ResourceModel;

/**
 * Comment resource model
 */
class Comment extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
	/**
     * Primary Constructor call
     */
	public function __construct( \Magento\Framework\Model\ResourceModel\Db\Context $context )
	{
		parent::__construct($context);
	}
	
	/**
     * Secondary Constructor call
     */
	protected function _construct()
	{
		$this->_init('sales_order_status_history', 'entity_id');
	}
}
