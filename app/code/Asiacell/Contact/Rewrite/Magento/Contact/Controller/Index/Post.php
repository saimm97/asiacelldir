<?php
/**
 * Copyright ©  All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Asiacell\Contact\Rewrite\Magento\Contact\Controller\Index;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\CsrfAwareActionInterface;

class Post extends \Magento\Contact\Controller\Index\Post implements HttpPostActionInterface, CsrfAwareActionInterface
{
  	/**
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException 
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
    private $storeManager;
     /**
     * @var  \Magento\Framework\Mail\Template\TransportBuilder
     */
    private $_transportBuilder;
        /**
     * Constructor
     *
     * @param \Magento\Framework\App\Action\Context                 $context
     * @param \Magento\Contact\Model\ConfigInterface                $contactsConfig
     * @param \Magento\Contact\Model\MailInterface                  $mail
     * @param \Magento\Framework\App\Request\DataPersistorInterface $dataPersistor
     * @param \Asiacell\Contact\Helper\Data                         $helperdata
     * @param \Psr\Log\LoggerInterface|null                         $logger
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Contact\Model\ConfigInterface $contactsConfig,
        \Magento\Contact\Model\MailInterface $mail,
        \Magento\Framework\App\Request\DataPersistorInterface $dataPersistor,
        \Asiacell\Contact\Helper\Data $helperdata,
        \Psr\Log\LoggerInterface $logger = null,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder
    ) {
        parent::__construct($context, $contactsConfig, $mail, $dataPersistor, $logger);
        $this->helperdata = $helperdata;
        $this->storeManager = $storeManager; 
         $this->_transportBuilder = $transportBuilder;
    }

    /**
     * Post action
     */
    public function execute()
    {
        
        $isEnabled = $this->helperdata->getContactConfig('contact/contact/enabled');
        if ($isEnabled) {
            $data = $this->getRequest()->getPostValue();
                try {
                    $this->saveLog($data);
                    /* Send Email to Customer*/
                    $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;
                    $to = $data['email'];
                    $templateVars = [
                                        'name' => $data['name'],
                                        'message' => 'Thanks for the inquiry we will contact you  soon.',
                                        ];
                    $from = $this->helperdata->getContactConfig('contact/email/sender_email_identity');
                    $emailtemplate=$this->helperdata->getContactConfig('contact/email/email_template'); 
                     $storeId = $this->storeManager->getStore()->getId();
                    $templateOptions = ['area' => \Magento\Framework\App\Area::AREA_FRONTEND, 'store' =>  $storeId];
                    $transport = $this->_transportBuilder
                    ->setTemplateIdentifier($emailtemplate)
                    ->setTemplateOptions($templateOptions)
                    ->setTemplateVars($templateVars)
                    ->setFrom($from)
                    ->addTo($data['email'], $data['name'])
                    ->setReplyTo($this->helperdata->getContactConfig('contact/email/recipient_email'))
                    ->getTransport();
                    $transport->sendMessage();
                    /* Email Sent  to Customer */
                    $this->saveLog($transport);
                    /* Email Send to Admin */
                    $templateVars = [
                                        'name' => $data['name'],
                                        'email' => $data['email'],
                                        'telephone' => $data['telephone'],
                                        'comment' => $data['comment'],
                                        ];
                    $from = $this->helperdata->getContactConfig('contact/email/sender_email_identity');
                    $templateOptions = ['area' => \Magento\Framework\App\Area::AREA_FRONTEND, 'store' => $storeId];
                    $transport = $this->_transportBuilder
                    ->setTemplateIdentifier($emailtemplate)
                    ->setTemplateOptions($templateOptions)
                    ->setTemplateVars($templateVars)
                    ->setFrom($from)
                    ->addTo($this->helperdata->getContactConfig('contact/email/recipient_email'))
                    ->setReplyTo($this->helperdata->getContactConfig('contact/email/recipient_email'))
                    ->getTransport();
                    $transport->sendMessage();
                    /* Email Sent to Admin */
                    
                    $this->messageManager->addSuccess(
                        __('Thanks for contacting us with your comments and questions. 
                            We\'ll respond to you very soon.')
                    );
                    $this->_redirect('contact/index');
                    return;
                } catch (\Exception $e) {
                    // $this->inlineTranslation->resume();
                    $this->saveLog($e);
                    $this->messageManager->addWarning(
                        __('Thanks for contacting us with your comments and questions. 
                            There are some mailing issue so contact on '.$this
                            ->helperdata->getContactConfig('contact/email/recipient_email'))
                    );
                    
                    $this->_redirect('contact/index');
                    return;
                }
           
        } else {
            return parent::execute();
        }
    }
        /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/contact.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('contact page issue => ' . print_r($data, true));
    }
}

