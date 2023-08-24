<?php
/**
 * @category   Asiacell
 * @package    Asiacell_AlOulaPayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\AlOulaPayment\Model;

use Magento\Sales\Api\Data\TransactionInterface;
use Magento\Payment\Model\Method\AbstractMethod;
use Magento\Framework\DataObject;
use Magento\Checkout\Model\ConfigProviderInterface;

/**
 * class AlOula
 */
class AlOula extends AbstractMethod
{
    public const PAYMENT_AL_QULA_CODE = 'al_qula';

    /**
     * @var string
     */
    protected $_code = self::PAYMENT_AL_QULA_CODE;

}
