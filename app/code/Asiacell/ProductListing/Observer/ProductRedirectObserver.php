<?php
namespace Asiacell\ProductListing\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseFactory;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Catalog\Model\ProductRepository;
use Magento\Store\Model\StoreManagerInterface;

class ProductRedirectObserver implements ObserverInterface
{
    protected $context;
    protected $responseFactory;
    protected $redirect;
    protected $request;
    protected $productRepository;
    protected $storeManager;

    public function __construct(
        Context $context,
        ResponseFactory $responseFactory,
        RedirectInterface $redirect,
        RequestInterface $request,
        ProductRepository $productRepository,
        StoreManagerInterface $storeManager

    ) {
        $this->context = $context;
        $this->responseFactory = $responseFactory;
        $this->responseFactory = $responseFactory;
        $this->redirect = $redirect;
        $this->request = $request;
        $this->productRepository = $productRepository;
        $this->storeManager = $storeManager;
    }

    public function execute(Observer $observer)
    {
        $productId = (int)$this->request->getParam('id');

        if (!$productId) {
            return;
        }

        try {
            $product = $this->productRepository->getById($productId);
            $sku = $product->getSku();
            $currentStoreCode = $this->storeManager->getStore()->getCode();

            $targetUrl = $this->getTargetUrlBySku($sku,$currentStoreCode);

            if ($targetUrl) {
                $customResponse = $this->responseFactory->create();
                $customResponse->setRedirect($targetUrl, 301);
                $customResponse->sendResponse();
                exit;
            }
        } catch (\Exception $e) {
            return;
        }
    }

    private function getTargetUrlBySku($sku,$storeCode)
    {
         if ($sku === 'online-payment-recharge') {
             if ($storeCode === 'default') {
                 return 'https://www.asiacell.com/en/e-voucher';
             } elseif ($storeCode === 'ar') {
                 return 'https://www.asiacell.com/e-voucher';
             } elseif ($storeCode === 'ku') {
                 return 'https://www.asiacell.com/ku/e-voucher';
             }
             return 'https://www.asiacell.com/en/e-voucher';
         }

        return null;
    }
}
