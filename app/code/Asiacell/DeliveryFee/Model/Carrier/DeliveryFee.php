<?php
/**
 * @category   Asiacell
 * @package    Asiacell_DeliveryFee
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\DeliveryFee\Model\Carrier;

use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Psr\Log\LoggerInterface;
use Magento\Shipping\Model\Rate\ResultFactory;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Checkout\Model\Cart as CheckoutCart;

/**
 * Class DeliveryFee
 */
class DeliveryFee extends AbstractCarrier implements CarrierInterface
{
    /**
     * @var string
     */
    protected $_code = 'delivery_fee';

    /**
     * @var bool
     */
    protected $_isFixed = true;

    /**
     * @var ResultFactory
     */
    protected $_rateResultFactory;

    /**
     * @var MethodFactory
     */
    protected $_rateMethodFactory;

    /**
     * @var ErrorFactory
     */
    protected $_rateErrorFactory;

    /**
     * @var CheckoutCart
     */
    protected $_checkoutCart;

    /**
     * @param ScopeConfigInterface $scopeConfig,
     * @param ErrorFactory $rateErrorFactory
     * @param LoggerInterface $logger
     * @param ResultFactory $rateResultFactory
     * @param MethodFactory $rateMethodFactory
     * @param CheckoutCart $checkoutCart
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        ResultFactory $rateResultFactory,
        MethodFactory $rateMethodFactory,
        CheckoutCart $checkoutCart,
        array $data = []
    ) {
        $this->_rateResultFactory = $rateResultFactory;
        $this->_rateMethodFactory = $rateMethodFactory;
        $this->_rateErrorFactory = $rateErrorFactory;
        $this->_checkoutCart = $checkoutCart;
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function collectRates(RateRequest $request)
    {
        if (!$this->getConfigFlag('active')) {
            return false;
        }

        /** @var \Magento\Quote\Model\Quote\Address\RateResult\Method $method */
        $method = $this->_rateMethodFactory->create();

        $method->setCarrier($this->_code);
        $method->setCarrierTitle($this->getConfigData('title'));

        $method->setMethod($this->_code);
        $method->setMethodTitle($this->getConfigData('name'));
        //$shippingCost  = $request->getFreeShipping() ? 0 : (float) $this->getConfigData('price');
        $shippingCost = (float)$this->getConfigData('fee');
        $method->setPrice($shippingCost);
        $method->setCost($shippingCost);

        /** @var \Magento\Shipping\Model\Rate\Result $result */
        $result = $this->_rateResultFactory->create();
        $result->append($method);

        return $result;
    }

    /**
     * getAllowedMethods
     *
     * @return  array
     */
    public function getAllowedMethods()
    {
        return [$this->_code => $this->getConfigData('name')];
    }

    /**
     * @param string|null $errorMsg
     *
     * @return bool|Error
     */
    private function showErrorResult($errorMsg = null)
    {
        if (!$this->getConfigData('showmethod')) {
            return false;
        }

        return $this->_rateErrorFactory->create()->setData([
            'carrier'       => $this->_code,
            'carrier_title' => $this->getConfigData('title'),
            'error_message' => $errorMsg ?: $this->getConfigData('specificerrmsg'),
        ]);
    }

    /**
     * Print log
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/DeliveryFee.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Request data model => '.print_r($data, true));
    }
}
