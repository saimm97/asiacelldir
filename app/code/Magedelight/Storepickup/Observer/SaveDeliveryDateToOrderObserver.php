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

namespace Magedelight\Storepickup\Observer;

use Magedelight\Storepickup\Model\Source\Region;
use Magedelight\Storepickup\Model\StorelocatorFactory;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;

class SaveDeliveryDateToOrderObserver implements ObserverInterface
{

    /**
     * @var CartRepositoryInterface
     */
    protected $quoteRepository;

    /**
     * @var StorelocatorFactory
     */
    protected $storelocatorFactory;

    /**
     * @var $storeManager
     */
    protected $storeManager;

    /**
     * @var Region
     */
    protected $regionOptions;

    /**
     * SaveDeliveryDateToOrderObserver constructor.
     * @param StorelocatorFactory $storelocatorFactory
     * @param CartRepositoryInterface $quoteRepository
     * @param StoreManagerInterface $storeManager
     * @param Region $regionOptions
     */
    public function __construct(
        StorelocatorFactory $storelocatorFactory,
        CartRepositoryInterface $quoteRepository,
        StoreManagerInterface $storeManager,
        Region $regionOptions
    ) {
        $this->storelocatorFactory = $storelocatorFactory;
        $this->quoteRepository = $quoteRepository;
        $this->storeManager = $storeManager;
        $this->regionOptions = $regionOptions;
    }

    /**
     * Save action
     *
     * @param EventObserver $observer
     * @return $this|void
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function execute(EventObserver $observer)
    {
        $order = $observer->getOrder();
        $quote = $this->quoteRepository->get($order->getQuoteId());
        //$customerId = $order->getCustomerId();
        $shippingMethod = $order->getShippingMethod();
        $order->setPickupDate($quote->getPickupDate());
        $order->setPickupStoreEmail($quote->getPickupStoreEmail());
        $order->setDeliveryPin($this->generateOTP());

        $storeId = $quote->getPickupStore();
        if ($storeId != '') {
            if ($shippingMethod == "storepickup_storepickup") {
                $storePickupData = $this->getStorePickupAddress($storeId);
                $order->setPickupStore($storePickupData['firstname']);
                $order->getShippingAddress()->addData($storePickupData);
            }
        }
        return $this;
    }

    /**
     * Get store address
     *
     * @param int $storeId
     * @return array
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getStorePickupAddress($storeId)
    {
        $fields = ['storename', 'address', 'city', 'region', 'region_id', 'country_id', 'zipcode', 'telephone'];
        $storelocatorModel = $this->storelocatorFactory->create();
        $storelocatorCollection = $storelocatorModel->getCollection();
        $storelocatorCollection->addFieldToFilter('storelocator_id', $storeId)
            ->addStoreFilter($this->storeManager->getStore()->getId());
        $storelocatorCollection->addFieldToSelect($fields);
        $storelocatorData = $storelocatorCollection->getData();
        $storelocatorAddress = [
            'firstname' => $storelocatorData[0]['storename'],
            'lastname' => $storelocatorData[0]['storename'],
            'street' => str_replace('\n', ', ', $storelocatorData[0]['address']),
            'city' => $storelocatorData[0]['city'],
            'country_id' => $storelocatorData[0]['country_id'],
            'region' => $this->getRegionName($storelocatorData[0]['region_id']),
            'region_id' => $storelocatorData[0]['region_id'],
            'postcode' => $storelocatorData[0]['zipcode'],
            'telephone' => $storelocatorData[0]['telephone'],
            'fax' => '',
            'save_in_address_book' => 1,
        ];
        return $storelocatorAddress;
    }

    /**
     * Generate OTP
     *
     * @return string
     * @throws \Exception
     */
    public function generateOTP()
    {
        $characters = array_merge(range('0', '9'));

        $otp_string = '';
        $max = count($characters) - 1;
        for ($i = 0; $i < 4; $i++) {
            $otp_string .= $characters[random_int(0, $max)];
        }

        return $otp_string;
    }

    /**
     * Get region
     *
     * @param int $region_id
     * @return mixed
     */
    public function getRegionName($region_id)
    {
        $regionArray = $this->regionOptions->getOptions();
        if (isset($regionArray[$region_id])) {
            return $regionArray[$region_id];
        }
        return 'Babil';
    }
}
