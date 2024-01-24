<?php
namespace Asiacell\Preorder\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Email extends \Magento\Framework\App\Helper\AbstractHelper
{
    const EMAIL_TEMPLATE = 'asiacell_preorder_settings/asiacell_preorder_config/email_template';

    const EMAIL_SENDER = 'trans_email/ident_support/email';
    const EMAIL_SENDER_NAME = 'trans_email/ident_support/name';

    protected $inlineTranslation;
    protected $transportBuilder;
    protected $_scopeConfig;
    private $storeManager;
    private $logger;
    protected $productRepository;

    public function __construct(
        Context $context,
        StateInterface $inlineTranslation,
        TransportBuilder $transportBuilder,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Webkul\MpAssignProduct\Helper\Data $mpHelper
    ) {
        $this->inlineTranslation = $inlineTranslation;
        $this->transportBuilder = $transportBuilder;
        $this->_scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
        $this->productRepository = $productRepository;
        $this->mpHelper=$mpHelper;
    }

    public function sendEmail($params,$ProductDetails)
    {
        $this->logger->debug('preorder sendEmail start');
        $_productsku=$params['selected_product_sku'];
        $this->sendSellerEmail($_productsku,$ProductDetails);
        $storeId = $this->getStoreId();
        $toEmail = $params['email'];
        $customerName = $params['first_name'].' '.$params['last_name'];
        $senderemail = $this->_scopeConfig->getValue(
            self::EMAIL_SENDER,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $sendername = $this->_scopeConfig->getValue(
            self::EMAIL_SENDER_NAME,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $sender = ['name' => 'Sales', 'email' => $senderemail];
        $this->logger->debug('customerName == '.$customerName);
        $data = ['customer_name' => $customerName];
        $this->logger->debug('toEmail == '.$toEmail);

        $this->inlineTranslation->suspend();
        
        $template = $this->_scopeConfig->getValue(
            self::EMAIL_TEMPLATE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        $this->logger->debug('template id == '.$template);
        $this->logger->debug('sender == '.print_r($sender,1));
        $transport = $this->transportBuilder
            ->setTemplateIdentifier($template)
            ->setTemplateOptions([
                'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                'store' => $storeId
            ])
            ->setTemplateVars($data)
            ->setFrom($sender)
            ->addTo($toEmail)
            ->getTransport();
        $this->logger->debug('customer_name == '.$customerName);
        try {
            $this->logger->debug('customer_name1 == '.$customerName);
            $transport->sendMessage();
            $this->logger->debug('customer_name2 == '.$customerName);
        } catch (\Exception $e) {
            $this->logger->critical($e->getMessage());
        }
        $this->inlineTranslation->resume();
        $this->logger->debug('preorder sendEmail end');
    }

    public function getStoreId()
    {
        return $this->storeManager->getStore()->getId();
    }
    public function sendSellerEmail($_productsku,$ProductDetails)
    {  
        $this->logger->debug('preorder seller sendEmail start');
        $_product = $this->productRepository->get($_productsku);
        if ($_product) { 
        $productId=$_product->getData('entity_id');
        $productName=$_product->getData('name');
        $sellerId=$this->mpHelper->getSellerIdByProductId($productId);
        $sellerDetails=$this->mpHelper->getSellerInfo($sellerId);
        $this->logger->debug('preorder sellerDetails sendEmail start');
        try {
        $sellerEmail=$sellerDetails->getEmail();
        $sellerName=$sellerDetails->getFirstname().$sellerDetails->getLastname();
        $ProDetails=''; //print_r(json_decode($ProductDetails,true)); exit();
        if ($_product->getTypeId() == 'configurable') {
        $ProDetails=implode(', ', json_decode($ProductDetails,true));  
        }
        //echo "<pre>"; print_r($sellerDetails->getData()); exit();
        $storeId = $this->getStoreId();
        $templateVars = array(
                    'store' => $this->storeManager->getStore(),
                    'customer_name' => $sellerName,
                    'message'    => 'Preorder Request is shown for the product '.$productName." ".$ProDetails
                );

        $senderemail = $this->_scopeConfig->getValue(self::EMAIL_SENDER,ScopeInterface::SCOPE_STORE,$storeId);
        $from = array('email' => $senderemail, 'name' => 'Sales');
        $to = array($sellerEmail); 
        $senderemail = $this->_scopeConfig->getValue(self::EMAIL_SENDER,ScopeInterface::SCOPE_STORE,$storeId);
        $this->inlineTranslation->suspend(); 
        $transport = $this->transportBuilder->setTemplateIdentifier('asiacell_preorder_settings_asiacell_preorder_seller_email_template')->setTemplateOptions([
                'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                'store' => $storeId
            ])->setTemplateVars($templateVars)->setFrom($from)->addTo($to)->getTransport();
        try {
            $transport->sendMessage();
        } catch (\Exception $e) {
            $this->logger->critical($e->getMessage());
        }
        $this->inlineTranslation->resume();    
        $this->logger->debug('preorder sellerDetails sendEmail ends');
        } catch (Exception $e) {
           $this->_logger->info($e->getMessage());
        }
        return true; 
        }
        
        
    }

}
