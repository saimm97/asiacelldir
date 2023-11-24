<?php

namespace Asiacell\Customcheckout\Plugin\Model\Checkout\BillingAddress;
use Magento\Customer\Model\Session;

class LayoutProcessorPlugin
{
    private $customerSession;
    /**
     * LayoutProcessorPlugin constructor.
     * @param Session $customerSession
     */
    public function __construct(
        Session $customerSession
    ) {
        $this->customerSession = $customerSession;
    }

    public function afterProcess(
        \Magento\Checkout\Block\Checkout\LayoutProcessor $subject,
        array  $jsLayout
    ) {

       unset($jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']['payment']['children']['afterMethods']['children']['billing-address-form']['children']['form-fields']
       ['children']['street']['children'][1]);
        if($this->customerSession->isLoggedIn()) {
            $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']['payment']['children']['afterMethods']['children']['billing-address-form']['children']['form-fields']
            ['children']['telephone']['value'] = $this->customerSession->getCustomer()['mobile_number'];
        }
        $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']['payment']['children']['afterMethods']['children']['billing-address-form']['children']['form-fields']
        ['children']['telephone']['hint']= __('Please enter a number like this 7xxxxxx');

        return $jsLayout;

    }
}
