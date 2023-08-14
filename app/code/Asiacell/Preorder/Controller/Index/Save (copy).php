<?php
namespace Asiacell\Preorder\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Controller\ResultFactory;
use Asiacell\Preorder\Model\PreorderFactory;
use Asiacell\Preorder\Helper\Email;

class Save extends \Magento\Framework\App\Action\Action
{
    protected $resultFactory;
    protected $preorderFactory;
    protected $helperEmail;

    public function __construct(
        Context $context,
        ResultFactory $resultFactory,
        PreorderFactory $preorderFactory,
        Email $helperEmail
    ) {
        $this->resultFactory = $resultFactory;
        $this->preorderFactory = $preorderFactory;
        $this->helperEmail = $helperEmail;
        parent::__construct($context);
    }

    public function execute()
    {   
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $requestData = (array)$this->getRequest()->getParams();  //echo "<pre>"; print_r($requestData); exit();
        if (empty($requestData['selected_product_sku']) && empty($requestData['selected_product_name'])) {
            $this->messageManager->addErrorMessage( __("We can\'t submit your request, Please try again."));
            $resultRedirect->setPath('preorderinterest/*/*');
        }else{
            try{
                $model = $this->preorderFactory->create();
                if ($model->setData($requestData)->save()) {
                $argument = ['id'=>$model->getId(),'mobile' => $requestData['phone_number'],'status' => 'Sucess' ];
                }
                $this->messageManager->addSuccessMessage(__("Thank you for showing interest."));
                $this->helperEmail->sendEmail($requestData);
                $resultRedirect->setPath('preorderinterest/index/view', $argument);
                    
                } catch (\Exception $e) {
                    $this->messageManager->addErrorMessage($e, __("We can\'t submit your request, Please try again."));
                }
        }
        return $resultRedirect;
    }
}