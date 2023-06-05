<?php
/**
 * @category   Asiacell
 * @package    Asiacell_OnlinePayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\OnlinePayment\Model;

/**
 * class ConfigProvider
 */
class ConfigProvider implements \Magento\Checkout\Model\ConfigProviderInterface
{
    protected $methodCodes = [
        \Asiacell\OnlinePayment\Model\OnlinePaymentCcDc::ONLINE_PAYMENT_CC_DC_CODE
    ];

    protected $methods = [];

    /**
     * Default Payment Helper
     * 
     * @var \Magento\Payment\Helper\Data
     */
    protected $_paymentMethodHelper;
	
    /**
     * @param \Magento\Payment\Helper\Data $paymenthelper
     */
    public function __construct(
        \Magento\Payment\Helper\Data $paymentMethodHelper
    ){
        $this->_paymentMethodHelper = $paymentMethodHelper;
    }

    /**
     * Get config values
     * 
     * @return array
     */
    public function getConfig()
    {
        foreach ($this->methodCodes as $code) {
            $this->methods[$code] = $this->_paymentMethodHelper->getMethodInstance($code);
        }

        $config = [
            'payment' => [
                \Asiacell\OnlinePayment\Model\OnlinePaymentCcDc::ONLINE_PAYMENT_CC_DC_CODE => [
                ]
            ],
        ];

        foreach ($this->methodCodes as $code) {
            if ($this->methods[$code]->isAvailable()) {
                $config['payment'][$code]['redirectUrl'] = $this->methods[$code]->getRedirectUrl();
            }
        }
        
        return $config;
    }
}
