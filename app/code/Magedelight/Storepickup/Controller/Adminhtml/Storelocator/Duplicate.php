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

namespace Magedelight\Storepickup\Controller\Adminhtml\Storelocator;

use Magedelight\Storepickup\Model\StorelocatorFactory;

class Duplicate extends \Magedelight\Storepickup\Controller\Adminhtml\Storelocator
{
    public const ADMIN_RESOURCE = 'Magedelight_Storepickup::managestore_root';

    /**
     * @var StorelocatorFactory
     */
    protected $storelocatorFactory;

    /**
     * Duplicate constructor.
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Magento\Framework\Registry $coreRegistry
     * @param StorelocatorFactory $storelocatorFactory
     */
    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        StorelocatorFactory $storelocatorFactory
    ) {
        parent::__construct($context, $coreRegistry);
        $this->storelocatorFactory = $storelocatorFactory;
    }

    /**
     * Duplicate action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $id = $this->getRequest()->getParam('storelocator_id');
        if ($id) {
            try {
                $model = $this->storelocatorFactory->create();
                $model->load($id);
                $model->setId(null);
                $model->setIsActive(0);
                $model->setStoreIds([0]);
                $model->setUrlKey($id. '-' . uniqid());
                $model->save();
                $this->messageManager->addSuccessMessage(__('You duplicate the store.'));
                return $resultRedirect->setPath('*/*/edit', ['storelocator_id' => $model->getStorelocatorId()]);
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
                return $resultRedirect->setPath('*/*/edit', ['storelocator_id' => $id]);
            }
        }
        $this->messageManager->addErrorMessage(__('We can\'t find a store to duplicate.'));
        return $resultRedirect->setPath('*/*/');
    }
}
