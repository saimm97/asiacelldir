<?php
namespace Asiacell\Customcheckout\Controller\Index;

class Customaddressbook extends \Magento\Framework\App\Action\Action
{
    protected $_pageFactory;
    protected $addressFactory;
    protected $customerSession;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Customer\Model\AddressFactory $addressFactory,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Framework\View\Result\PageFactory $pageFactory)
    {
        $this->_pageFactory = $pageFactory;
        $this->addressFactory = $addressFactory;
        $this->customerSession = $customerSession;
        return parent::__construct($context);
    }

    public function execute()
    {
        $customerId=$this->customerSession->getCustomer()->getId();   
        // $company=$this->getRequest()->getPostValue("company");
        $company="jjkhkjhkjhkjhk";
        $telephone=$this->getRequest()->getPostValue("telephone");
        $firstName=$this->getRequest()->getPostValue("firstname");
        $lastName=$this->getRequest()->getPostValue("lastname");
        $street=$this->getRequest()->getPostValue("street");
        $city=$this->getRequest()->getPostValue("city");
        $paci_address_id=$this->getRequest()->getPostValue("paci_address_id");
        $directions_address=$this->getRequest()->getPostValue("directions_address");
        $latitude=$this->getRequest()->getPostValue("latitude");
        $longitude=$this->getRequest()->getPostValue("longitude");
        $other_location=$this->getRequest()->getPostValue("other_location");
        $country_id=$this->getRequest()->getPostValue("country_id");
        $save_in_address_book=$this->getRequest()->getPostValue("save_in_address_book");
        $address = $this->addressFactory->create();
        $address->setCustomerId($customerId)
                ->setFirstname($firstName)
                ->setLastname($lastName)
                ->setCountryId($country_id)
                ->setCity($city)
                ->setTelephone($telephone)
                ->setCustomAttribute('paci_address_id', $paci_address_id)
                ->setCustomAttribute('directions_address', $directions_address)
                ->setCustomAttribute('other_location', $other_location)
                ->setCustomAttribute('latitude', $latitude)
                ->setCustomAttribute('longitude', $latitude)
                ->setCompany($company)
                ->setStreet(array(
                    '0' => $street, // Required
                ))
                ->setIsDefaultBilling($save_in_address_book)
                ->setIsDefaultShipping($save_in_address_book)
                ->setSaveInAddressBook($save_in_address_book);
        try {
            $address->save();
            echo 'Address added successfully';
        } catch (Exception $e) {
            echo 'We can\'t save the customer address.';
        }
            exit();
            //return $this->_pageFactory->create();
        }
    
}