<?php
declare(strict_types=1);

namespace Asiacell\Customcheckout\Setup;

use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute\SetFactory as AttributeSetFactory;
use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;

class InstallData implements InstallDataInterface
{

    private $eavConfig;
    /**
     * Customer setup factory
     *
     * @var \Magento\Customer\Setup\CustomerSetupFactory
     */
    private $customerSetupFactory;

    /**
     * @var AttributeSetFactory
     */
    private $attributeSetFactory;

    /**
     * @param CustomerSetupFactory $customerSetupFactory
     * @param AttributeSetFactory $attributeSetFactory
     */
    public function __construct(
        Config $eavConfig,
        \Magento\Customer\Setup\CustomerSetupFactory $customerSetupFactory,
        AttributeSetFactory $attributeSetFactory
    ) 
    {
        $this->eavConfig            = $eavConfig;
        $this->customerSetupFactory = $customerSetupFactory;
        $this->attributeSetFactory = $attributeSetFactory;
    }

    /**
     * Upgrades data for the SocialLogin module
     *
     * @param ModuleDataSetupInterface $setup
     * @param ModuleContextInterface   $context
     */
    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context): void
    {
        $setup->startSetup();
        $customerSetup = $this->customerSetupFactory->create(['setup' => $setup]);   
        $customerSetup->addAttribute('customer_address', 'governorate', [
            'type' => 'text',
            'input' => 'select',
            'label' => 'Governorate',
            'visible' => true,
            'required' => false,
            'user_defined' => true,
            'system'=> false,
            'group'=> 'General',
            'sort_order' => 130,
            'global' => true,
            'visible_on_front' => true,
            'global' => true,
            'source' => 'Asiacell\Customcheckout\Model\Config\Source\Governorate'
        ]);       

        $customAttribute = $this->eavConfig->getAttribute('customer_address', 'governorate');
    
        $customAttribute->setData(
            'used_in_forms',
            ['adminhtml_customer_address','customer_address_edit','customer_register_address'] 
        );
        $customAttribute->save();

        $customerSetup->addAttribute('customer_address', 'area_city', [
            'type' => 'text',
            'input' => 'select',
            'label' => 'City',
            'visible' => true,
            'required' => false,
            'user_defined' => true,
            'system'=> false,
            'group'=> 'General',
            'sort_order' => 140,
            'global' => true,
            'visible_on_front' => true,
            'global' => true,
            'source' => 'Asiacell\Customcheckout\Model\Config\Source\City'
        ]);       

        $customAttribute = $this->eavConfig->getAttribute('customer_address', 'area_city');

        $customAttribute->setData(
            'used_in_forms',
            ['adminhtml_customer_address','customer_address_edit','customer_register_address'] 
        );
        $customAttribute->save();

        $customerSetup->addAttribute('customer_address', 'avenu', [
            'type' => 'text',
            'label' => 'Avenu',
            'input' => 'text',
            'required' => 0,
            'sort_order' => 150,
            'visible' => 1,
            'system' => 0,
            'position' => 150,
            'user_defined' => true,
            'group'=> 'General',
            'global' => true                
        ]);

        $customAttribute = $this->eavConfig->getAttribute('customer_address', 'avenu');

        $customAttribute->setData(
            'used_in_forms',
            ['adminhtml_customer_address','customer_address_edit','customer_register_address'], //list of forms where you want to display the custom attribute
            );
        $customAttribute->save();
        $setup->endSetup();
    }

}
