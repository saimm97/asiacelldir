<?php

namespace Asiacell\AlOulaPayment\Controller\Payment;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Asiacell\Banklist\Model\ResourceModel\Grid\CollectionFactory;
use Magento\Framework\Controller\Result\JsonFactory;

class Banklist extends Action
{
    /**
     * @var CollectionFactory
     */
    protected $collectionFactory;
    protected $resultJsonFactory;

    public function __construct(
        Context $context,
        \Magento\Framework\Json\Helper\Data $jsonHelper,
        CollectionFactory $collectionFactory,
        JsonFactory $resultJsonFactory
    ) {
        $this->_jsonHelper = $jsonHelper;
        $this->collectionFactory = $collectionFactory;
        $this->resultJsonFactory = $resultJsonFactory;
        parent::__construct(
            $context
        );
    }

    public function execute()
    {
      $resultJson = $this->resultJsonFactory->create();
      $collection = $this->collectionFactory->create();
      if(count($collection)>0){
        //print_r($collection->getData());
        foreach ($collection as $bank){
          $banklist[] = [
            'Bank_Name' => $bank->getBankName(),
            'Bank_Code' => $bank->getBankCode(),
            'Contact_Person' => $bank->getContactPerson(),
            'Email' => $bank->getData('Email')
          ];
        }
      }else{
        $banklist[] = [];
      }
      return $resultJson->setData($banklist);
    }
}
