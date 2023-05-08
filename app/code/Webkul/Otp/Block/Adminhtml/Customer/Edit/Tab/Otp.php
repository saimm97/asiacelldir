<?php

namespace Webkul\Otp\Block\Adminhtml\Customer\Edit\Tab;

use Magento\Customer\Controller\RegistryConstants;
use Webkul\Otp\Api\OtpRepositoryInterface;

class Otp extends \Magento\Backend\Block\Template
{
    /**
     * Core registry
     *
     * @var \Magento\Framework\Registry
     */
    protected $_coreRegistry = null;

     /**
     * OtpRepositoryInterface
     */
    private $otpRepositoryInterface;
  
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        OtpRepositoryInterface $otpRepositoryInterface,
        \Magento\Framework\Registry $registry,
        array $data = []
    ) {
        $this->otpRepositoryInterface = $otpRepositoryInterface;
        $this->_coreRegistry = $registry;
        parent::__construct($context, $data);
    } 

    public function getCustomerPhoneNo()
    {
        $phone_number = '';
        $customerId = $this->_coreRegistry->registry(RegistryConstants::CURRENT_CUSTOMER_ID);
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $customerFactory = $objectManager->get('\Magento\Customer\Model\CustomerFactory')->create();
        $customer = $customerFactory->load($customerId);
        if($customer){
            $phone_number =$customer->getMobileNumber();
            $country_code =$customer->getCountryCode();
            $phone_number = $country_code.$phone_number;
           
        }
        return $phone_number;
    } 


    public function getCustomerOtp()
    {
        $otp = '';
        $phone_number =$this->getCustomerPhoneNo();
        if($phone_number != ''){            
            $otpData = $this->otpRepositoryInterface->getByEmail($phone_number);
            if (is_array($otpData->getData())) {
                $otp = $otpData->getOtp();
            }
        }
        return $otp;
    } 
}
