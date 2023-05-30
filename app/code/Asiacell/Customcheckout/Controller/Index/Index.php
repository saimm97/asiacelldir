<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\Customcheckout\Controller\Index;
use Magento\Quote\Model\QuoteFactory;
use Magento\Checkout\Model\Session as CheckoutSession;

class Index extends \Magento\Framework\App\Action\Action
{
    protected $_pageFactory;
    protected $quoteFactory;
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        CheckoutSession $checkoutSession,
        \Magento\Quote\Api\CartRepositoryInterface  $quoteFactory,
        \Magento\Framework\View\Result\PageFactory $pageFactory)
    {
        $this->_pageFactory = $pageFactory;
         $this->quoteFactory = $quoteFactory;
        $this->checkoutSession = $checkoutSession;
        return parent::__construct($context);
    }

    public function execute()
    {

        $om = \Magento\Framework\App\ObjectManager::getInstance();
            $customerSession = $om->get('Magento\Customer\Model\Session');
            $current_quote = $this->checkoutSession->getQuote();
            $current_quote = $this->quoteFactory->get($current_quote->getId());
            $firstname=$current_quote->getCustomerFirstname();
            $lastname=$current_quote->getCustomerLastname();
            $email=$current_quote->getCustomerEmail();
            /*shipping*/
            $sfname=$current_quote->getShippingAddress()->getFirstname();
            $slname=$current_quote->getShippingAddress()->getLastname();
            $semail=$current_quote->getShippingAddress()->getEmail();
            $steliphone=$current_quote->getShippingAddress()->getTelephone();
            if ($customerSession->isLoggedIn()) {
                $steliphone=$customerSession->getCustomer()->getMobileNumber();
            }
            // if(substr($steliphone,0,3) == '965'){
            //     $steliphone = substr($steliphone,3,strlen($steliphone));
            // }
            /*coupon code*/
            $coupon=$current_quote->getCouponCode();
            $discount = $current_quote->getBaseSubtotal() - $current_quote->getSubtotalWithDiscount();
            /*close coupon code*/
            $scity=$current_quote->getShippingAddress()->getCity();
                /*close*/
        
            if($current_quote && $sfname!='null' && $sfname!="")
            {
                $data = array('message'=>'true','mobilenumber'=> $steliphone,'sfname'=>$sfname,'slname'=>$slname,'semail'=>$semail,'mobilenumber'=>$steliphone,'scity'=>$scity,'couponcode'=>'','discount'=>'');

                if ($coupon != 'null' && $coupon != '') {
                    $data['couponcode'] = $coupon;
                    $data['discount'] = $discount;
                }
                echo json_encode($data);
            }
            elseif($customerSession->isLoggedIn()) {
                //print_r($customerSession->getCustomer()->getData());
               $firstname=$customerSession->getCustomer()->getFirstname();  // get  first Name  
               $lastname=$customerSession->getCustomer()->getLastname();  // get  Last Name  
               $email=$customerSession->getCustomer()->getEmail(); // get Email
               $mobilenumber=$customerSession->getCustomer()->getMobileNumber();  // get Mobile number
               // if(substr($mobilenumber,0,3) == '965'){
               //  $mobilenumber = substr($mobilenumber,3,strlen($mobilenumber));
               // }
               $CountryCode=$customerSession->getCustomer()->getCountryCode(); // get country code

               $data = array('message'=>'true','sfname' => $firstname,'slname'=>$lastname,'semail'=>$email,'mobilenumber'=> $mobilenumber,'scity'=>$scity,'couponcode' =>$coupon, 'discount' =>$discount);
               echo json_encode($data);
            }else 
            {
                $data = array('message'=>'false','couponcode' =>$coupon, 'discount' =>$discount);
                echo  json_encode($data);
            }
        exit();
        //return $this->_pageFactory->create();
    }
}