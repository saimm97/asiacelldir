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
    protected $helperEmail;
    protected $helperData;
    protected $_cart;
    protected $productRepository;
        /**
     * @var \Magento\Checkout\Model\Session
     */
    protected $checkoutSession;
    /**
     * @var AttributeRepositoryInterface
     */
    private $attributeRepository;
        /**
     * Core event manager proxy
     *
     * @var \Magento\Framework\Event\ManagerInterface
     */
    protected $_eventManager;
    protected $session;
    public function __construct(
        Context $context,
        ResultFactory $resultFactory,
        PreorderFactory $preorderFactory,
        Email $helperEmail,
        Data  $helperData,

    \Magento\Checkout\Model\Cart $cart,
      \Magento\Checkout\Model\Session $checkoutSession,
    \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
    \Magento\Framework\Event\ManagerInterface $eventManager,
    \Magento\Framework\Data\Form\FormKey $formKey,
    \Magento\Framework\Session\SessionManagerInterface $session,
    AttributeRepositoryInterface $attributeRepository
    ) {
        $this->resultFactory = $resultFactory;
        $this->preorderFactory = $preorderFactory;
        $this->helperEmail = $helperEmail;
        $this->helperData = $helperData;
        $this->formKey = $formKey;
        $this->_cart = $cart;
        $this->productRepository = $productRepository;
        $this->attributeRepository = $attributeRepository;
        $this->checkoutSession = $checkoutSession;
        $this->_eventManager = $eventManager;
        $this->session = $session;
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
        $postData= $this->getRequest()->getParams();  
        $allItems = $this->checkoutSession->getQuote()->getAllItems(); 
        if (!empty($allItems)) {
            foreach ($allItems as $item) {
                /** @var \Magento\Quote\Model\Quote\Item $item */
                $item->delete();
            } 
        }
        if ($postData['selected_product_sku'] ) {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $resultRedirect->setPath('checkout/cart/');
        $productSku=$postData['selected_product_sku'];
        $qty = 1; 
        $_product = $this->productRepository->get($productSku);
        if (!$_product->getId()) {
                throw new NoSuchEntityException(
                    __("The product that was requested doesn't exist. Verify the product and try again.")
                );
        $this->messageManager->addErrorMessage(__("The product that was requested doesn't exist. Verify the product and try again."));    
            $resultRedirect = $this->resultRedirectFactory->create();
            $resultRedirect->setPath('preorder');
            return $resultRedirect;    
            }
        if (!empty($postData['selected_options'][0]) && $_product->getTypeId() == 'configurable' ) {
            $optionvalues=[];
            foreach ($postData['selected_options'] as $key => $value) {
                $newoptions=explode(',', $value); 
                $optionvalues[$newoptions[0]]=$newoptions[1];    
            }
            $newoptions=[];    
            foreach ($optionvalues as $key => $optionvalue) {
                $newoptions[$this->attributeRepository->get(Product::ENTITY, $key)->getAttributeId()]=$this->helperData->getOptionIdByLabel($key,$optionvalue);
                $newoptions[$this->attributeRepository->get(Product::ENTITY, $key)->getAttributeId()]=$this->helperData->getOptionIdByLabel($key,$optionvalue); 
            }   
            $params = array(
                'form_key' => $this->formKey->getFormKey(),
                'product' => $_product->getId(),
                'Product' => 'PreOrder',
                'qty' => $qty,
                'super_attribute' => $newoptions,
            );
        }else{
            $params = array(
                'form_key' => $this->formKey->getFormKey(),
                'product' => $_product->getId(),
                'Product' => 'PreOrder',
                'qty' => $qty
            );
        }  //echo "<pre>"; print_r($postData); exit();
        if ($_product->getData('preorder') && !empty($_product->getData('preorder_reservation_price'))) {
            $pricePreorder= $_product->getData('preorder_reservation_price'); 
            $this->session->start();
            $this->session->setPreorderPrice($pricePreorder);
        }

        $this->_cart->addProduct($_product,$params);
        $this->_cart->save();
        return $resultRedirect;
        }
    }

}