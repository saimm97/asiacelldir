<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\Customcheckout\Controller\Index;
use Magento\Quote\Model\QuoteFactory;
use Magento\Checkout\Model\Session as CheckoutSession;
class Customerquote extends \Magento\Framework\App\Action\Action
{
    protected $_pageFactory;
    protected $quoteFactory;
    //protected $request;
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
               $firstname = $this->getRequest()->getPost('firstname');
               $lastname = $this->getRequest()->getPost('lastname'); 
                $email = $this->getRequest()->getPost('email');
               $telephone = $this->getRequest()->getPost('telephone');
               $current_quote = $this->checkoutSession->getQuote();
                $current_quote = $this->quoteFactory->get($current_quote->getId());
                //print_r(get_class_methods($current_quote->getShippingAddress()));
                $current_quote->getCustomer()->setFirstname($firstname);
                $current_quote->getCustomer()->setLastname($lastname);
                $current_quote->getCustomer()->setEmail($email);
                $current_quote->setCustomerEmail($email);

                //echo "<pre>";
                //print_r(get_class_methods($current_quote->getShippingAddress()));
                $current_quote->getShippingAddress()->setFirstname($firstname);
                $current_quote->getShippingAddress()->setLastname($lastname);
                $current_quote->getShippingAddress()->setEmail($email);
                $current_quote->getShippingAddress()->setTelephone($telephone);
                $current_quote->getShippingAddress()->setCity('Kuwait');
                $current_quote->getShippingAddress()->save();
                /*billing address*/
                $current_quote->getBillingAddress()->setFirstname($firstname);
                $current_quote->getBillingAddress()->setLastname($lastname);
                $current_quote->getBillingAddress()->setEmail($email);
                $current_quote->getBillingAddress()->setTelephone($telephone);
                $current_quote->getBillingAddress()->setCity('Kuwait');
                //$current_quote->getBillingAddress()->save();
                /*close*/
               // echo $current_quote->getCustomer()->getEmail().'---'
                if($current_quote->save() && $current_quote->getBillingAddress()->save() && $current_quote->getShippingAddress()->save())
                {
                   
                   //$this->quoteFactory->save($current_quote);
                    echo 'false';
                }
                else
                {
                    echo 'true';
                }

       exit();
    }
}
