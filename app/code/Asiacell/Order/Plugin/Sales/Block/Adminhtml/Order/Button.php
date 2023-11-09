<?php
namespace Asiacell\Order\Plugin\Sales\Block\Adminhtml\Order;

use Magento\Backend\Model\UrlInterface;
use Magento\Framework\ObjectManagerInterface;

class Button
{
    protected $object_manager;
    protected $_backendUrl;
    public $viewblock;
    public function __construct(
        \Magento\Backend\Block\Widget\Context $context,
        ObjectManagerInterface $om,
        UrlInterface $backendUrl,
        \Magento\Sales\Block\Adminhtml\Order\View $viewblock,
        array $data = []
    ) {
        $this->object_manager = $om;
        $this->_backendUrl = $backendUrl;
        $this->_viewblock = $viewblock;
    }
    public function beforeSetLayout(\Magento\Sales\Block\Adminhtml\Order\View $subject)
    {
        if ($subject->getOrder() && $subject->getOrder()->getStatus() == 'complete' ) {
            $sendOrder=$this->getDeliveryUrl();
            $message = __('Are you sure you want to Deliver');
            $this->saveLog($sendOrder);
            $url = $this->getDeliveryUrl();
            $subject->addButton(
                'order_delivery',
                [
                    'label' => __('Delivery'),
                    'class' => 'order_delivery ',
                    'onclick' => "confirmSetLocation('{$message}', '{$url}')"
                ]
            );
            
        }
    }
        /**
     * Delivery URL 
     *
     * @return string
     */
    public function getDeliveryUrl()
    {
        return $this->_viewblock->getUrl('orderdelivery/order/deliverystatus/');
    }
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/deliveryUrl.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('delivery url Generate => ' . print_r($data, true));
    }
}
     
