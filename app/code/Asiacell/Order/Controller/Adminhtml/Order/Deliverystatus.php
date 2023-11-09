<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\Order\Controller\Adminhtml\Order;

class Deliverystatus extends \Magento\Sales\Controller\Adminhtml\Order
{   
    /**
     * Authorization level of a basic admin session
     *
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Asiacell_Order::delivery';

    /**
     * Delivery order
     *
     * @return \Magento\Backend\Model\View\Result\Redirect
     */
    public function execute()
    {   
        $resultRedirect = $this->resultRedirectFactory->create();
       // if (!$this->isValidPostRequest()) {
         //   $this->messageManager->addErrorMessage(__('Your order is not Delevered'));
          //  return $resultRedirect->setPath('sales/*/');
       // }
        $order = $this->_initOrder(); 
        if ($order) { 
            //$this->saveLog($order->getData()); 
            try {
                $order->setStatus("delivered");
                $order->save();
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage(__('You Order Not Delivered'));
            }
            $resultRedirect->setPath('sales/order/view', ['order_id' => $order->getId()]);
            return $resultRedirect;
        }
        $resultRedirect->setPath('sales/*/');
        return $resultRedirect;
    }
    /**
     * @return bool
     */
/*    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed('Asiacell_Order::order_delivery');
    }*/
    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/orderdeliverychange.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('order Delivery SMS=> ' . print_r($data, true));
    }
}	