<?php

namespace Asiacell\ProductListing\Plugin;

use Magento\Framework\Locale\ResolverInterface;

class ChangeCurrencyPosition
{
    /**
     * @var ResolverInterface
     */
    protected $localeResolver;

    public function __construct(
        ResolverInterface $localeResolver
    ) {
        $this->localeResolver = $localeResolver;
    }

    /**
     * Change currency position only if the locale is Arabic
     *
     * @param \Magento\Directory\Model\Currency $subject
     * @param float $price
     * @param array $options
     * @return array|array[]
     */
    public function beforeFormatTxt(
        \Magento\Directory\Model\Currency $subject,
                                          $price,
                                          $options = []
    ) {

        $options['precision']=0;
        if ($this->localeResolver->getLocale() === 'ar_SA' || $this->localeResolver->getLocale() === 'ar_KW') {
            $options['position'] = 16;
            $options['format']='#,##0';
            $options['symbol']=' دينار‏';
            $options['locale']='en_US';

        }

       return [$price, $options];
    }


}
