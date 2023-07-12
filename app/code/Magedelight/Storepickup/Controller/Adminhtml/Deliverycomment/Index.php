<?php
/**
 * Magedelight
 * Copyright (C) 2019 Magedelight <info@magedelight.com>
 *
 * @category Magedelight
 * @package Magedelight_Storepickup
 * @copyright Copyright (c) 2019 Mage Delight (http://www.magedelight.com/)
 * @license http://opensource.org/licenses/gpl-3.0.html GNU General Public License,version 3 (GPL-3.0)
 * @author Magedelight <info@magedelight.com>
 */

namespace Magedelight\Storepickup\Controller\Adminhtml\Deliverycomment;

use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\OrderFactory;

class Index extends \Magento\Backend\App\Action
{
    /**
     * @var \Magento\Framework\View\Result\PageFactory
     */
    protected $resultPageFactory;
    /**
     * @var OrderFactory
     */
    protected $orderFactory;

    /**
     * Index constructor.
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
     * @param OrderRepositoryInterface $orderRepository
     * @param OrderFactory $orderFactory
     */
    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        OrderRepositoryInterface $orderRepository,
        OrderFactory $orderFactory
    ) {
        $this->resultPageFactory = $resultPageFactory;
        $this->orderRepository = $orderRepository;
        $this->orderFactory = $orderFactory;
        parent::__construct($context);
    }

    /**
     * Index action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     * @throws \Exception
     */
    public function execute()
    {
        $order = $this->orderRepository->get($this->getRequest()->getParam('orderId', false));
        if ($order->getIsVerifiedPin() == 0) {
            // phpcs:disable
            $order->addStatusHistoryComment('Customer has successfully verified pickup at ' . date('d-m-Y') . ' by providing delivery pin ' . $order->getDeliveryPin())
                ->setIsCustomerNotified(false)
                ->setEntityName('order')
                ->save();
        }
        if ($order->getIsVerifiedPin() == 0) {
            $order = $this->orderFactory->create()->load($this->getRequest()->getParam('orderId', false));
            $order->setIsVerifiedPin(1);
            $order->save();
        }
        return false;
    }
}
