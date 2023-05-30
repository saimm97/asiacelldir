<?php
namespace Asiacell\Customcheckout\Model\Config\Source;

use Asiacell\GovernorateCity\Model\GovernorateCityFactory;
use Magento\Framework\App\ResourceConnection;

class City extends \Magento\Eav\Model\Entity\Attribute\Source\AbstractSource implements \Magento\Framework\Option\ArrayInterface {

    protected $governorateCityFactory;
    protected $_options;
    protected $storeManager;
    protected $helper;
    protected $resourceConnection;    

    public function __construct(  GovernorateCityFactory $governorateCityFactory, \Magento\Store\Model\StoreManagerInterface $storeManager,  \Asiacell\Onboarding\Helper\Data $helper,  ResourceConnection $resourceConnection) {
        $this->governorateCityFactory = $governorateCityFactory;
        $this->storeManager = $storeManager; 
        $this->helper = $helper;
        $this->resourceConnection = $resourceConnection;
    }

    public function toOptionArray() {
        if (!$this->_options) {
            $this->_options = [['value' => "", 'label' => __('Select City')]];

            $store_id = $this->storeManager->getStore()->getId();
            $lang_code = 'en';
            $ar_store_id =  $this->helper->getArStoreId(); 
            if($store_id == $ar_store_id){
                $lang_code = 'ar';
            }
            // $governoratecityCollection = $this->governorateCityFactory
            //     ->create()
            //     ->getCollection()
            //     ->addFieldToFilter('lang_code', ['eq' => $lang_code])
            //     ->addFieldToFilter('type', ['eq' => 'WAT_ADDR_AREA'])
            //     ->getData();
            $connection = $this->resourceConnection->getConnection(); 
            $query = "SELECT * FROM governorate_city where lang_code = '$lang_code' AND type = 'WAT_ADDR_AREA'";
            $governoratecityCollection = $connection->fetchAll($query);
         
            foreach ($governoratecityCollection as $governoratecity) {
                $option = [
                    'value' => $governoratecity['value'],
                    'label' => $governoratecity['displaytext']
                ];
                $this->_options[] =  $option;
            } 
            
        }
        return $this->_options;
    }

    public function getAllOptions() {

        if (!$this->_options) {
            $this->_options = [['value' => "", 'label' => __('Select City')]];
            $store_id = $this->storeManager->getStore()->getId();
            $lang_code = 'en';
            $ar_store_id =  $this->helper->getArStoreId(); 
            if($store_id == $ar_store_id){
                $lang_code = 'ar';
            }
            // $governoratecityCollection = $this->governorateCityFactory
            //     ->create()
            //     ->getCollection()
            //     ->addFieldToFilter('lang_code', ['eq' => $lang_code])
            //     ->addFieldToFilter('type', ['eq' => 'WAT_ADDR_AREA'])
            //     ->getData();
            // $connection = $this->resourceConnection->getConnection();       
            // $table = $connection->getTableName('ana_governorate_city');      
            // $query = "SELECT * FROM $table where lang_code = '$lang_code' AND type = 'WAT_ADDR_AREA'";
            // $governoratecityCollection = $connection->fetchAll($query);
            $connection = $this->resourceConnection->getConnection(); 
            $query = "SELECT * FROM governorate_city where lang_code = '$lang_code' AND type = 'WAT_ADDR_AREA'";
            $governoratecityCollection = $connection->fetchAll($query);
         
            foreach ($governoratecityCollection as $governoratecity) {
                $option = [
                    'value' => $governoratecity['value'],
                    'label' => $governoratecity['displaytext']
                ];
                $this->_options[] =  $option;
            } 
        }
        return $this->_options;
    }
}