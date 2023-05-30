<?php
namespace Asiacell\Customcheckout\Controller\Index;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Governcityselection extends \Magento\Framework\App\Action\Action
{
    const AR_STORE_ID = 'store_settings/store_settings/ar_store_id';
    protected $storeManager;
    protected $helper;
    protected $resourceConnection;    
    private $jsonResultFactory;
    protected $scopeConfig;
    
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\Controller\Result\JsonFactory $jsonResultFactory,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        ResourceConnection $resourceConnection)
    {
        $this->jsonResultFactory = $jsonResultFactory;
        $this->storeManager = $storeManager; 
        $this->scopeConfig = $scopeConfig;
        $this->resourceConnection = $resourceConnection;
        return parent::__construct($context);
    }

    public function execute()
    {
        $store_id = $this->storeManager->getStore()->getId();
        $lang_code = 'en';
        $ar_store_id =  $this->scopeConfig->getValue(self::AR_STORE_ID,ScopeInterface::SCOPE_STORE,$this->storeManager->getStore()->getId()); 
        if($store_id == $ar_store_id){
            $lang_code = 'ar';
        }
        $cityoptions = [['value' => "", 'label' => __('Select City')]];
        $request = $this->getRequest()->getParams();
        
        $customColumnValue = $request['dataValue'];
        $customColumnLabel = $request['dataLabel'];
        $connection = $this->resourceConnection->getConnection(); 
        $govquery = "SELECT id FROM governorate_city where lang_code = '$lang_code' AND type = 'WAT_ADDR_GOVERNORATE' AND value = '$customColumnValue' AND displaytext = '$customColumnLabel'";
        $governorateId = $connection->fetchOne($govquery);
        
        $govcityquery = "SELECT * FROM governorate_city where lang_code = '$lang_code' AND type = 'WAT_ADDR_AREA' AND parentid = '$governorateId'";
        $governoratecityCollection = $connection->fetchAll($govcityquery);
        foreach ($governoratecityCollection as $governoratecity) {
                $option = [
                    'value' => $governoratecity['value'],
                    'label' => $governoratecity['displaytext']
                ];
                $cityoptions[] =  $option;
            }
        
        $respMsg = 'success';
        $jsonArray['cityoptions'] = $cityoptions;
        $jsonArray['message'] = $respMsg;
        $result = $this->jsonResultFactory->create();
        $result->setData($jsonArray);
        return $result;
    }
}