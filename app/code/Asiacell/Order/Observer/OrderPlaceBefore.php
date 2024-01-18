<?php
// app/code/[Vendor]/[Module]/Observer/OrderPlaceBefore.php
namespace Asiacell\Order\Observer;


use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;

class OrderPlaceBefore implements ObserverInterface
{

    /**
     * @var PsrLoggerInterface
     */
    private $_logger;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @param PsrLoggerInterface $logger
     * @param CustomerRepositoryInterface $customerRepository
     */
    public function __construct(
        PsrLoggerInterface $logger,
        CustomerRepositoryInterface $customerRepository
    ) {
        $this->_logger = $logger;
        $this->customerRepository = $customerRepository;
    }

    public function execute(\Magento\Framework\Event\Observer $observer)
    {
        $order = $observer->getEvent()->getOrder();
        $shippingAddress = $order->getShippingAddress();
//        $this->saveLog($shippingAddress);

        $firstName = $shippingAddress->getFirstname();
        $lastName = $shippingAddress->getLastname();
        if ($firstName == '' || $firstName == 'Asiacell Firstname') {
            $firstName = $order->getBillingAddress()->getFirstName();
//            $this->saveLog($firstName);
        }
        if ($lastName == '' || $lastName == 'Asiacell Lastname') {
            $lastName = $order->getBillingAddress()->getLastName();
//            $this->saveLog($lastName);
        }

        $customerId = $order->getCustomerId();
        if ($customerId) {
            try {
                $customer = $this->customerRepository->getById($customerId);
                $customer->setFirstname($firstName);
                $customer->setLastname($lastName);
                $this->customerRepository->save($customer);
//                $this->saveLog("Customer first name and last name updated");
            } catch (\Exception $e) {
//                $this->saveLog("Error updating customer information: " . $e->getMessage());
            }
        } else {
//            $this->saveLog("Order does not have a customer ID");
        }
    }

    /**
     * Print log
     *
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/OrderObserver.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
}
