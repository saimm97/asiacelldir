<?php

namespace Asiacell\Avatar\Block\Form;

use Asiacell\Avatar\Helper\Data as CustomerAvatarHelper;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Block\Form\Edit as CustomerFormEdit;
use Magento\Customer\Model\Session;
use Magento\Framework\App\ObjectManager;
use Asiacell\Avatar\Block\Attributes\Avatar as Avatar;
use Magento\Framework\View\Element\Template\Context;
use Magento\Newsletter\Model\SubscriberFactory;

/**
 * Class Edit for block additional data
 */
class Edit extends CustomerFormEdit
{
    /**
     * @var CustomerAvatarHelper
     */
    protected $customerAvatarHelper;
    protected $Avatar;
   public function __construct(Context $context, Session $customerSession, SubscriberFactory $subscriberFactory, CustomerRepositoryInterface $customerRepository, AccountManagementInterface $customerAccountManagement,Avatar $avatar, array $data = [])
   {
       parent::__construct($context, $customerSession, $subscriberFactory, $customerRepository, $customerAccountManagement, $data);
       $this->Avatar = $avatar;
   }

    /**
     * Get Avatar Url
     *
     * @return string
     */
    public function getAvatarUrl(): string
    {
        $customer = $this->getCustomer();

        if (!$customer->getId()) {
            return $this->getAvatarHelper()->getPlaceHolderAvatar();
        }

        if (!($customer->getCustomAttribute('avatar'))) {
            return $this->getAvatarHelper()->getPlaceHolderAvatar();
        }
        return $this->Avatar->getAvatarCurrentCustomer($customer->getCustomAttribute('avatar')->getValue());
    }

    /**
     * Get customer avatar helper
     *
     * @return CustomerAvatarHelper|mixed
     */
    public function getAvatarHelper()
    {
        if ($this->customerAvatarHelper === null) {
            $this->customerAvatarHelper = ObjectManager::getInstance()->get(CustomerAvatarHelper::class);
        }

        return $this->customerAvatarHelper;
    }
    public function defaultUrl()
    {
        $cutomerAvatarHelper = $this->getAvatarHelper();
        return $cutomerAvatarHelper->getPlaceHolderAvatar();
    }

    /**
     * Get avatar value from customer
     *
     * @return string
     */
    public function getAvatar(): string
    {
        $customer = $this->getCustomer();

        return $customer->getCustomAttribute('avatar')
            ? $customer->getCustomAttribute('avatar')->getValue()
            : '';
    }
}
