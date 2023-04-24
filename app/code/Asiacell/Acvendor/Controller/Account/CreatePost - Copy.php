<?php

namespace Asiacell\Acvendor\Controller\Account;

use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Action\Action;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\App\RequestInterface;
use Magento\Customer\Model\CustomerExtractor;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Newsletter\Model\SubscriberFactory;
use Magento\Customer\Model\Metadata\FormFactory;
use Magento\Customer\Api\Data\RegionInterfaceFactory;

/**
 * Webkul Marketplace Account BecomesellerPost Controller.
 */
class Createpost extends Action
{
    
     /**
     * @var AccountRedirect
     */
    private $accountRedirect;
     /**
     * @var \Magento\Customer\Api\Data\RegionInterfaceFactory
     */
    protected $regionDataFactory;
     /**
     * @var \Magento\Customer\Model\Metadata\FormFactory
     */
    protected $formFactory;
      /**
     * @var \Magento\Customer\Api\AccountManagementInterface
     */
    protected $accountManagement;
    /**
     * @var \Magento\Customer\Model\Session
     */
    protected $_customerSession;

    /**
     * @var \Magento\Framework\Data\Form\FormKey\Validator
     */
    protected $_formKeyValidator;

    /**
     * @var \Magento\Framework\Stdlib\DateTime\DateTime
     */
    protected $_date;

    /**
     * @var \Magento\Framework\Filesystem\Directory\WriteInterface
     */
    protected $_mediaDirectory;

    /**
     * File Uploader factory.
     *
     * @var \Magento\MediaStorage\Model\File\UploaderFactory
     */
    protected $_fileUploaderFactory;

     /**
     * @var \Magento\Customer\Model\CustomerExtractor
     */
    protected $customerExtractor;

    /**
     * @var \Magento\Newsletter\Model\SubscriberFactory
     */
    protected $subscriberFactory;


    /**
     * @var \Magento\Framework\Stdlib\Cookie\CookieMetadataFactory
     */
    private $cookieMetadataFactory;

    /**
     * @var \Magento\Framework\Stdlib\Cookie\PhpCookieManager
     */
    private $cookieMetadataManager;

    /**
     * @var \Magento\Framework\Api\DataObjectHelper
     */
    protected $dataObjectHelper;

    /**
     * @param Context          $context
     * @param Session          $customerSession
     * @param FormKeyValidator $formKeyValidator
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        FormFactory $formFactory,
        FormKeyValidator $formKeyValidator,
        \Magento\Framework\Stdlib\DateTime\DateTime $date,
        AccountManagementInterface $accountManagement,
        SubscriberFactory $subscriberFactory,
        CustomerExtractor $customerExtractor,
        DataObjectHelper $dataObjectHelper,
        AccountRedirect $accountRedirect,
        ScopeConfigInterface $scopeConfig,
        RegionInterfaceFactory $regionDataFactory,
        Filesystem $filesystem,
        \Magento\MediaStorage\Model\File\UploaderFactory $fileUploaderFactory,
        \Magento\Catalog\Model\Product\Media\Config $mediaConfig,
        \Magento\Framework\Json\Helper\Data $jsonHelper
    ) {
        $this->_customerSession = $customerSession;
        $this->formFactory = $formFactory;
        $this->scopeConfig = $scopeConfig;
        $this->_formKeyValidator = $formKeyValidator;
        $this->customerExtractor = $customerExtractor;
        $this->accountManagement = $accountManagement;
        $this->subscriberFactory = $subscriberFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        $this->accountRedirect = $accountRedirect;
        $this->regionDataFactory = $regionDataFactory;
        $this->_date = $date;
        $this->_jsonHelper = $jsonHelper;
        $this->_mediaDirectory = $filesystem->getDirectoryWrite(
            DirectoryList::MEDIA
        );
        $this->_fileUploaderFactory = $fileUploaderFactory;
        $this->_mediaConfig            = $mediaConfig;
        parent::__construct(
            $context
        );
    }

   
   /**
     * Retrieve cookie manager
     *
     * @deprecated 100.1.0
     * @return \Magento\Framework\Stdlib\Cookie\PhpCookieManager
     */
    private function getCookieManager()
    {
        if (!$this->cookieMetadataManager) {
            $this->cookieMetadataManager = ObjectManager::getInstance()->get(
                \Magento\Framework\Stdlib\Cookie\PhpCookieManager::class
            );
        }
        return $this->cookieMetadataManager;
    }

