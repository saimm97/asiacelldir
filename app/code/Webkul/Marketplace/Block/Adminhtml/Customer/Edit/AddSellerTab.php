<?php
/**
 * Webkul Software.
 *
 * @category  Webkul
 * @package   Webkul_Marketplace
 * @author    Webkul
 * @copyright Copyright (c) Webkul Software Private Limited (https://webkul.com)
 * @license   https://store.webkul.com/license.html
 */

namespace Webkul\Marketplace\Block\Adminhtml\Customer\Edit;

use Magento\Customer\Controller\RegistryConstants;
use Magento\Ui\Component\Layout\Tabs\TabInterface;
use Magento\Backend\Block\Widget\Form;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Model\Auth\Session;
use Webkul\Marketplace\Model\SellerFactory;

/**
 * Customer account form block.
 */
class AddSellerTab extends Generic implements TabInterface
{
    /**
     * @var string
     */
    /*protected $_template = 'customfields/customer/button.phtml';*/

    /**
     * @var \Magento\Store\Model\System\Store
     */
    protected $_systemStore;

    /**
     *
     * @var string|null
     */
    protected $_dob = null;

    /**
     * @var \Magento\Framework\Registry
     */
    protected $_coreRegistry;

    /**
     * @var Magento\Directory\Model\ResourceModel\Country\CollectionFactory
     */
    protected $_country;

    /**
     * @var Session
     */
    protected $authSession;

    /**
     * @var SellerFactory
     */
    protected $sellerModel;

