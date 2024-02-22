<?php
namespace Asiacell\User\Plugin\Checkout\Model;
use Magento\Framework\Exception\StateException;
use Magento\Framework\Exception\InputException;
class ShippingInformationManagement
{
    /**
     * @var \Magento\Quote\Model\QuoteRepository
     */
    protected $quoteRepository;
    /**
     * @param \Magento\Quote\Model\QuoteRepository $quoteRepository
     */
    public function __construct(
        \Magento\Quote\Model\QuoteRepository $quoteRepository
    )
    {
        $this->quoteRepository = $quoteRepository;
    }

    /**
     * @param \Magento\Checkout\Model\ShippingInformationManagement $subject
     * @param $cartId
     * @param \Magento\Checkout\Api\Data\ShippingInformationInterface $addressInformation
     */
    public function beforeSaveAddressInformation(
        \Magento\Checkout\Model\ShippingInformationManagement $subject,
        $cartId,
        \Magento\Checkout\Api\Data\ShippingInformationInterface $addressInformation
    )
    {   $shippingAddress = $addressInformation->getShippingAddress();
        $shippingAddressMain=$shippingAddress->getData();
        $this->saveLog($shippingAddress->getData()); //echo "<pre>"; print_r($shippingAddressMain['latitude']); exit();
        if (isset($shippingAddressMain['latitude']) && $shippingAddressMain['longitude']){
            if (empty($shippingAddressMain['latitude'] && $shippingAddressMain['longitude']) || empty($shippingAddressMain['latitude']) || empty($shippingAddressMain['longitude'])) {
                throw new StateException(
                    __('The shipping information was unable to be saved. Verify the latitude and longitude input data and try again.')
                );
            }
        } else {
            throw new StateException(
                __('The shipping information was unable to be saved. Verify the latitude and longitude input data and try again.')
            );
        }
        if ($shippingAddress->getLongitude() && $shippingAddress->getLatitude()) {
            if ($shippingAddress->getLongitude() == '44.40344854404548') {
                throw new StateException(__('Please provide correct location details for delivery.'));
            }
            if ($shippingAddress->getLatitude() == '33.331296013978815') {
                throw new StateException(__('Please provide correct location details for delivery.'));
            }
        }
    }
    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ordershipment.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('order address=> ' . print_r($data, true));
    }
}