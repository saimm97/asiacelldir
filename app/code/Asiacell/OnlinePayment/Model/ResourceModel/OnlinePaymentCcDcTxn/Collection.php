<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Model\ResourceModel\OnlinePaymentCcDcTxn;

/**
 * Online Payment Cc Dc collection
 */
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
	protected $_eventPrefix = 'online_payment_cc_dc_transaction';

    /**
     * Event object
     *
     * @var string
     */
	protected $_eventObject = 'online_payment_cc_dc_collection';

	/**
	 * Define resource model
	 *
	 * @return void
	 */
	protected function _construct()
	{
		$this->_init('Asiacell\OnlinePayment\Model\OnlinePaymentCcDcTxn', 'Asiacell\OnlinePayment\Model\ResourceModel\OnlinePaymentCcDcTxn');
	}
}