<?php
/**
 * @category   Asiacell
 * @package    Asiacell_AlOulaPayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\AlOulaPayment\Plugin;

class Payment
{
    /**
     *
     * @param \Magento\Quote\Model\Quote\Payment $subject
     * @param array $additionalData
     * @return array
     */
    public function beforeSetAdditionalData(
        \Magento\Quote\Model\Quote\Payment $subject,
        $additionalData
    ) {
        if (array_key_exists('additional_information', $additionalData)) {
            $subject->setAdditionalInformation($additionalData['additional_information']);
        }

        return [$additionalData];
    }
}