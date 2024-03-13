<?php

namespace Asiacell\GeneralConfig\Controller\Index;

use Asiacell\GeneralConfig\Helper\GoogleAnalyticHelper as GoogleAnalyticHelper;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;

class Product extends Action
{
    protected $jsonFactory;
    protected $googleAnalyticHelper;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        GoogleAnalyticHelper $googleAnalyticHelper
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->googleAnalyticHelper = $googleAnalyticHelper;
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();
        $id = $this->_request->getParam('id');
        $quantity = $this->_request->getParam('quantity');
        $item = $this->googleAnalyticHelper->getAddtoCartPayload($id, $quantity);
        return $result->setData(json_encode($item, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
