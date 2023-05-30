<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\Customcheckout\Controller\Index;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;

class CustomerCouponList extends \Magento\Framework\App\Action\Action
{
    protected $customer;
    protected $_objectManager;
    protected $_pageFactory;
    /**
     * Sales quote repository
     *
     * @var \Magento\Quote\Api\CartRepositoryInterface
     */
    protected $quoteRepository;
    protected $cart;
    protected $checkoutSession;

    /**
     * Coupon factory
     *
     * @var \Magento\SalesRule\Model\CouponFactory
     */
    protected $couponFactory;

    /**
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Checkout\Model\Session $checkoutSession
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Framework\Data\Form\FormKey\Validator $formKeyValidator
     * @param \Magento\Checkout\Model\Cart $cart
     * @param \Magento\SalesRule\Model\CouponFactory $couponFactory
     * @param \Magento\Quote\Api\CartRepositoryInterface $quoteRepository
     * @codeCoverageIgnore
     */
     public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Checkout\Model\Cart $cart,
        \Magento\Quote\Api\CartRepositoryInterface  $quoteFactory,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        \Magento\Customer\Model\Session $customer,
        \Magento\Framework\ObjectManagerInterface $objectmanager,
        \Magento\SalesRule\Model\CouponFactory $couponFactory)
    {
        $this->_pageFactory = $pageFactory;
        $this->quoteRepository = $quoteFactory;
        $this->checkoutSession = $checkoutSession;
        $this->cart=$cart;
        $this->customer = $customer;
        $this->_objectManager = $objectmanager;
        $this->couponFactory = $couponFactory;
        return parent::__construct($context);
    }

    public function execute()
    {
      try{
        $customerId = "";
        $msisdn = "";
        //$objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $customerFactory = $this->_objectManager->get('\Magento\Customer\Model\CustomerFactory')->create();        
        $customer = $this->customer;         
        $customerId = $customer->getId();
        $customer = $customerFactory->load($customerId);
        $msisdn = $customer->getMobileNumber();        
            $data = array();                  
            $jsonArray = array();
            $respMsg  = "";
            $respCode = 0;
            $respText = "fail";  
            $connection = $this->_objectManager->get('Magento\Framework\App\ResourceConnection')->getConnection('\Magento\Framework\App\ResourceConnection::DEFAULT_CONNECTION'); 
            /*coupon code*/
            $rid=[];
            $cc = $connection->fetchAll("SELECT * FROM coupon_msisdn");
                 if ($cc) { 
                     foreach ($cc as $value) {                       
                         $rid[] = $value['rule_id'];
                 }
             }
            /*close*/           
            if(!isset($msisdn) or empty($msisdn)){                                                        
                $SalesRule = $this->_objectManager->create('Magento\SalesRule\Model\Rule');
                $getRules = $SalesRule->getCollection();
                $getRules->addFieldToFilter('is_active', 1);
                $activerulecoll = $getRules->getData();
                $i = 0;

                foreach ($activerulecoll as $rule) { 
                    if (in_array($rule['rule_id'], $rid)) {
                        continue;
                    }
                    $result = $connection->fetchAll("SELECT customer_group_id FROM salesrule_customer_group where customer_group_id IN(0,1) AND row_id = ".$rule['rule_id'] );
                    if ($result) { 
                        $data[$i]['name'] = $rule['name'];
                        $data[$i]['description'] = $rule['description'];
                        $data[$i]['code'] = $rule['code'];
                        $data[$i]['rule_id'] = $rule['rule_id'];
                        $i++;
                    }
                }
                if(!empty($data))
                {
                    $jsonArray['data'] = array_values($data);
                    $jsonArray['status'] = "success";
                    $jsonArray['status_code'] = 200;
                }else{
                    $jsonArray['data'] = null;
                    $jsonArray['status'] = "failure";
                    $jsonArray['status_code'] = 0;
                }
              
            }else{
                // Get MSISDN             
                 $msisdn = $customer->getMobileNumber();
                 $result = $connection->fetchAll("SELECT * FROM coupon_msisdn where msisdn = ".$msisdn);
                 if ($result) { 
                     foreach ($result as $value) {                       
                         $ruleId = $value['rule_id'];
                                                     
                         $SalesRule = $this->_objectManager->create('Magento\SalesRule\Model\Rule');
                            $getRules = $SalesRule->getCollection();
                            $getRules->addFieldToFilter('is_active', 1);
                            $activerulecoll = $getRules->getData();
                            $i = 0;
                            foreach ($activerulecoll as $rule) {                                
                                if (($rule['rule_id'] == $ruleId) && ($rule['is_active'] == 1)) {
                                    $data[$i]['name'] = $rule['name'];
                                    $data[$i]['description'] = $rule['description'];
                                    $data[$i]['code'] = $rule['code'];
                                    $data[$i]['rule_id'] = $rule['rule_id'];
                                                                        
                                }
                                $i++;
                            }
                            $jsonArray['data'] = array_values($data);
                            $jsonArray['status'] = "success";
                            $jsonArray['status_code'] = 200;
                         }
                 }else{
                        $SalesRule = $this->_objectManager->create('Magento\SalesRule\Model\Rule');
                        $getRules = $SalesRule->getCollection();
                        $getRules->addFieldToFilter('is_active', 1);
                        $activerulecoll = $getRules->getData();
                        $i = 0;
                        foreach ($activerulecoll as $rule) {
                            $result = $connection->fetchAll("SELECT customer_group_id FROM salesrule_customer_group where customer_group_id IN(0,1) AND row_id = ".$rule['rule_id'] );
                            if ($result) {
                                $data[$i]['name'] = $rule['name'];
                                $data[$i]['description'] = $rule['description'];
                                $data[$i]['code'] = $rule['code'];
                                $data[$i]['rule_id'] = $rule['rule_id'];
                                $i++;
                            }
                        }
                        if(!empty($data))
                        {
                            $jsonArray['data'] = array_values($data);
                            $jsonArray['status'] = "success";
                            $jsonArray['status_code'] = 200;
                        }else{
                            $jsonArray['data'] = null;
                            $jsonArray['status'] = "failure";
                            $jsonArray['status_code'] = 0;
                        }
                      }
                                              
            }           
            
        } catch (\Exception $e) {
            $jsonArray['data'] = null;
            $jsonArray['message'] = $e->getMessage();
            $jsonArray['status'] =  "failure";
            $jsonArray['status_code'] =  201;           
        }
        $this->getResponse()->setBody(json_encode($jsonArray))->sendResponse();
        die;
    }
        
} 