    /**
     * Retrieve cookie metadata factory
     *
     * @deprecated 100.1.0
     * @return \Magento\Framework\Stdlib\Cookie\CookieMetadataFactory
     */
    private function getCookieMetadataFactory()
    {
        if (!$this->cookieMetadataFactory) {
            $this->cookieMetadataFactory = ObjectManager::getInstance()->get(
                \Magento\Framework\Stdlib\Cookie\CookieMetadataFactory::class
            );
        }
        return $this->cookieMetadataFactory;
    }

    /**
     * Add address to customer during create account
     *
     * @return AddressInterface|null
     */
    protected function extractAddress()
    {
        if (!$this->getRequest()->getPost('create_address')) {
            return null;
        }

        $addressForm = $this->formFactory->create('customer_address', 'customer_register_address');
        $allowedAttributes = $addressForm->getAllowedAttributes();

        $addressData = [];

        $regionDataObject = $this->regionDataFactory->create();
        $userDefinedAttr = $this->getRequest()->getParam('address') ?: [];
        foreach ($allowedAttributes as $attribute) {
            $attributeCode = $attribute->getAttributeCode();
            if ($attribute->isUserDefined()) {
                $value = array_key_exists($attributeCode, $userDefinedAttr) ? $userDefinedAttr[$attributeCode] : null;
            } else {
                $value = $this->getRequest()->getParam($attributeCode);
            }
            $value = $this->getRequest()->getParam($attributeCode);
            
            if ($value === null) {
                continue;
            }
            switch ($attributeCode) {
                case 'region_id':
                    $regionDataObject->setRegionId($value);
                    break;
                case 'region':
                    $regionDataObject->setRegion($value);
                    break;
                default:
                    $addressData[$attributeCode] = $value;
            }
        }
        $addressDataObject = $this->addressDataFactory->create();
        $this->dataObjectHelper->populateWithArray(
            $addressDataObject,
            $addressData,
            \Magento\Customer\Api\Data\AddressInterface::class
        );
        $addressDataObject->setRegion($regionDataObject);

        $addressDataObject->setIsDefaultBilling(
            $this->getRequest()->getParam('default_billing', false)
        )->setIsDefaultShipping(
            $this->getRequest()->getParam('default_shipping', false)
        );
        return $addressDataObject;
    }

