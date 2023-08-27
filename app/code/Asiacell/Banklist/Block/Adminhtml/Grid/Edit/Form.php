<?php

namespace Asiacell\BAnklist\Block\Adminhtml\Grid\Edit;

/**
 * Adminhtml Add New Row Form.
 */
class Form extends \Magento\Backend\Block\Widget\Form\Generic
{
    /**
     * @var \Magento\Store\Model\System\Store
     */
    protected $_systemStore;

    /**
     * @param \Magento\Backend\Block\Template\Context $context,
     * @param \Magento\Framework\Registry $registry,
     * @param \Magento\Framework\Data\FormFactory $formFactory,
     * @param \Asiacell\BanklistModel\Status $options,
     */
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\FormFactory $formFactory,
        \Asiacell\Banklist\Model\Status $options,
        array $data = []
    ) {
        $this->_options = $options;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * Prepare form.
     *
     * @return $this
     */
    protected function _prepareForm()
    {
        $dateFormat = $this->_localeDate->getDateFormat(\IntlDateFormatter::SHORT);
        $model = $this->_coreRegistry->registry('row_data');
        $form = $this->_formFactory->create(
            ['data' => [
                            'id' => 'edit_form',
                            'enctype' => 'multipart/form-data',
                            'action' => $this->getData('action'),
                            'method' => 'post'
                        ]
            ]
        );

        $form->setHtmlIdPrefix('grid_');
        if ($model->getEntityId()) {
            $fieldset = $form->addFieldset(
                'base_fieldset',
                ['legend' => __('Edit Row Data'), 'class' => 'fieldset-wide']
            );
            $fieldset->addField('entity_id', 'hidden', ['name' => 'entity_id']);
        } else {
            $fieldset = $form->addFieldset(
                'base_fieldset',
                ['legend' => __('Add Row Data'), 'class' => 'fieldset-wide']
            );
        }

        $fieldset->addField(
            'Bank_Name',
            'text',
            [
                'name' => 'Bank_Name',
                'label' => __('Bank Name'),
                'id' => 'bank_name',
                'title' => __('Bank Name'),
                'class' => 'required-entry',
                'required' => true,
            ]
        );

        $fieldset->addField(
            'Bank_Code',
            'text',
            [
                'name' => 'Bank_Code',
                'label' => __('Bank Code'),
                'id' => 'bank_code',
                'title' => __('Bank Code'),
                'class' => 'required-entry',
                'required' => true,
            ]
        );

        $fieldset->addField(
            'Contact_Person',
            'text',
            [
                'name' => 'Contact_Person',
                'label' => __('Contact Person'),
                'id' => 'contact_person',
                'title' => __('Contact Person'),
                'class' => 'required-entry',
                'required' => true,
            ]
        );

        $fieldset->addField(
            'Sort_Order',
            'text',
            [
                'name' => 'Sort_Order',
                'label' => __('Sort Order'),
                'id' => 'sort_order',
                'title' => __('Sort Order'),
                'class' => 'required-entry validate-number',
                'required' => true,
            ]
        );
        $fieldset->addField(
            'Email',
            'text',
            [
                'name' => 'Email',
                'label' => __('Email'),
                'id' => 'email',
                'title' => __('Email'),
                'class' => 'required-entry validate-email',
                'required' => true,
            ]
        );

        $fieldset->addField(
            'Status',
            'select',
            [
                'name' => 'Status',
                'label' => __('Status'),
                'id' => 'status',
                'title' => __('Status'),
                'values' => ['0' => __('Disabled'), '1' => __('Enabled')],
                'class' => 'required-entry',
                'required' => true,
            ]
        );
        $form->setValues($model->getData());
        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
