<?php
namespace Sparsh\MobileNumberLogin\Block\Form;

use Sparsh\MobileNumberLogin\Setup\InstallData;

/**
 * Class UpdateMobileNumber
 * @package Sparsh\MobileNumberLogin\Block\Form
 */
class UpdateMobileNumber extends \Magento\Customer\Block\Form\Edit
{
    /**
     * Get customer custom mobile number attribute as value.
     *
     * @return string Customer phone number value.
     */
    public function getMobileNumber()
    {
        $mobileNumberAttribute = $this->getCustomer()
            ->getCustomAttribute(InstallData::MOBILE_NUMBER);
        return $mobileNumberAttribute ? (string) $mobileNumberAttribute->getValue() : null;
    }

    /**
     * Get customer custom country code attribute as value.
     *
     * @return string Customer phone number value.
     */
    public function getCountryCode()
    {
        $countryCodeAttribute = $this->getCustomer()
            ->getCustomAttribute(InstallData::COUNTRY_CODE);
        return $countryCodeAttribute ? (string) $countryCodeAttribute->getValue() : null;
    }


    public function getCountry(){
        $objectManager =  \Magento\Framework\App\ObjectManager::getInstance(); 
        $country = $objectManager->get('\Amasty\SocialLogin\Model\Config\Source\Country');
        $countryName = $country->getAllOptions();
        return $countryName;
    }

    public function getCountryname($countryCode){
        $objectManager =  \Magento\Framework\App\ObjectManager::getInstance(); 
        $countryFactory = $objectManager->get('\Magento\Directory\Model\CountryFactory');    
        $country = $countryFactory->create()->loadByCode($countryCode);
        return $country->getName();
    }
}
