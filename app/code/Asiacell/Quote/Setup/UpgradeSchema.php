<?php

namespace Asiacell\Quote\Setup;

use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UpgradeSchemaInterface;

class UpgradeSchema implements UpgradeSchemaInterface
{
    public function upgrade(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        if (version_compare($context->getVersion(), "1.0.2") < 0) {
            $quoteTable = $setup->getTable('quote');
            $setup->getConnection()->addColumn(
                $quoteTable,
                'voucher_code',
                [
                    'type' => \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
                    'nullable' => true,
                    'default' => null,
                    'comment' => 'Voucher Code',
                ]
            );

            $setup->getConnection()->addColumn(
                $quoteTable,
                'voucher_discount',
                [
                    'type' => \Magento\Framework\DB\Ddl\Table::TYPE_DECIMAL,
                    'nullable' => true,
                    'default' => 0.00,
                    'scale' => 2,
                    'precision' => 10,
                    'comment' => 'Voucher Discount',
                ]
            );

            $setup->endSetup();
        }
    }
}
