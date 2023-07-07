<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Model\ResourceModel\Comment;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    /**
     * @var string
     */
	protected $_idFieldName = 'entity_id';

    /**
     * Event prefix
     *
     * @var string
     */
	protected $_eventPrefix = 'sales_order_status_history';

    /**
     * Event object
     *
     * @var string
     */
	protected $_eventObject = 'comment_collection';

	/**
	 * Define resource model
	 *
	 * @return void
	 */
	protected function _construct()
	{
		$this->_init('Asiacell\MainBalance\Model\Comment', 'Asiacell\MainBalance\Model\ResourceModel\Comment');
	}
}
