<?php
/**
 * @category   Asiacell
 * @package    Asiacell_DeliveryFee
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\DeliveryFee\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\ResultFactory;
use Magento\Checkout\Model\Session as CheckoutSession;

/**
 * Remove Delivery Fields
 */
class RemoveDeliveryFields extends \Magento\Framework\App\Action\Action
{
    /**
     * @var ResultFactory
     */
    protected $_resultFactory;

    /**
     * @var CheckoutSession
     */
    protected $_checkoutSession;

    /**
     * @param Context $context
     * @param ResultFactory $resultFactory
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        Context $context,
        ResultFactory $resultFactory,
        CheckoutSession $checkoutSession
    ) {
        $this->_resultFactory = $resultFactory;
        $this->_checkoutSession = $checkoutSession;
        parent::__construct($context);
    }

    /**
     * Remove delivery shop params from the quote
     */
    public function execute()
    {
        try {
            $resultJson = $this->_resultFactory->create(ResultFactory::TYPE_JSON);
            $quote = $this->_checkoutSession->getQuote();
            $quote->setDeliveryShopId(null);
            $quote->setDeliveryCityId(null);
            $quote->setDeliveryDistrictId(null);
            $quote->save();
            $resultJson->setData(
                [
                    "success" => true,
                    "message" => "Success"
                ]
            );
            return $resultJson;
        } catch (\Exception $e) {
            $resultJson->setData(
                [
                    "success" => true,
                    "message" => $e->getMessage()
                ]
            );
            return $resultJson;
        }
    }
}
