<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SimPurchase\Cron;

use Magento\Quote\Model\QuoteRepository;
use Magento\Quote\Model\ResourceModel\Quote\CollectionFactory;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartItemRepositoryInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Quote\Model\QuoteIdMaskFactory;
use Asiacell\SimPurchase\Helper\SimPurchaseData;

class ClearSimItemFromCartToUnlockNumber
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
     * @param QuoteRepository $quoteRepository
     * @param CollectionFactory $quoteCollectionFactory
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param Json $json
     * @param CartItemRepositoryInterface $cartItemRepository
     * @param DateTime $date
     * @param TimezoneInterface $timezoneInterface
     * @param QuoteIdMaskFactory $quoteIdMaskFactory
     * @param SimPurchaseData $simPurchaseData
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
        SimPurchaseData $simPurchaseData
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
    }

    /**
     * Clear Cart On Every 2 Hours to UnLock Number
     *
     * @return void
     */
    public function execute()
    {
        /* $fromTime = new \DateTime('now', new \DateTimezone('Asia/Kolkata'));
        $fromTime->sub(\DateInterval::createFromDateString('5 minutes'));
        $fromDateTime = $fromTime->format('Y-m-d H:i:s');
        $this->saveLog('fromDate');
        $this->saveLog($fromDateTime);
        exit; */
        $timeAllocation = $this->_simPurchaseData->getNumberUnlockTimeAllocation();
        $formatedTimeAllocation = " -".$timeAllocation." minutes";
        $date = $this->_timezoneInterface->date()->format('Y-m-d H:i:s'); // current date
        $fromDateTime = $this->_date->date('Y-m-d H:i:s', strtotime($date.$formatedTimeAllocation)); //before 2 hours
        $this->saveLog('fromDateTime');
        $this->saveLog($fromDateTime);
        $quoteCollection = $this->_quoteCollectionFactory->create();
        $quoteCollection->addFieldToFilter('is_active', true);
        //$quoteCollection->addFieldToFilter('is_unlock', false);
        $quoteCollection->addFieldToFilter('updated_at', ['lteq' => $fromDateTime]);
 
        if($quoteCollection->getSize() > 0) {
            foreach ($quoteCollection as $quote) {
                if ($quote->getIsActive()) {
                    $quoteFullObject = $this->_quoteRepository->get($quote->getId());
                    $quoteItems = $quoteFullObject->getAllVisibleItems();
                    if (!is_null($quoteItems)) {
                        foreach ($quoteItems as $quoteItem) {
                            $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                            if($optionCollection->getSize() > 0){
                                $this->saveLog('optionCollection passed');
                                $options = $optionCollection->getOptionsByItem($quoteItem);
                                if ($options) {
                                    $additionalOptions = [];
                                    foreach ($options as $option) {
                                        if ($option->getCode() === 'additional_options') {
                                            $additionalOptions = $this->_json->unserialize($option->getValue());
                                        }
                                    }
                                    $this->saveLog('option foreach passed');
                                    if (count($additionalOptions) > 0) {
                                        $validatePostData = $this->validatePostData($additionalOptions);
                                        if ($validatePostData) {
                                            $this->saveLog('additionalOptions');
                                            $this->saveLog($additionalOptions, true);
                                            $this->saveLog('Quote Id');
                                            $this->saveLog($quote->getId(), true);
                                            $this->saveLog('Quote Item Id');
                                            $this->saveLog($quoteItem->getItemId(), true);
                                            try {
                                                $this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                                            } catch (\Exception $e) {
                                                $this->saveLog($e->getMessage());
                                                $this->saveLog($e);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    $quoteFullObject->setIsUnlock(true);
                    $quoteFullObject->save($quote);
                }
            }
        }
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
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/UnlockNumberOnTime.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Unlock Number On Time => ' . print_r($data, true));
    }
}
