<?php
namespace Asiacell\Preorder\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Controller\ResultFactory;
use Asiacell\Preorder\Model\PreorderFactory;
use Asiacell\Preorder\Helper\Data;
use Asiacell\Preorder\Helper\Email;
use Magento\Catalog\Model\Product;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;

class Save extends \Magento\Framework\App\Action\Action implements CsrfAwareActionInterface
{
    protected $resultFactory;
    protected $preorderFactory;
    protected $helperData;
    protected $helperEmail;
    protected $productRepository;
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
        AttributeRepositoryInterface $attributeRepository,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Framework\Serialize\SerializerInterface $serializer
    ) {
        $this->resultFactory = $resultFactory;
        $this->productRepository = $productRepository;
        $this->preorderFactory = $preorderFactory;
        $this->helperEmail = $helperEmail;
        $this->helperData = $helperData;
        $this->attributeRepository = $attributeRepository;
        $this->serializer = $serializer;
        parent::__construct($context);
    }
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
    public function execute()
    {   
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $requestData = (array)$this->getRequest()->getParams();  //echo "<pre>"; print_r($requestData); exit();
        if (empty($requestData['selected_product_sku']) && empty($requestData['selected_product_name'])) {
            $this->messageManager->addErrorMessage( __("We can\'t submit your request, Please try again."));
            $resultRedirect->setPath('preorderinterest/*/*');
        }else{
            try{
            
            $productSku=$requestData['selected_product_sku'];
            $_product = $this->productRepository->get($productSku); 
            if (!$_product->getId()) {
                throw new NoSuchEntityException(
                    __("The product that was requested doesn't exist. Verify the product and try again.")
                );
            $this->messageManager->addErrorMessage(__("The product that was requested doesn't exist. Verify the product and try again."));
            $resultRedirect = $this->resultRedirectFactory->create();
            $resultRedirect->setPath('preorderinterest/*/*');
            return $resultRedirect;    
            }
            if ($_product->getTypeId() == 'configurable') {
            $productsOptions=explode (",", $requestData['selected_options']);  
            $productsCode=explode (",", $requestData['selected_options_label']);
            $productsLabel=[];
            foreach ($productsCode as  $value) {
               $attrLabel = $_product->getResource()->getAttribute($value)->getFrontend()->getLabel($_product);
               $productsLabel[]=$attrLabel;
            }
            $ProductDetails=array_combine($productsLabel, $productsOptions);
            $ProductDetails=json_encode($ProductDetails);
            //$serializedProductDetails = $this->serializer->serialize($ProductDetails);
            }else{ $ProductDetails= ''; }
            $model = $this->preorderFactory->create();
            if ($model->setData($requestData)) {
                $model->setSelectedOptions($ProductDetails);    
                $model->save();
                $argument = ['id'=>$model->getId(),'mobile' => $requestData['phone_number'],'status' => 'Sucess' ];
            }
                $this->messageManager->addSuccessMessage(__("Thank you for showing interest."));
                $this->helperEmail->sendEmail($requestData,$ProductDetails);
                $resultRedirect->setPath('preorderinterest/index/view', $argument);
                    
                } catch (\Exception $e) {
                    $this->messageManager->addErrorMessage($e, __("We can\'t submit your request, Please try again."));
                }
        }
        return $resultRedirect;
    }
}