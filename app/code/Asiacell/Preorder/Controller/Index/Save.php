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
class Save extends \Magento\Framework\App\Action\Action
{
    protected $resultFactory;
    protected $preorderFactory;
    protected $helperEmail;
    protected $helperData;
    protected $_cart;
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
    \Magento\Checkout\Model\Cart $cart,
    \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
    AttributeRepositoryInterface $attributeRepository
    ) {
        $this->resultFactory = $resultFactory;
        $this->preorderFactory = $preorderFactory;
        $this->helperEmail = $helperEmail;
        $this->helperData = $helperData;
        $this->_cart = $cart;
        $this->productRepository = $productRepository;
         $this->attributeRepository = $attributeRepository;
        parent::__construct($context);
    }

    public function execute()
    {   
        $postData= $this->getRequest()->getParams();  
        if ($postData) {
        $optionvalues=[];
            foreach ($postData['selected_options'] as $key => $value) {
                $newoptions=explode(',', $value); 
                $optionvalues[$newoptions[0]]=$newoptions[1];    
            } 
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $resultRedirect->setPath('checkout/cart/');
        $productSku=$postData['selected_product_sku'];
        $qty = 1; 
        $newoptions=[];
        //$attributedata = array('size' => 'XS','color'=>'Blue');
        $_product = $this->productRepository->get($productSku);
        foreach ($optionvalues as $key => $optionvalue) {
            $newoptions[$this->attributeRepository->get(Product::ENTITY, $key)->getAttributeId()]=$this->helperData->getOptionIdByLabel($key,$optionvalue);
            $newoptions[$this->attributeRepository->get(Product::ENTITY, $key)->getAttributeId()]=$this->helperData->getOptionIdByLabel($key,$optionvalue); 
        }   
        $params = array(
            'product' => $_product->getId(),
            'super_attribute' => $newoptions,
            'qty' => $qty,
            'price' =>10
        );

        
        $this->_cart->addProduct($_product,$params);
        $this->_cart->save();
        return $resultRedirect;
        }
    }

}