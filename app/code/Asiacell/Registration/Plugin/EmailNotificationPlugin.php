<?php

namespace Asiacell\Registration\Plugin;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\EmailNotification;

class EmailNotificationPlugin
{
    /**
     * @param EmailNotification $subject
     * @param \Closure $proceed
     * @param CustomerInterface $customer
     * @param string $type
     * @param string $backUrl
     * @param null $storeId
     * @param null $sendemailStoreId
     */
    public function aroundNewAccount(
        EmailNotification $subject,
        \Closure          $proceed,
        CustomerInterface $customer,
        $type = EmailNotification::NEW_ACCOUNT_EMAIL_REGISTERED,
        $backUrl = '',
        $storeId = null,
        $sendemailStoreId = null
    ) {
        $firstName=trim($customer->getFirstname());
        $lastName=trim($customer->getLastname());
        if ((strpos($customer->getEmail(), '@asiacell.com') || $firstName  == 'Asiacell Firstname' ||  $lastName == 'Asiacell Lastname')) {
            return $subject;
        } else {
            $proceed($customer, $type, $backUrl, $storeId, $sendemailStoreId);
        }
    }
}