    /**
     * Construct
     *
     * @param \Magento\Backend\Block\Template\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Data\FormFactory $formFactory
     * @param \Magento\Store\Model\System\Store $systemStore
     * @param \Magento\Directory\Model\ResourceModel\Country\Collection $country
     * @param \Webkul\Marketplace\Block\Adminhtml\Customer\Edit $customerEdit
     * @param Session $authSession
     * @param SellerFactory $sellerModel
     * @param array $data
     */
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        \Magento\Store\Model\System\Store $systemStore,
        \Magento\Directory\Model\ResourceModel\Country\Collection $country,
        \Webkul\Marketplace\Block\Adminhtml\Customer\Edit $customerEdit = null,
        Session $authSession,
        SellerFactory $sellerModel = null,
        array $data = []
    ) {
        $this->_coreRegistry = $registry;
        $this->_systemStore = $systemStore;
        $this->_country = $country;
        $this->authSession = $authSession;
        $this->sellerModel = $sellerModel ?: \Magento\Framework\App\ObjectManager::getInstance()
            ->create(SellerFactory::class);
        $this->customerEdit = $customerEdit ?: \Magento\Framework\App\ObjectManager::getInstance()
            ->create(\Webkul\Marketplace\Block\Adminhtml\Customer\Edit::class);
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * Get customer id
     *
     * @return string|null
     */
    public function getCustomerId()
    {
        return $this->_coreRegistry->registry(RegistryConstants::CURRENT_CUSTOMER_ID);
    }

    /**
     * Get tab label
     *
     * @return \Magento\Framework\Phrase
     */
    public function getTabLabel()
    {
        return __('Do You Want To Make This Customer As Seller ?');
    }

    /**
     * Get Tab title
     *
     * @return \Magento\Framework\Phrase
     */
    public function getTabTitle()
    {
        return __('Do You Want To Make This Customer As Seller ?');
    }

    /**
     * Can show tab
     *
     * @return bool
     */
    public function canShowTab()
    {
        $coll = $this->customerEdit->getMarketplaceUserCollection();
        $isSeller = false;
        foreach ($coll as $row) {
            $isSeller = $row->getIsSeller();
        }
        if ($this->getCustomerId() && $isSeller) {
            return false;
        }

        return true;
    }

    /**
     * Get current admin user
     *
     * @return string|null
     */
    public function getCurrentAdminUser()
    {
        return $this->authSession->getUser()->getUsername();
    }

    /**
     * Is hidden
     *
     * @return bool
     */
    public function isHidden()
    {
        $coll = $this->customerEdit->getMarketplaceUserCollection();
        $isSeller = false;
        foreach ($coll as $row) {
            $isSeller = $row->getIsSeller();
        }
        if ($this->getCustomerId() && $isSeller) {
            return true;
        }

        return false;
    }

    /**
     * Is Approve hidden
     *
     * @return bool
     */
    public function isApproveHidden()
    {
        //$coll = $this->customerEdit->getMarketplaceUserCollection();
        $customerId = $this->getRequest()->getParam('id');
        $coll = $this->sellerModel->create()
            ->getCollection()
            ->addFieldToFilter('seller_id', $customerId)
            ->addFieldToFilter('is_verify', 1);

        $isVerifySeller = false;
        foreach ($coll as $row) {
            $isVerifySeller = $row->getIsVerify();
        }
        if ($this->getCustomerId() && $isVerifySeller) {
            return true;
        }

        return false;
    }

    /**
     * Tab class getter.
     *
     * @return string
     */
    public function getTabClass()
    {
        return '';
    }

    /**
     * Return URL link to Tab content.
     *
     * @return string
     */
    public function getTabUrl()
    {
        return '';
    }

    /**
     * Tab should be loaded trough Ajax call.
     *
     * @return bool
     */
    public function isAjaxLoaded()
    {
        return false;
    }

    /**
     * Init form
     *
     * @return void
     */
    public function initForm()
    {
        if (!$this->canShowTab()) {
            return $this;
        }
        /**@var \Magento\Framework\Data\Form $form */
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('marketplace_');
        $htmlIdPrefix = $form->getHtmlIdPrefix();
        $fieldset = $form->addFieldset(
            'base_fieldset',
            ['legend' => __('Do You Want To Make This Customer As Seller ?')]
        );

        $partner = $this->customerEdit->getSellerInfoCollection();
        $coll = $this->customerEdit->getMarketplaceSellerCollection();
        $profileurl = '';
        foreach ($coll as $row) {
            $profileurl = $row->getShopUrl();
        }

        $fieldset->addField(
            'profileurl',
            'text',
            [
                'name' => 'profileurl',
                'data-form-part' => $this->getData('target_form'),
                'label' => __('Shop Url'),
                'title' => __('Shop Url'),
                'value' => $profileurl,
            ]
        );
        /* $fieldset->addField(
            'is_seller_verify1',
            'checkbox',
            [
                'name' => 'is_seller_verify1',
                'data-form-part' => $this->getData('target_form'),
                'label' => __('Verify Seller'),
                'title' => __('Verify Seller'),
                'onchange' => 'this.value = this.checked;',
                'checked'=> (!$this->isApproveHidden() ? '':'checked'),
                'disabled' => (!$this->isApproveHidden() ? '':'disabled')
            ]
        ); */

        $fieldset->addField(
            'is_seller_verify',
            'select',
            [
                'name' => 'is_seller_verify',
                'data-form-part' => $this->getData('target_form'),
                'label' => __('Verify Seller'),
                'title' => __('Verify Seller'),
                'values' => [0 => __('Select'), 1 => __('Verify'), 2 => __('Reject')],
                'value' => $partner['is_verify'],
            ]
        );
        $fieldset->addField(
            'reject_comment',
            'textarea',
            [
                'name' => 'reject_comment',
                'data-form-part' => $this->getData('target_form'),
                'label' => __('Reject Comments'),
                'title' => __('Reject Comments'),
                'value' => $partner['reject_comment'],
            ]
        );
        $adminUsers=['admin'];

        if ($this->isApproveHidden() && in_array($this->getCurrentAdminUser(), $adminUsers)) {
            $fieldset->addField(
                'is_seller_add',
                'checkbox',
                [
                    'name' => 'is_seller_add',
                    'data-form-part' => $this->getData('target_form'),
                    'label' => __('Approve Seller'),
                    'title' => __('Approve Seller'),
                    'onchange' => 'this.value = this.checked;',
                ]
            );
        }

        $this->setChild(
            'form_after',
            $this->getLayout()->createBlock('Magento\Backend\Block\Widget\Form\Element\Dependence')
            ->addFieldMap("{$htmlIdPrefix}is_seller_verify",'is_seller_verify')
            ->addFieldMap("{$htmlIdPrefix}reject_comment",'reject_comment')
            ->addFieldMap("{$htmlIdPrefix}is_seller_add",'is_seller_add')
            ->addFieldDependence('reject_comment','is_seller_verify',2)
            ->addFieldDependence('is_seller_add','is_seller_verify',1)
        );
        
        
        $this->setForm($form);

        return $this;
    }

     /**
      * To html
      *
      * @return string
      */
    protected function _toHtml()
    {
        if ($this->canShowTab()) {
            $this->initForm();

            return parent::_toHtml();
        } else {
            return '';
        }
    }

    /**
     * Prepare the layout.
     *
     * @return $this
     */
    public function getFormHtml()
    {
        $html = parent::getFormHtml();
        $html .= $this->getLayout()->createBlock(
            \Webkul\Marketplace\Block\Adminhtml\Customer\Edit\Tab\AddSellerJs::class
        )->toHtml();

        return $html;
    }
}
