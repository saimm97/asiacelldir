<?php
namespace Asiacell\Slider\Setup;

use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UpgradeSchemaInterface;

/**
 * Upgrade the Sales_Order Table to remove extra field
 */
class UpgradeSchema implements UpgradeSchemaInterface
{

    public function upgrade(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        if (version_compare($context->getVersion(), '1.0.1', '<')) {
			$setup->getConnection()->changeColumn(
				$setup->getTable('asiacell_slider'),
				'icon',
				'mobile_image',
				[
					'type'     => \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
					'length'   => null,
					'nullable' => true,
					'comment'  => 'Mobile Image'
				]
			);
			$setup->getConnection()->changeColumn(
				$setup->getTable('asiacell_slider'),
				'content',
				'sort_order',
				[
					'type'     => \Magento\Framework\DB\Ddl\Table::TYPE_INTEGER,
					'length'   => null,
					'nullable' => true,
					'comment'  => 'Sort Order'
				]
			);
        }
        if (version_compare($context->getVersion(), '1.0.2', '<')) {
			$dbTable = $setup->getTable('asiacell_slider');
            $setup->getConnection()->addColumn(
                $dbTable,
                'banner_link',
                [
                    'type'     => \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
					'length'   => null,
					'nullable' => true,
					'comment'  => 'Banner Link'
                ]
            );
        }
    }
}