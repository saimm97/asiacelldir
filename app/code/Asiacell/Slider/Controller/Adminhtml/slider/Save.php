<?php
namespace Asiacell\Slider\Controller\Adminhtml\slider;

use Magento\Backend\App\Action;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\MediaStorage\Model\File\UploaderFactory;

class Save extends \Magento\Backend\App\Action
{
	protected $filesystem;
    protected $fileUploader;
    
    /**
     * @param Action\Context $context
     */
    public function __construct(
    	Action\Context $context,
    	Filesystem $filesystem,
        UploaderFactory $fileUploader
    ) {
        parent::__construct($context);
        $this->mediaDirectory = $filesystem->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
        $this->filesystem = $filesystem;
        $this->fileUploader = $fileUploader;
    }

    /**
     * Save action
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $data = $this->getRequest()->getPostValue();


        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        if ($data) {
            $model = $this->_objectManager->create('Asiacell\Slider\Model\Slider');

            $id = $this->getRequest()->getParam('id');
            if ($id) {
                $model->load($id);
            }
            
            $data = $this->_filterAttachmentData($data);
            $data['image'] = $data['image'];
			$data['mobile_image'] = $data['mobile_image'];
            if(isset($data['store_id']) && is_array($data['store_id'])){
                $data['store_id']=implode(',',$data['store_id']);
            }
            $model->setData($data);
            try {
                $model->save();
                $this->messageManager->addSuccess(__('The Slider images has been saved.'));
                $this->_objectManager->get('Magento\Backend\Model\Session')->setFormData(false);
                if ($this->getRequest()->getParam('back')) {
                    return $resultRedirect->setPath('*/*/edit', ['id' => $model->getId(), '_current' => true]);
                }
                return $resultRedirect->setPath('*/*/');
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                $this->messageManager->addError($e->getMessage());
            } catch (\RuntimeException $e) {
                $this->messageManager->addError($e->getMessage());
            } catch (\Exception $e) {
                $this->messageManager->addException($e, __('Something went wrong while saving the Slider.'));
            }

            $this->_getSession()->setFormData($data);
            return $resultRedirect->setPath('*/*/edit', ['id' => $this->getRequest()->getParam('id')]);
        }
        return $resultRedirect->setPath('*/*/');
    }
    
    public function _filterAttachmentData(array $rawData)
    {
        $data = $rawData;
        if (isset($data['image'][0]['name'])) {
            $data['image'] = $data['image'][0]['name'];
        } else {
            $data['image'] = '';
        }
        if (isset($data['mobile_image'][0]['name'])) {
            $data['mobile_image'] = $data['mobile_image'][0]['name'];
        } else {
            $data['mobile_image'] = '';
        }
        return $data;
    }

}