<?php

namespace Asiacell\Order\Helper;

use Magento\Email\Model\BackendTemplate;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Store\Model\StoreManagerInterface;

class EmailSender extends AbstractHelper
{
    protected $transportBuilder;
    protected $storeManager;
    protected $inlineTranslation;
    protected $emailTemplate;

    public function __construct(
        Context $context,
        TransportBuilder $transportBuilder,
        StoreManagerInterface $storeManager,
        StateInterface $state,
        BackendTemplate $emailTemplate
    ) {
        $this->transportBuilder = $transportBuilder;
        $this->storeManager = $storeManager;
        $this->inlineTranslation = $state;
        $this->emailTemplate=$emailTemplate;
        parent::__construct($context);
    }

    public function sendEmail($toEmail)
    {
        $email_template = $this->emailTemplate->load('installment_bank_email', 'template_code');
        $templateId = $email_template->getId();
        if ($templateId==null) {
            $templateId='install_order_placed';
        }

        $fromEmail = 'test_sender@gmail.com';
        $fromName = 'Test';

        try {
            $storeId = $this->storeManager->getStore()->getId();

            $from = ['email' => $fromEmail, 'name' => $fromName];
            $this->inlineTranslation->suspend();

            $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;
            $templateOptions = [
                'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                'store' => $storeId
            ];
            $transport = $this->transportBuilder->setTemplateIdentifier($templateId)
                ->setTemplateOptions(
                    $templateOptions
                )
                ->setTemplateVars([])
                ->setFrom($from)
                ->addTo($toEmail)
                ->setReplyTo($fromEmail)
                ->getTransport();
            $transport->sendMessage();
            $this->inlineTranslation->resume();
        } catch (\Exception $e) {
            $this->_logger->info($e->getMessage());
        }
    }
}
