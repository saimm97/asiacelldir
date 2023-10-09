<?php 

namespace Asiacell\User\Block;
use Magento\Framework\Pricing\Helper\Data;
use Magento\Framework\View\Element\Template;

class Cart extends Template
{   
	private $request;
    protected $priceHelper; 
    protected $storeManager;
    /**
     * @var \Magento\Catalog\Helper\Product\Configuration
     */
    protected $configurationHelper;/**
     /**
     * @param \Magento\Catalog\Helper\Product\Configuration $configurationHelper
     */
    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\App\Request\Http $request,
        \Magento\Catalog\Helper\Product\Configuration $configurationHelper,
        Data $priceHelper,
        array $data = []
    ) { 
    	$this->priceHelper = $priceHelper;
    	$this->storeManager = $storeManager;
        $this->_checkoutSession = $checkoutSession;
        $this->request = $request;
        $this->configurationHelper = $configurationHelper;
        parent::__construct($context, $data);
    }

    /**
     * Get quote object associated with cart. By default it is current customer session quote
     *
     * @return \Magento\Quote\Model\Quote
     */
    public function getQuoteData()
    {
        $this->_checkoutSession->getQuote();
        if (!$this->hasData('quote')) {
            $this->setData('quote', $this->_checkoutSession->getQuote());
        }
        return $this->_getData('quote');
    }
    public function getStoreId()
	{
	    return $this->storeManager->getStore()->getId();
	}
	public function getCouponApplied()
	{
	    if( $this->_checkoutSession->getQuote()->getAppliedRuleIds()) {
	       return $this->_checkoutSession->getQuote()->getAppliedRuleIds();
	    } else {
	       return $this->_checkoutSession->getQuote()->getAppliedRuleIds();
	    }
	}
	public function getGrandtotal()
	{
		$quote=$this->getQuoteData();
		if ($quote) {
			$grandTotal = $this->getFormattedPrice($quote->getGrandTotal());
		return $grandTotal;
		}
	}
	public function getFormattedPrice($price)
	{
	    return $this->priceHelper->currency($price, true, false);
	}
    public function getModuleName()
    {
    	return $this->request->getModuleName();
    }
    public function getControllerName()
    {
    	return $this->request->getControllerName();
    }
    public function getActionName()
    {
    	return $this->request->getActionName();
    }
    public function getRouteName()
    {
    	return $this->request->getRouteName();;
    }
    /**
     * @param \Magento\Catalog\Model\Product\Configuration\Item\ItemInterface $item
     * @return array
     */
    public function getSelectedOptionsOfQuoteItem(\Magento\Catalog\Model\Product\Configuration\Item\ItemInterface $item)
    {
        return $this->configurationHelper->getCustomOptions($item);
    }
} 