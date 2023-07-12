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

use Magento\Framework\Exception\LocalizedException;
use Magedelight\Storepickup\Api\StorelocatorRepositoryInterface;
use Magento\Framework\Api\DataObjectHelper;
use Magedelight\Storepickup\Model\UploaderPool;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\DataObjectFactory;
use Magedelight\Storepickup\Model\StorelocatorFactory;
use Magento\Backend\Model\Session as PageSession;

class Save extends \Magento\Backend\App\Action
{

    /**
     * @var \Magento\Framework\App\Request\DataPersistorInterface
     */
    protected $dataPersistor;

    /**
     * @var StorelocatorRepositoryInterface
     */
    protected $storelocatorRepository;
    /**
     * @var DataObjectHelper
     */
    protected $dataObjectHelper;

    /**
     * @var UploaderPool
     */
    protected $uploaderPool;
    /**
     * @var PageSession
     */
    private $pageSession;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * @var $storelocatorFactory
     */
    protected $storelocatorFactory;
    /**
     * @var DataObjectFactory
     */
    protected $objectFactory;

    /**
     * Save constructor.
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Magento\Framework\App\Request\DataPersistorInterface $dataPersistor
     * @param StorelocatorRepositoryInterface $storelocatorRepository
     * @param DataObjectHelper $dataObjectHelper
     * @param UploaderPool $uploaderPool
     * @param PageSession $pageSession
     * @param SerializerInterface $serializer
     * @param DataObjectFactory $objectFactory
     * @param StorelocatorFactory $storelocatorFactory
     */
    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\App\Request\DataPersistorInterface $dataPersistor,
        StorelocatorRepositoryInterface $storelocatorRepository,
        DataObjectHelper $dataObjectHelper,
        UploaderPool $uploaderPool,
        PageSession $pageSession,
        SerializerInterface $serializer,
        DataObjectFactory $objectFactory,
        StorelocatorFactory $storelocatorFactory
    ) {
        $this->dataPersistor = $dataPersistor;
        $this->storelocatorRepository = $storelocatorRepository;
        $this->dataObjectHelper  = $dataObjectHelper;
        $this->uploaderPool = $uploaderPool;
        $this->pageSession = $pageSession;
        $this->serializer = $serializer;
        $this->objectFactory = $objectFactory;
        $this->storelocatorFactory = $storelocatorFactory;
        parent::__construct($context);
    }

    /**
     * Save action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();

        $model = $this->storelocatorFactory->create();

        $data = $this->getRequest()->getPostValue();
        if ($data) {
            $id = $this->getRequest()->getParam('storelocator_id');

            if ($id) {
                $model->load($id);
                if (!$model->getId() && $id) {
                    $this->messageManager->addErrorMessage(__('This Store no longer exists.'));
                    return $resultRedirect->setPath('*/*/');
                }
            } else {
                unset($data['storelocator_id']);
            }

            try {
                $result = $this->prepareData($data);
                $session = $this->pageSession;
                $model->loadPost($result);
                $session->setPageData($model->getData());
                $model->save();
                $this->messageManager->addSuccessMessage(__('You saved the Store.'));
                $session->setPageData(false);
                $this->dataPersistor->clear('Magedelight_Storepickup_store');
                if ($this->getRequest()->getParam('back')) {
                    return $resultRedirect->setPath(
                        '*/*/edit',
                        ['storelocator_id' => $model->getId(), '_current' => true]
                    );
                }
                return $resultRedirect->setPath('*/*/');
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (\Exception $e) {
                $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the Store.'));
            }

            $this->dataPersistor->set('Magedelight_Storepickup_store', $data);
            return $resultRedirect->setPath(
                '*/*/edit',
                ['storelocator_id' => $this->getRequest()->getParam('storelocator_id')]
            );
        }
        return $resultRedirect->setPath('*/*/');
    }

    /**
     * Get uploader
     *
     * @param mixed $type
     * @return \Magedelight\Storepickup\Model\Uploader
     * @throws \Exception
     */
    protected function getUploader($type)
    {
        return $this->uploaderPool->getUploader($type);
    }

    /**
     * Prepare data
     *
     * @param mixed $data
     * @return mixed
     * @throws \Exception
     */
    protected function prepareData($data)
    {
        if (isset($data['storeimage'])) {
            $storeImage = $this->getUploader('image')->uploadFileAndGetName('storeimage', $data);
            $data['storeimage'] = $storeImage;
        }

        if (isset($data['address'])) {
            $address = implode('\n', $data['address']);
            $data['address'] = $address;
        }

        if (isset($data['storetime'])) {
            $storetime = $this->serializer->serialize($data['storetime']);
            $data['storetime'] = $storetime;
        } else {
            $data['storetime'] = '';
        }

        if (isset($data['rule'])) {
            $data['conditions'] = $data['rule']['conditions'];
        }

        if (empty($data['url_key'])) {
            $urlKey = preg_replace('/\s+/', ' ', strtolower($data['storename']));
            $urlKey = str_replace(" ", '-', $urlKey);
            $data['url_key'] = $urlKey;
        }

        return $data;
    }
}
