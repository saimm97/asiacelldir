<?php

namespace Asiacell\Onboarding\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Magento\Catalog\Model\Product;
use Asiacell\Onboarding\Helper\Data;

class Index extends \Magento\Framework\App\Action\Action
{
    protected $resultPageFactory;
    protected $product;
    protected $helperData;

    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        Product $product,
        Data $helperData
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->product = $product;
        $this->helperData = $helperData;
        parent::__construct($context);
    }

    public function execute()
    {
        $valid = false;
        $params = $this->getRequest()->getParams();
        if (isset($params['id']) && $params['id'] != '') {
            $product_id = $params['id'];
            $product = $this->product->load($product_id);
            if ($product && $product->getStatus() == 1) {
                $AttributeSetId = $product->getAttributeSetId();
                $sim_onboarding_attribute_sets = $this->helperData->getSimOnboardingAttributeAets();
                if (in_array($AttributeSetId,  $sim_onboarding_attribute_sets)) {
                    $valid = true;
                }
            }
        }
        if ($valid) {

            $resultPage = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_PAGE);
            $resultPage->getConfig()->getTitle()->set(__('Asiacell Online Store - Best Offers'));
            $block = $resultPage->getLayout()->getBlock('sim_onboarding');
            if ($block) {
                $block->setData('request_data', $this->getRequest()->getParams());
            }
            return $resultPage;
        } else {
            $resultRedirect = $this->resultRedirectFactory->create();
            $resultRedirect->setPath(''); //home
            return $resultRedirect;
        }
    }
}
