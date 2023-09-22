<?php
/**
 * @category   Asiacell
 * @package    Asiacell_DeliveryFee
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\DeliveryFee\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\DataObject\Copy as ObjectCopyService;

class DeliveryFeeFieldsObserver implements ObserverInterface
{
    /**
     * @var ObjectCopyService
     */
    protected $_objectCopyService;

    /**
     * @param ObjectCopyService $objectCopyService
     */
    public function __construct(
        ObjectCopyService $objectCopyService
    ) {
        $this->_objectCopyService = $objectCopyService;
    }

    /**
     * It will convert the custom quote field to order field 
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        $order = $observer->getEvent()->getData('order');
        $quote = $observer->getEvent()->getData('quote');
        $order->setData('delivery_shop_id', $quote->getData('delivery_shop_id'));
        $order->setData('delivery_city_id', $quote->getData('delivery_city_id'));
        $order->setData('delivery_district_id', $quote->getData('delivery_district_id'));
        $order->setData('count_attempted_reservation', $quote->getData('count_attempted_reservation'));
        $order->setData('reservation_json_response', $quote->getData('reservation_json_response'));
        return $this;
    }
}
