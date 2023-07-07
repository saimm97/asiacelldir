<?php
/**
 * @category   Asiacell
 * @package    Asiacell_MainBalance
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\MainBalance\Model;

/**
 * class ConfigProvider
 */
class CheckoutConfigProvider implements \Magento\Checkout\Model\ConfigProviderInterface
{
    protected $methodCodes = [
        \Asiacell\MainBalance\Model\MainBalance::PAYMENT_MAIN_BALANCE_CODE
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
                \Asiacell\MainBalance\Model\MainBalance::PAYMENT_MAIN_BALANCE_CODE => [
                ]
            ],
        ];

        foreach ($this->methodCodes as $code) {
            if ($this->methods[$code]->isAvailable()) {
                $config['payment'][$code]['availableBalanceClassURL'] = $this->methods[$code]->getAvailableBalanceClassUrl();
                $config['payment'][$code]['redirectUrl'] = $this->methods[$code]->getRedirectUrl();
            }
        }
        
        return $config;
    }
}
