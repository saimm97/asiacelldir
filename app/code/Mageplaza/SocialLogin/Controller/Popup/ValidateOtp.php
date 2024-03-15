<?php
/**
 *
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Mageplaza\SocialLogin\Controller\Popup;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Webkul\Otp\Api\OtpRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\CustomerFactory;
use Magento\Framework\Controller\Result\JsonFactory;


/**
 * It will validate the OTP and update the mobile number to customer account
 */
class ValidateOtp extends Action
{   
    /**
     * @var OtpRepositoryInterface
     */
    protected $_otpRepositoryInterface;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var JsonFactory
     */
    protected $_resultJsonFactory;

    /**
     * @var CustomerFactory
     */
    protected $_customerFactory;

    /**
     * @param Context $context
     * @param OtpRepositoryInterface $otpRepositoryInterface
     * @param StoreManagerInterface $storeManager
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param CustomerFactory $customerFactory
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(
        Context $context,
        OtpRepositoryInterface $otpRepositoryInterface,
        StoreManagerInterface $storeManager,
        CustomerRepositoryInterface $customerRepositoryInterface,
        CustomerFactory $customerFactory,
        JsonFactory $resultJsonFactory,
    ) {
        $this->_otpRepositoryInterface = $otpRepositoryInterface;
        $this->_storeManager = $storeManager;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->_customerFactory = $customerFactory;
        $this->_resultJsonFactory = $resultJsonFactory;
        parent::__construct($context);
    }
 
    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        try {
            $resultJson = $this->_resultJsonFactory->create();
            $otp = $this->getRequest()->getParam('user_otp');
            $mobile_number = $this->getRequest()->getParam('mobile_number');
            $country_code = $this->getRequest()->getParam('country_code');
            $email = $this->getRequest()->getParam('customer_email');
            $websiteId = $this->_storeManager->getStore()->getWebsiteId();
            $cmobile_number = $country_code . $mobile_number;

            $customerData = $this->_customerFactory->create()->setWebsiteId($websiteId)->loadByEmail($email);
            $customerData = $customerData->getData();
            //$this->saveLog($customerData);
            if (is_array($customerData))  {
                $updated_at = $customerData['updated_at']; 
                $newTime = date("Y-m-d H:i:s", strtotime(date($updated_at) . " +1 minutes"));
                $today = date("Y-m-d H:i:s");
                if ($customerData['customer_otp'] == $otp) {
                    $this->saveLog("OTP Verified");
                    if (strtotime($newTime) >= strtotime($today)) {
                        try {
                            $customer = $this->_customerRepositoryInterface->get($email, $websiteId); 
                            $customerModal = $this->_customerFactory->create();
                            if ($websiteId) {
                                $customerModal->setWebsiteId($websiteId);
                            }
                            $customerModal->loadByEmail($email);
                            if ($customerModal) {
                                $customer->setCustomAttribute('mobile_number', $mobile_number);
                                $customer->setCustomAttribute('country_code', $country_code);
                                $this->_customerRepositoryInterface->save($customer);
                                $resultJson->setData(
                                    [
                                        'error' => false,
                                        'success' => true,
                                        'message' => __('OTP verified. Your phone number has been updated successfully.')
                                    ]
                                );
                            }
                        } catch (\Exception $e) {
                            $resultJson->setData(
                                [
                                    'error' => true,
                                    'success' => false,
                                    'message' => $e->getMessage()
                                ]
                            );
                        }
                    } else {
                        $this->saveLog("OTP expired");
                        $resultJson->setData(
                            [
                                'error' => true,
                                'success' => false,
                                'message' => __('OTP expired.')
                            ]
                        );
                    }
                } else {
                    $resultJson->setData(
                        [
                            'error' => true,
                            'success' => false,
                            'message' => __('You have entered a wrong code. Please try again.')
                        ]
                    );
                }
            } else {
                $this->verifyOtpLocally($mobile_number, $otp, $email, $country_code, $resultJson); 
            }
            return $resultJson;
        } catch (Exception $e) {
            $resultJson->setData(
                [
                    'error' => true,
                    'success' => false,
                    'message' => $e->getMessage()
                ]
            );
            return $resultJson;
        }
    }

    /**
     * Varify otp locally
     */
    public function verifyOtpLocally($mobile_number, $otp, $email, $country_code, $resultJson)
    {
        if ($otp && $email) {  
            $websiteId = $this->_storeManager->getStore()->getWebsiteId();
            // load customer info by email
            $customer = $this->_customerRepositoryInterface->get($email, $websiteId); 
            $customerModal = $this->_customerFactory->create();
            if ($websiteId) {
                $customerModal->setWebsiteId($websiteId);
            }
            $customerModal->loadByEmail($email);
            $customerOtp = $customerModal->getCustomerOtp(); 
            if ($customerOtp == $otp) {
                $customer->setCustomAttribute('mobile_number', $mobile_number);
                $customer->setCustomAttribute('country_code', $country_code);
                $this->_customerRepositoryInterface->save($customer);
                $resultJson->setData(
                    [
                        'error' => false,
                        'success' => true,
                        'message' => __('OTP verified. Your Phone number changed Successfully.')
                    ]
                );
            } else {
                $resultJson->setData(
                    [
                        'error' => true,
                        'success' => false,
                        'message' => __('You have entered a wrong code. Please try again.')
                    ]
                );
            }
            return $resultJson;
        }
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ValidateOtpSocial.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
}
