<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\SimPurchase\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Quote\Model\QuoteRepository;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartItemRepositoryInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Quote\Model\QuoteIdMaskFactory;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Framework\App\RequestInterface;
use Magento\Checkout\Model\Session;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;

class RemoveAndUnlockSimNumberObserver implements ObserverInterface
{
    /**
     * @var QuoteRepository
     */
    protected $_quoteRepository;

    /**
     * @var CollectionFactory
     */
    protected $_quoteCollectionFactory;

    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @var CartItemRepositoryInterface
     */
    protected $_cartItemRepository;

    /**
     * @var DateTime
     */
    protected $_date;

    /**
     * @var TimezoneInterface
     */
    protected $_timezoneInterface;

    /**
     * @var QuoteIdMaskFactory
     */
    protected $_quoteIdMaskFactory;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseData;

    /**
     * @var RequestInterface
     */
    protected $_request;

    /**
     * @var Session
     */
    protected $_checkoutSession;

    /**
     * @var ProductCollectionFactory
     */
    protected $_productCollectionFactory;

    /**
     * @param QuoteRepository $quoteRepository
     * @param CollectionFactory $quoteCollectionFactory
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param Json $json
     * @param CartItemRepositoryInterface $cartItemRepository
     * @param DateTime $date
     * @param TimezoneInterface $timezoneInterface
     * @param QuoteIdMaskFactory $quoteIdMaskFactory
     * @param SimPurchaseData $simPurchaseData
     * @param ProductCollectionFactory $productCollectionFactory
     */
    public function __construct(
        QuoteRepository $quoteRepository,
        CollectionFactory $quoteCollectionFactory,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        Json $json,
        CartItemRepositoryInterface $cartItemRepository,
        DateTime $date,
        TimezoneInterface $timezoneInterface,
        QuoteIdMaskFactory $quoteIdMaskFactory,
        SimPurchaseData $simPurchaseData,
        RequestInterface $request,
        Session $checkoutSession,
        ProductCollectionFactory $productCollectionFactory
    ) {
        $this->_quoteRepository = $quoteRepository;
        $this->_quoteCollectionFactory = $quoteCollectionFactory;
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_json = $json;
        $this->_cartItemRepository = $cartItemRepository;
        $this->_date = $date;
        $this->_timezoneInterface = $timezoneInterface;
        $this->_quoteIdMaskFactory = $quoteIdMaskFactory;
        $this->_simPurchaseData = $simPurchaseData;
        $this->_request = $request;
        $this->_checkoutSession = $checkoutSession;
        $this->_productCollectionFactory = $productCollectionFactory;
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['config_product_id']) && trim($data['config_product_id']['value']) !== '')
            && (isset($data['selected_number']) &&  trim($data['selected_number']['value']) !== '')
            && (
                (isset($data['selected_number_price']) && trim($data['selected_number_price']['value']) !== '')
                || (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
            )
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        $checkoutQuote = $this->_checkoutSession->getQuote();
        $isSimProducts = false;
        $isInstallment = false;
        if ($checkoutQuote->getItemsCount() > 0) {
            $checkoutQuoteItems = $checkoutQuote->getAllItems();
            foreach ($checkoutQuoteItems as $checkoutQuoteItem) {
                $checkoutOptionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($checkoutQuoteItem);
                if($checkoutOptionCollection->getSize() > 0){
                    $checkoutOptions = $checkoutOptionCollection->getOptionsByItem($checkoutQuoteItem);
                    if ($checkoutOptions) {
                        $this->saveLog('Checkout options passed');
                        $checkoutAdditionalOptions = [];
                        foreach ($checkoutOptions as $checkoutOption) {
                            if ($checkoutOption->getCode() == 'additional_options') {
                                $checkoutAdditionalOptions = $this->_json->unserialize($checkoutOption->getValue());
                            }
                        }
                        $this->saveLog('Checkout option foreach passed');
                        if (count($checkoutAdditionalOptions) > 0) {
                            $this->saveLog('Checkout additional options');
                            $this->saveLog($checkoutAdditionalOptions);
                            $checkoutValidatePostData = $this->validatePostData($checkoutAdditionalOptions);
                            if ($checkoutValidatePostData) {
                                $isSimProducts = true;
                                $this->saveLog('checkoutValidatePostData');
                                $this->saveLog($isSimProducts);
                            }
                        }
                    }
                }
                $products = $this->_productCollectionFactory->create()
                            ->addAttributeToSelect('*')
                            ->addFieldToFilter('entity_id', $checkoutQuoteItem->getProduct()->getId())
                            ->load();
                foreach($products as $product) {
                    if ($product->getCustomAttribute('is_installment')) {
                        $attributeValueData = $product->getCustomAttribute('is_installment')->getValue();
                        if ($attributeValueData) {
                            $isInstallment = true;
                            $productId = $checkoutQuoteItem->getProduct()->getId();
                        }
                    }
                }
            }
        }

        $this->saveLog('RemoveAndUnLockWhenLoggedIn');
        $data = $this->_request->getParams();
        $this->saveLog("Requested Params");
        $this->saveLog($data);
        $isSimProduct = false;
        $quote = $observer->getEvent()->getQuote();
        if ($quote->getItemsCount() > 0) {
            $quoteItems = $quote->getAllItems();
            $this->saveLog('quoteItems');
            foreach ($quoteItems as $quoteItem) {
                $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                if($optionCollection->getSize() > 0){
                    $this->saveLog('optionCollection');
                    $this->saveLog('optionCollection passed');
                    $options = $optionCollection->getOptionsByItem($quoteItem);
                    if ($options) {
                        $this->saveLog('option passed');
                        $additionalOptions = [];
                        foreach ($options as $option) {
                            if ($option->getCode() == 'additional_options') {
                                $additionalOptions = $this->_json->unserialize($option->getValue());
                            }
                        }
                        $this->saveLog('option foreach passed');
                        if (count($additionalOptions) > 0) {
                            $validatePostData = $this->validatePostData($additionalOptions);
                            if ($validatePostData) {
                                $this->saveLog('additionalOptions');
                                $this->saveLog($additionalOptions);
                                $this->saveLog('Quote Id');
                                $this->saveLog($quote->getId());
                                $this->saveLog('Quote Item Id');
                                $this->saveLog($quoteItem->getItemId());
                                if ($isSimProducts) {
                                    try {
                                        $this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                                    } catch (\Exception $e) {
                                        $this->saveLog($e->getMessage());
                                        $this->saveLog($e);
                                    }
                                }
                            } else {
                                if ($isSimProducts) {
                                    try {
                                        //$this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                                    } catch (\Exception $e) {
                                        $this->saveLog($e->getMessage());
                                        $this->saveLog($e);
                                    }   
                                }
                            }
                        } else {
                            if ($isSimProducts) {
                                try {
                                    //$this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                                } catch (\Exception $e) {
                                    $this->saveLog($e->getMessage());
                                    $this->saveLog($e);
                                }   
                            }
                        }
                    }
                }
                if ($isInstallment) {
                    if ($productId != $quoteItem->getProduct()->getId()) {
                        $this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                    }
                } else {
                    $productsData = $this->_productCollectionFactory->create()
                            ->addAttributeToSelect('*')
                            ->addFieldToFilter('entity_id', $quoteItem->getProduct()->getId())
                            ->load();
                    foreach($productsData as $product) {
                        if ($product->getCustomAttribute('is_installment')) {
                            $attributeValueData = $product->getCustomAttribute('is_installment')->getValue();
                            if ($attributeValueData) {
                                $this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/RemoveAndUnLockWhenLoggedIn.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Unlock Number On Time => ' . print_r($data, true));
    }
}
