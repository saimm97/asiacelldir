<?php

namespace Asiacell\Acvendor\Controller\Account;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;


class Uploadfile extends Action
{
    public function __construct(
        Context $context,
        Filesystem $filesystem,
        \Magento\MediaStorage\Model\File\UploaderFactory $fileUploaderFactory,
        \Magento\Catalog\Model\Product\Media\Config $mediaConfig,
        \Magento\Framework\Json\Helper\Data $jsonHelper
    ) {
        $this->_jsonHelper = $jsonHelper;
        $this->_mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->_fileUploaderFactory = $fileUploaderFactory;
        $this->_mediaConfig            = $mediaConfig;
        parent::__construct(
            $context
        );
    }

    /**
     * BecomesellerPost action.
     *
     * @return \Magento\Framework\Controller\Result\RedirectFactory
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        $attacheFiles = $this->getRequest()->getFiles()['upload_document_file'];
        $docsUploadDir = 'documents/';
        $i = 0;
        foreach ($attacheFiles as $files) {
          if (isset($files['tmp_name']) && strlen($files['tmp_name']) > 0) {
            try {
              $uploader = $this->_fileUploaderFactory->create(['fileId' => 'upload_document_file['.$i.']']);
              $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png', 'pdf', 'doc','xls']);
              $uploader->setAllowCreateFolders(true);
              $uploader->setAllowRenameFiles(true);
              
              $target = $this->_mediaDirectory->getAbsolutePath($docsUploadDir);
              $data['files'] = $files['name'];
              $resultData = $uploader->save($target);
              unset($resultData['tmp_name']);
              unset($resultData['path']);
              //$resultData['url'] = $this->_mediaConfig->getTmpMediaUrl($resultData['file']);
              $resultData['file'] = $resultData['file'];
              $this->getResponse()->representJson($this->_jsonHelper->jsonEncode($resultData));
              $attacheData[] = $resultData['file'];
            }catch (\Exception $e) { echo 'dsfdsf'; exit;
              $this->messageManager->addError(__($e->getMessage()));
            }
          }
          $i++;
        }
    }
    

}
