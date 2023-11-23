<?php
namespace Asiacell\Regions\Setup;

use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\UpgradeDataInterface;

class UpgradeData implements UpgradeDataInterface {

    public function upgrade(ModuleDataSetupInterface $setup, ModuleContextInterface $context)
    {
        $setup->startSetup();

        if (version_compare($context->getVersion(), '1.0.1', '<')) {
            $this->insertData($setup);
        }

        $setup->endSetup();
    }
    private function insertData(ModuleDataSetupInterface $setup)
    {
        $connection = $setup->getConnection();
        $tableName = $setup->getTable('directory_country_region_name');


        $data = [
            [1108, 'ar_SA', 'انبار'],
            [1109, 'ar_SA', 'بابل'],
            [1110, 'ar_SA', 'بغداد'],
            [1111, 'ar_SA', 'بصرة'],
            [1112, 'ar_SA', 'ذي قار'],
            [1113, 'ar_SA', 'ديالى'],
            [1114, 'ar_SA', 'كردستان العراق'],
            [1115, 'ar_SA', 'كربلاء'],
            [1116, 'ar_SA', 'ميسان'],
            [1117, 'ar_SA', 'المثنى'],
            [1118, 'ar_SA', 'نجف'],
            [1119, 'ar_SA', 'نينوى'],
            [1120, 'ar_SA', 'القادسية'],
            [1121, 'ar_SA', 'صلاح الدين'],
            [1122, 'ar_SA', 'كركوك'],
            [1123, 'ar_SA', 'أربيل'],
            [1124, 'ar_SA', 'ألسليمانية'],
            [1125, 'ar_SA', 'واسط'],
            [1126, 'ar_SA', 'دهوك'],
            [1108, 'ar_KW', 'ئەنبار'],
            [1109, 'ar_KW', 'بابل'],
            [1110, 'ar_KW', 'بەغداد'],
            [1111, 'ar_KW', 'بەصره'],
            [1112, 'ar_KW', 'ذي قار'],
            [1113, 'ar_KW', 'ديالى'],
            [1114, 'ar_KW', 'كردستان العراق'],
            [1115, 'ar_KW', 'کەربەلا'],
            [1116, 'ar_KW', 'ميسان'],
            [1117, 'ar_KW', 'اموسەننا'],
            [1118, 'ar_KW', 'نەجەف'],
            [1119, 'ar_KW', 'نينوى'],
            [1120, 'ar_KW', 'القادسية'],
            [1121, 'ar_KW', 'صەلاحەدین'],
            [1122, 'ar_KW', 'کەرکوک'],
            [1123, 'ar_KW', 'هەولێر'],
            [1124, 'ar_KW', 'سلێمانی'],
            [1125, 'ar_KW', 'واسط'],
            [1126, 'ar_KW', 'دهۆك'],
        ];

        $columns = ['region_id', 'locale', 'name'];

        $connection->insertArray($tableName, $columns, $data);
    }


}
