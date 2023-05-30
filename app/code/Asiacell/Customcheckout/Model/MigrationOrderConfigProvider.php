<?php

namespace Asiacell\Customcheckout\Model;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session as CheckoutSession;

class MigrationOrderConfigProvider implements ConfigProviderInterface
{
    private $checkoutSession;

    public function __construct(
        CheckoutSession $checkoutSession
    ) {
        $this->checkoutSession = $checkoutSession;
    }

    public function getConfig()
    {
        $isMigrationOrder = 0;
        $quote = $this->checkoutSession->getQuote();
        $civil_id = '';
        $onboardingType = '';
        foreach ($quote->getAllVisibleItems() as $item) {
            if ($item->getData()) {
                $options = $item->getOptionByCode('additional_options');
                if ($options && $options != '') {
                    $row = $options->getData();
                    if (isset($row['value'])) {
                        $addition_data = json_decode($row['value'], true);
                        if (isset($addition_data['onboarding_type'])) {
                            $onboardingType = $addition_data['onboarding_type']['value'];
                            if (strtolower($onboardingType) == 'migration') {
                                $isMigrationOrder = 1;
                            }
                        }
                    }
                }
            }
        }

        return [
            'is_migration_order' => $isMigrationOrder
        ];
    }
}
