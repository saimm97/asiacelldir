<?php
namespace Asiacell\Preorder\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Controller\ResultFactory;
use Asiacell\Preorder\Model\PreorderFactory;
use Asiacell\Preorder\Helper\Email;
use Asiacell\Preorder\Helper\Data;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Catalog\Model\Product;

class Save extends \Magento\Framework\App\Action\Action
{
    protected $resultFactory;
    protected $preorderFactory;
    protected $helperEmail;
     protected $helperData;
        /**
     * @var AttributeRepositoryInterface
     */
    private $attributeRepository;
    public function __construct(
        Context $context,
        ResultFactory $resultFactory,
        PreorderFactory $preorderFactory,
        Email $helperEmail,
        Data  $helperData,
        AttributeRepositoryInterface $attributeRepository
    ) {
        $this->resultFactory = $resultFactory;
        $this->preorderFactory = $preorderFactory;
        $this->helperEmail = $helperEmail;
         $this->helperData = $helperData;
          $this->attributeRepository = $attributeRepository;
        parent::__construct($context);
    }

    public function execute()
    {   
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $requestData = (array)$this->getRequest()->getParams(); 
        if (empty($requestData['selected_product_sku']) && empty($requestData['selected_product_name'])) {
            $this->messageManager->addErrorMessage( __("We can\'t submit your request, Please try again."));
            $resultRedirect->setPath('preorderinterest/*/*');
        }else{
            try{
                $optionvalues=[];
                foreach ($requestData['selected_options'] as $key => $value) {
                    $newoptions=explode(',', $value); 
                    $attribute = $this->attributeRepository->get(Product::ENTITY, $newoptions[0]);
                    $optionvalues[$attribute->getStoreLabel()]=$newoptions[1];  
                } //echo "<pre>"; print_r($optionvalues); exit();
                $model = $this->preorderFactory->create();
                if ($model->setData($requestData)->setSelectedOptions(json_encode($optionvalues))->save()) {
                $argument = ['id'=>$model->getId(),'mobile' => $requestData['phone_number'],'status' => 'success' ];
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