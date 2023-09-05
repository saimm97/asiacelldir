<?php

    namespace Asiacell\Preorder\Observer;

    use Magento\Framework\Event\ObserverInterface;
    use Magento\Framework\App\RequestInterface;

    class PreorderCustomPrice implements ObserverInterface
    {   
        protected $productRepository;
        protected $session;

        public function __construct(
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Framework\Session\SessionManagerInterface $session,
    ) {
      $this->productRepository = $productRepository;
      $this->session = $session;
    }
        public function execute(\Magento\Framework\Event\Observer $observer) {
            $item = $observer->getEvent()->getData('quote_item');            
            $item = ( $item->getParentItem() ? $item->getParentItem() : $item );
            //$productSku=$item->getSku();
            //$_product = $this->productRepository->get($productSku);
            //$enablePreorder=$_product->getData('preorder');
            //$pricePreorder= $_product->getData('preorder_reservation_price');
            $preorderPrice=$this->session->getPreorderPrice();
            $this->session->unsPreorderPrice();
            if (!empty($preorderPrice)) {
                $item->setCustomPrice($preorderPrice);
                $item->setOriginalCustomPrice($preorderPrice);
                $item->getProduct()->setIsSuperMode(true);
            }

            
        }

    }