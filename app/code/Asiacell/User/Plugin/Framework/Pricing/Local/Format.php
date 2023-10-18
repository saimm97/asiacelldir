<?php
namespace Asiacell\User\Plugin\Framework\Pricing\Local;

class Format
{
    /**
     * @var \Asiacell\User\Helper\Data
     */
    protected $priceDecimalHelperData;

    /**
     * @param \Asiacell\User\Helper\Data $priceDecimalHelperData
     */
    public function __construct(
        \Asiacell\User\Helper\Data $priceDecimalHelperData
    ) {
        $this->priceDecimalHelperData = $priceDecimalHelperData;
    }

    /**
     * {@inheritdoc}
     *
     * @param \Magento\Framework\Locale\FormatInterface $subject
     * @param array $result
     *
     * @return array
     */
    public function afterGetPriceFormat(
        \Magento\Framework\Locale\FormatInterface $subject,
        $result
    ) {
        if ($this->priceDecimalHelperData->isEnable()) {
            if ($this->priceDecimalHelperData->showDecimal()) {
                $precision = $this->priceDecimalHelperData->getDecimalLength();
                $result['precision'] = 0;
                $result['requiredPrecision'] = 0;
            } else {
                $precision = 0;
                $result['precision'] = 0;
                $result['requiredPrecision'] = 0;
            }
        }

        return $result;
    }
}
