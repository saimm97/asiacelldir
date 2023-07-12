<?php
/**
 * Magedelight
 * Copyright (C) 2019 Magedelight <info@magedelight.com>
 *
 * @category Magedelight
 * @package Magedelight_Storepickup
 * @copyright Copyright (c) 2019 Mage Delight (http://www.magedelight.com/)
 * @license http://opensource.org/licenses/gpl-3.0.html GNU General Public License,version 3 (GPL-3.0)
 * @author Magedelight <info@magedelight.com>
 */

namespace Magedelight\Storepickup\Model\Checkout;

class ShippingInformationManagementPlugin
{

    /**
     * @var \Magento\Quote\Model\QuoteRepository
     */
    protected $quoteRepository;

    /**
     * ShippingInformationManagementPlugin constructor.
     * @param \Magento\Quote\Model\QuoteRepository $quoteRepository
     */
    public function __construct(
        \Magento\Quote\Model\QuoteRepository $quoteRepository
    ) {
        $this->quoteRepository = $quoteRepository;
    }

    /**
     * Before save
     *
     * @param \Magento\Checkout\Model\ShippingInformationManagement $subject
     * @param mixed $cartId
     * @param \Magento\Checkout\Api\Data\ShippingInformationInterface $addressInformation
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function beforeSaveAddressInformation(
        \Magento\Checkout\Model\ShippingInformationManagement $subject,
        $cartId,
        \Magento\Checkout\Api\Data\ShippingInformationInterface $addressInformation
    ) {

        $extAttributes = $addressInformation->getExtensionAttributes();
        $pickupstore = $extAttributes->getPickupStore();
        $pickupDate = $extAttributes->getPickupDate();
        $pickupstoreemail = $extAttributes->getPickupStoreEmail();
        $quote = $this->quoteRepository->getActive($cartId);
        $quote->setPickupStore($pickupstore);
        $quote->setPickupDate($pickupDate);
        $quote->setPickupStoreEmail($pickupstoreemail);
    }
}
