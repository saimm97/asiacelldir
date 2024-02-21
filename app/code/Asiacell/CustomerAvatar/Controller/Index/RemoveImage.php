<?php
namespace Asiacell\CustomerAvatar\Controller\Index;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Customer\Model\Session;
use Asiacell\CustomerAvatar\Model\ImageUploader as ImageUploader;
use Magento\Catalog\Model\ImageUploader as CatalogImageUploader;
class RemoveImage extends Action
{
    protected $resultJsonFactory;
    private $customerSession;
    private $ImageUploader;

    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
         Session $customerSession,
        ImageUploader $imageUploader

    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->customerSession = $customerSession;
        $this->ImageUploader = $imageUploader;

    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        $customer = $this->customerSession->getCustomer();
        $avatar = $customer->getData('avatar');

        if (!empty($avatar))
        {


            $this->ImageUploader->deleteImage($avatar);

            $response = ['success' => true, 'message' => 'Image removed successfully'];
        }
        else{
            $response = ['success' => false, 'message' => 'Image not found'];
        }

        return $result->setData($response);
    }
}
