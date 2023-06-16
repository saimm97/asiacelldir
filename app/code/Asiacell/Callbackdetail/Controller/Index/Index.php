<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Asiacell\Callbackdetail\Controller\Index;
use Magento\Quote\Model\QuoteFactory;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Framework\Image\AdapterFactory;
use Magento\Framework\Filesystem;
use Magento\Customer\Model\Session;

class Index extends \Magento\Framework\App\Action\Action
{
    protected $_pageFactory;
    protected $quoteFactory;
    protected $_date;
    protected $quoteRepository;
    protected $uploaderFactory;
    protected $adapterFactory;
    protected $filesystem;
    protected $callbackdetail;
    protected $checkoutSession;
    protected $customerSession;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        CheckoutSession $checkoutSession,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $date,
        \Magento\Quote\Model\QuoteRepository $quoteRepository,
        \Asiacell\Callbackdetail\Model\CallbackdetailFactory $callbackdetail,
        \Magento\Quote\Api\CartRepositoryInterface  $quoteFactory,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        UploaderFactory $uploaderFactory,
        AdapterFactory $adapterFactory,
        Filesystem $filesystem,Session $customerSession)
    {
        $this->_pageFactory = $pageFactory;
         $this->quoteFactory = $quoteFactory;
         $this->_date =  $date;
        $this->quoteRepository = $quoteRepository;
        $this->callbackdetail = $callbackdetail;
        $this->checkoutSession = $checkoutSession;
        $this->uploaderFactory = $uploaderFactory;
        $this->adapterFactory = $adapterFactory;
        $this->filesystem = $filesystem;
        $this->customerSession = $customerSession;
        return parent::__construct($context);
    }

    public function execute()
    {   
        $data = $this->getRequest()->getFiles();
        $postData = $this->getRequest()->getPost();
        $uplodefile1="";
        $uplodefile2='';
            if(isset($data['attachment']['name']) && $data['attachment']['name'] != '') {
                try{
                    $uploaderFactories = $this->uploaderFactory->create(['fileId' => 'attachment']);
                    $uploaderFactories->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png', 'pdf']);
                    $uploaderFactories->setAllowRenameFiles(true);
                    $uploaderFactories->setFilesDispersion(true);
                    $uploaderFactories->setAllowCreateFolders(true);
                    $mediaDirectory = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
                    $destinationPath = $mediaDirectory->getAbsolutePath('customer');
                    $result = $uploaderFactories->save($destinationPath);
                    if (!$result) {
                        throw new LocalizedException(
                            __('File cannot be saved to path: $1', $destinationPath)
                        );
                    }

                    $imagePath = 'customer'.$result['file'];
                    $data['attachment'] = $imagePath;
                    $uplodefile1=$data['attachment'];
                    $result = ['error' => false, 'success' => true, 'message' => __('File Uploaded')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                    exit;
                } catch (\Exception $e) {
                    $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }
            }
            elseif(isset($data['attachment1']['name']) && $data['attachment1']['name'] != '') {
                try{
                    $uploaderFactories = $this->uploaderFactory->create(['fileId' => 'attachment1']);
                    $uploaderFactories->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png', 'pdf']);
                    $uploaderFactories->setAllowRenameFiles(true);
                    $uploaderFactories->setFilesDispersion(true);
                    $uploaderFactories->setAllowCreateFolders(true);
                    $mediaDirectory = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
                    $destinationPath = $mediaDirectory->getAbsolutePath('customer');
                    $result = $uploaderFactories->save($destinationPath);
                    if (!$result) {
                        throw new LocalizedException(
                            __('File cannot be saved to path: $1', $destinationPath)
                        );
                    }

                    $imagePath = 'customer'.$result['file'];
                    $data['attachment1'] = $imagePath;
                    $uplodefile2=$data['attachment1'];
                    $result = ['error' => false, 'success' => true, 'message' => __('File Uploaded')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                    exit;
                } catch (\Exception $e) {
                    $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }    
            }else{
                if(!$postData['savedata']){
                    $msg = "File not found!";
                    $result = ['error' => true, 'success' => false, 'message' => $msg];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }
            }

        $file1 = $this->getRequest()->getPost('attachment');
        if($file1 && $file1 !== null){
            $uplodefile1 = 'customer/'.substr($file1,0,1).'/'.substr($file1,1,1).'/'.$file1;
        }
        $file2 = $this->getRequest()->getPost('attachment');
        if($file2 && $file2 !== null){
            $uplodefile2 = 'customer/'.substr($file2,0,1).'/'.substr($file2,1,1).'/'.$file2;
        }

        $date=date("Y-m-d H:i:s");
        $custmerId=''; 
        $current_quote = $this->checkoutSession->getQuote();
        $quoteid=$current_quote->getId();
        if ($this->customerSession->isLoggedIn()) 
        {   
           $custmerId=$this->customerSession->getCustomer()->getId();
        }else
        {
           if ($current_quote->getCustomerId() === NULL) {
                $selectedMsisdn = '';
                $quoteItemIds = [];
                $customer_id = '';
                foreach ($current_quote->getAllVisibleItems() as $item) {
                    if ($item->getData()) {
                        $options = $item->getOptionByCode('additional_options');
                        if ($options && $options != '') {
                            $row = $options->getData();
                            if (isset($row['value'])) {
                                $addition_data = json_decode($row['value'], true);
                                if (isset($addition_data['selected_number'])) {
                                    $selectedMsisdn = $addition_data['selected_number']['value'];
                                    $quoteItemIds[] = $item->getItemId();
                                }
                            }
                        }
                    }
                }
          }
            if ($selectedMsisdn != '') {
                $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
                $customerCollectionFactory = $objectManager->create("Magento\Customer\Model\ResourceModel\Customer\CollectionFactory");
                $collection = $customerCollectionFactory->create()->addAttributeToSelect('*')
                        ->addAttributeToFilter('mobile_number', $selectedMsisdn)
                        ->getFirstItem();
                if ($collection->getId()) {
                    $custmerId = $collection->getId();
                }
            } 
        }
        $callbackdetailData = $this->callbackdetail->create();
       // print_r(get_class_methods($checkoutcallback));
         $data= $callbackdetailData->getCollection()->addFieldToFilter('quoteid', ['eq' => $quoteid]);
         $callbackdata=$data->getdata();
         
         try {
            if($callbackdata)
            {
                foreach ($callbackdata as  $value) 
                {
                $checkoutcallback_id=$value['checkoutcallback_id'];
                $uplodefileget=$uplodefile1;
                $uplodefileget1=$uplodefile2;
                }
                
                if($uplodefile1){
                  $uplodefile1=$uplodefile1;
                }else{
                    $uplodefile1=$uplodefileget;
                }
                if($uplodefile2){
                    $uplodefile2=$uplodefile2;
                }else{
                    $uplodefile2=$uplodefileget1;
                }
                $checkoutcallback=$this->callbackdetail->create();
                $checkoutcallback->load($checkoutcallback_id); 
                $checkoutcallback->setCusstomerid($custmerId);
                $checkoutcallback->setCustomerfname($postData['entry-firstname']);
                $checkoutcallback->setCustomerlname($postData['entry-lastname']);
                $checkoutcallback->setDob($postData['manual-entry-dob']);
                $checkoutcallback->setVerifyid($postData['verify-id']);
                $checkoutcallback->setUplodefile1($uplodefile1);
                $checkoutcallback->setUplodefile2($uplodefile2);
                $checkoutcallback->setCreated($date);
                if($checkoutcallback->Save())
                {
                    $result = ['error' => false, 'success' => true, 'message' => __('Uploaded')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }
                else
                {
                    $result = ['error' => true, 'success' => false, 'message' => __('Not Uploaded')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }
            }else {
                $checkoutcallback=$this->callbackdetail->create();
                $checkoutcallback->setQuoteid($quoteid);
                $checkoutcallback->setCusstomerid($custmerId);
                $checkoutcallback->setCustomerfname($postData['entry-firstname']);
                $checkoutcallback->setCustomerlname($postData['entry-lastname']);
                $checkoutcallback->setDob($postData['manual-entry-dob']);
                $checkoutcallback->setVerifyid($postData['verify-id']);
                $checkoutcallback->setUplodefile1($uplodefile1);
                $checkoutcallback->setUplodefile2($uplodefile2);
                $checkoutcallback->setCreated($date);
                if($checkoutcallback->Save()){
                    $result = ['error' => false, 'success' => true, 'message' => __('Uploaded')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }
                else{
                    $result = ['error' => true, 'success' => false, 'message' => __('Not Uploaded')];
                    $this->getResponse()->setBody(json_encode($result))->sendResponse();
                }
            }
            
        } catch (\Exception $e) {
            $result = ['error' => true, 'success' => false, 'message' => $e->getMessage()];
            $this->getResponse()->setBody(json_encode($result))->sendResponse();
        }
        die();
}
}


