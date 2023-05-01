<?php 
namespace Asiacell\Slider\Setup;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\DB\Ddl\Table;

class InstallSchema implements \Magento\Framework\Setup\InstallSchemaInterface{
    public function install(SchemaSetupInterface $setup,ModuleContextInterface $context){
        $setup->startSetup();
        $conn = $setup->getConnection();
        $tableName = $setup->getTable('asiacell_slider');
        if($conn->isTableExists($tableName) != true){
            $table = $conn->newTable($tableName)
                ->addColumn(
	                    'id',
	                    Table::TYPE_INTEGER,
	                    null,
	         			['identity'=>true,'unsigned'=>true,'nullable'=>false,'primary'=>true]
                    )
                ->addColumn(
	                    'image',
	                    Table::TYPE_TEXT,
	                    500,
	                    ['nullable'=>true]
                    )
				->addColumn(
	                    'icon',
	                    Table::TYPE_TEXT,
	                    500,
	                    ['nullable'=>true]
                    )
                ->addColumn(
	                    'title',
	                    Table::TYPE_TEXT,
	                    255,
	                    ['nullable'=>true]
                    )                
				->addColumn(
	                    'content',
	                    Table::TYPE_TEXT,
	                    255,
	                    ['nullable'=>true]
                    )
				->addColumn(
	                    'store_id',
	                    Table::TYPE_TEXT,
	                    255,
	                    ['nullable'=>true]
                    )
				->addColumn(
	                    'status',
	                    Table::TYPE_SMALLINT,
	                    null,
	                    [ 'nullable' => false, 'default' => 0]
                    )
                ->addColumn(
		            'created_at',
		            Table::TYPE_TIMESTAMP,
		            null,
		            ['nullable' => false,'default' => Table::TIMESTAMP_INIT]
		        );
            $conn->createTable($table);
        }     
        
        $setup->endSetup();
    }
}
 ?>