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
    /**
     * Return Method Code
     * 
     * @var string
     */
    protected $_methodCode = \Asiacell\OnlinePayment\Model\OnlinePaymentCcDc::ONLINE_PAYMENT_CC_DC_CODE;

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
        $this->_paymentMethodHelper = $paymentMethodHelper->getMethodInstance($this->_methodCode);
    }

    /**
     * Get config values
     * 
     * @return array
     */
    public function getConfig(){

        return $this->_paymentMethodHelper->isAvailable() ? [
            'payment'=>['online_payment_cc_dc'=>[
                'redirectUrl'=>$this->_paymentMethodHelper->getRedirectUrl()  
            ]
        ]
        ]:[];
    }
}