    /**
     * BecomesellerPost action.
     *
     * @return \Magento\Framework\Controller\Result\RedirectFactory
     */
    public function execute()
    {
        /**
         * @var \Magento\Framework\Controller\Result\Redirect
         */
        $resultRedirect = $this->resultRedirectFactory->create();
        $attacheFiles = $this->getRequest()->getFiles()['upload_custom_file'];
        $docsUploadDir = 'documents/';
        $i = 0;
        foreach ($attacheFiles as $files) {
          if (isset($files['tmp_name']) && strlen($files['tmp_name']) > 0) {
            try {
              $uploader = $this->_fileUploaderFactory->create(['fileId' => 'upload_custom_file['.$i.']']);
              $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png', 'pdf', 'doc','xls']);
              $uploader->setAllowCreateFolders(true);
              $uploader->setAllowRenameFiles(true);
              
              $target = $this->_mediaDirectory->getAbsolutePath($docsUploadDir);
              $data['files'] = $files['name'];
              $resultData = $uploader->save($target);
              unset($resultData['tmp_name']);
              unset($resultData['path']);
              //$resultData['url'] = $this->_mediaConfig->getTmpMediaUrl($resultData['file']);
              $resultData['file'] = $resultData['file'];
              $this->getResponse()->representJson($this->_jsonHelper->jsonEncode($resultData));
              $attacheData[] = $resultData['file'];
            }catch (\Exception $e) { echo 'dsfdsf'; exit;
              $this->messageManager->addError(__($e->getMessage()));
            }
          }
          $i++;
        }
        //print_r($attacheData); exit;
        if ($this->getRequest()->isPost()) {
           try{
                if (!$this->_formKeyValidator->validate($this->getRequest())) {
                    return $this->resultRedirectFactory->create()->setPath(
                        'marketplace/account/create',
                        ['_secure' => $this->getRequest()->isSecure()]
                    );
                }
                $fields = $this->getRequest()->getParams();
                $profiletitle = $this->_objectManager->create(
                        'Webkul\Marketplace\Model\Seller'
                    )->getCollection()
                    ->addFieldToFilter(
                        'shop_title',
                    $fields['profileurl']
                    );
                $Sellerurl= str_replace(' ', '', $fields['profileurl']);
                $profileurl = $this->_objectManager->create(
                    'Webkul\Marketplace\Model\Seller'
                )->getCollection()
                ->addFieldToFilter(
                    'shop_url',
                   $Sellerurl
                );
             
                if (!count($profileurl) || !count($profiletitle)) {   
                    if ($this->_customerSession->isLoggedIn()) { 
                        //echo "First if"; exit(0);
                        $resultRedirect->setPath('marketplace/account/dashboard');
                        return $resultRedirect;
                    }

                    $this->_customerSession->regenerateId();
                    try {
                        $address = $this->extractAddress();
                        $addresses = $address === null ? [] : [$address];
                        $customer = $this->customerExtractor->extract('customer_account_create', $this->_request);
                        $customer->setAddresses($addresses);

                        $password = $this->getRequest()->getParam('password');
                        $confirmation = $this->getRequest()->getParam('password_confirmation');
                        $redirectUrl = $this->_customerSession->getBeforeAuthUrl();
                        $this->checkPasswordConfirmation($password, $confirmation);

                        $extensionAttributes = $customer->getExtensionAttributes();
                        $extensionAttributes->setIsSubscribed($this->getRequest()->getParam('is_subscribed', false));
                        $customer->setExtensionAttributes($extensionAttributes);

                        $customer = $this->accountManagement
                            ->createAccount($customer, $password, $redirectUrl);
                        $this->_eventManager->dispatch(
                            'customer_register_success',
                            ['account_controller' => $this, 'customer' => $customer]
                        );



                        // $confirmationStatus = $this->accountManagement->getConfirmationStatus($customer->getId());
                        // if ($confirmationStatus === AccountManagementInterface::ACCOUNT_CONFIRMATION_REQUIRED) {
                        //     $this->messageManager->addComplexSuccessMessage(
                        //         'confirmAccountSuccessMessage',
                        //         [
                        //             'url' => $this->customerUrl->getEmailConfirmationUrl($customer->getEmail()),
                        //         ]
                        //     );
                        //     $url = $this->urlModel->getUrl('*/*/index', ['_secure' => true]);
                        //     $resultRedirect->setUrl($this->_redirect->success($url));
                        // } else {
                        //     $this->session->setCustomerDataAsLoggedIn($customer);
                        //     $this->messageManager->addMessage($this->getMessageManagerSuccessMessage());
                        //     $requestedRedirect = $this->accountRedirect->getRedirectCookie();
                        //     if (!$this->scopeConfig->getValue('customer/startup/redirect_dashboard') && $requestedRedirect) {
                        //         $resultRedirect->setUrl($this->_redirect->success($requestedRedirect));
                        //         $this->accountRedirect->clearRedirectCookie();
                        //         return $resultRedirect;
                        //     }
                        //     $resultRedirect = $this->accountRedirect->getRedirect();
                        // }



                        $this->_customerSession->setCustomerDataAsLoggedIn($customer);
                            
                    } catch (StateException $e) {
                        $url = $this->urlModel->getUrl('customer/account/forgotpassword');
                        // @codingStandardsIgnoreStart
                        $message = __(
                            'There is already an account with this email address. If you are sure that it is your email address, <a href="%1">click here</a> to get your password and access your account.',
                            $url
                        );
                        // @codingStandardsIgnoreEnd
                        $this->messageManager->addError($message);
                    } catch (InputException $e) {
                        $this->messageManager->addError($this->escaper->escapeHtml($e->getMessage()));
                        foreach ($e->getErrors() as $error) {
                            $this->messageManager->addError($this->escaper->escapeHtml($error->getMessage()));
                        }
                    } catch (LocalizedException $e) {
                        $this->messageManager->addError($this->escaper->escapeHtml($e->getMessage()));
                    }  catch (\Exception $e) {
                        $this->messageManager->addExceptionMessage($e, __('We can\'t save the customer.'));
                    }
            
                    $sellerId=$customer->getId();
                    if ($sellerId==NULL) {
                        $resultRedirect->setPath('marketplace/');
                        return $resultRedirect;
                    }


                    $status = $this->_objectManager->get('Webkul\Marketplace\Helper\Data')->getIsPartnerApproval() ? 0 : 1;
                            
                    if (isset($fields['is_seller']) && $fields['is_seller']) {
                        $autoId = 0;
                        $subId=[];
                        $categoryload = $this->_objectManager->create('Magento\Catalog\Model\Category')->load(2);
                        $subcats = $categoryload->getChildrenCategories();

                        if (!empty($subcats)) {
                            foreach ($subcats as $subcat) {
                            $subId[]=$subcat->getId();
                            }
                        }
                            
                        //array_push($subId,$fields['seller_category']);
                        $subIds = implode (", ", $subId);

                        $sellerModel = $this->_objectManager->create('Webkul\Marketplace\Model\Seller');
                        $collection = $sellerModel
                        ->getCollection()
                        ->addFieldToFilter('seller_id', $sellerId);

                        foreach ($collection as $value) {
                            $autoId = $value->getId();
                        }

                        $value = $sellerModel->load($autoId);
                        $value->setData('is_seller', $status);
                        $value->setData('shop_title', $fields['profileurl']);
                        $value->setData('shop_url', $Sellerurl);
                        $value->setData('seller_website', $fields['website']);
                        $value->setData('contact_number', $fields['telephone']);
                        $value->setData('country_pic', $fields['country']);
                        //$value->setData('city_pic', $fields['city']);
                        $value->setData('company_locality', $fields['company']);
                        $value->setData('seller_id', $sellerId);
                        //$value->setData('allowed_categories',$subIds);
                        $value->setCreatedAt($this->_date->gmtDate());
                        $value->setUpdatedAt($this->_date->gmtDate());
                        $value->setAdminNotification(1);
                        $value->setAttachment(implode(',',$attacheData));
                        $value->save();
                        try {
                            if (!empty($errors)) {
                                foreach ($errors as $message) {
                                    $this->messageManager->addError($message);
                                }
                            } else {
                                if ($status) {
                                    // // clear cache
                                    // $this->_objectManager->get(
                                    //     'Webkul\Marketplace\Helper\Data'
                                    // )->clearCache();
                                    $this->messageManager->addSuccess(
                                        __('Congratulations! Your seller account is created.')
                                    );
                                } else {
                                    $this->messageManager->addSuccess(
                                        __('Application submitted successfully.')
                                    );
                                }
                            }

                            return $this->resultRedirectFactory->create()->setPath(
                                'marketplace',
                                ['_secure' => $this->getRequest()->isSecure()]
                            );
                        } catch (\Exception $e) {
                            $this->messageManager->addException(
                                $e,
                                __('We can\'t save the seller.')
                            );
                        }

                        return $this->resultRedirectFactory->create()->setPath(
                            'marketplace',
                            ['_secure' => $this->getRequest()->isSecure()]
                        );
                    } else {
                        $this->messageManager->addError(
                            __('Please confirm that you want to become seller.')
                        );

                        return $this->resultRedirectFactory->create()->setPath(
                            'sell',
                            ['_secure' => $this->getRequest()->isSecure()]
                        );
                    }
                        

                } else {
                    $this->messageManager->addError(__('Shop URL already exist please set another.'));
                    return $this->resultRedirectFactory->create()->setPath('sell',['_secure' => $this->getRequest()->isSecure()]);
                }
               
            } catch (\Exception $e) {
                $this->messageManager->addError($e->getMessage());

                return $this->resultRedirectFactory->create()->setPath(
                    'sell',
                    ['_secure' => $this->getRequest()->isSecure()]
                );
            }
        } else {
              $this->messageManager->addError(
                __('Shop URL already exist please set another.')
            );
            return $this->resultRedirectFactory->create()->setPath(
                'marketplace/index/index',
                ['_secure' => $this->getRequest()->isSecure()]
            );
        }
     
    
        }
    

    /**
     * Make sure that password and password confirmation matched
     *
     * @param string $password
     * @param string $confirmation
     * @return void
     * @throws InputException
     */
    protected function checkPasswordConfirmation($password, $confirmation)
    {
        if ($password != $confirmation) {
            throw new InputException(__('Please make sure your passwords match.'));
        }
    }
}
