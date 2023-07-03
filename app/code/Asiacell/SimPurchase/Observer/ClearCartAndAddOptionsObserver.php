<?php
/**
 * @category   Asiacell
 * @package    Asiacell_Simpurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\SimPurchase\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Quote\Api\CartItemRepositoryInterface;
use Asiacell\SimPurchase\Helper\SimPurchaseData;
use Magento\Checkout\Model\Session;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Framework\Serialize\SerializerInterface;

class ClearCartAndAddOptionsObserver implements ObserverInterface
{
    /**
     * @var CartItemRepositoryInterface
     */
    protected $_cartItemRepository;

    /**
     * @var SimPurchaseData
     */
    protected $_simPurchaseData;

    /**
     * @var Session
     */
    protected $_checkoutSession;

    /**
     * @var CategoryFactory
     */
    protected $_categoryFactory;

    /**
     * @var SerializerInterface
     */
    private $_serializer;

    /**
     * @param CartItemRepositoryInterface $cartItemRepository
     * @param SimPurchaseData $simPurchaseData
     * @param Session $checkoutSession
     * @param CategoryFactory $categoryFactory
     * @param SerializerInterface $serializer
     */
    public function __construct(
        CartItemRepositoryInterface $cartItemRepository,
        SimPurchaseData $simPurchaseData,
        Session $checkoutSession,
        CategoryFactory $categoryFactory,
        SerializerInterface $serializer
    ) {
        $this->_cartItemRepository = $cartItemRepository;
        $this->_simPurchaseData = $simPurchaseData;
        $this->_checkoutSession = $checkoutSession;
        $this->_categoryFactory = $categoryFactory;
        $this->_serializer = $serializer;
    }

    /**
     * Do reservation of selected number
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        // To clear cart
        $this->saveLog('Clear Cart');
        $quote = $this->_checkoutSession->getQuote();
        $this->saveLog($quote->getItemsCount());
        if ($quote->getItemsCount() > 0) {
            $this->saveLog('Current cart has item');
            $quoteItems = $quote->getAllVisibleItems();
            foreach ($quoteItems as $quoteItem) {
                $categoryIds = $quoteItem->getProduct()->getCategoryIds();
                $simPurchaseCatId = $this->_simPurchaseData->getSPCatId();
                $category = $this->_categoryFactory->create()->load($simPurchaseCatId);
                $subCategories = $category->getChildrenCategories();
                if (count($subCategories) > 0) {
                    $subCategorieIds = [];
                    foreach ($subCategories as $subCategorie) {
                        $subCategorieIds[] = $subCategorie->getId();
                    }
                    $matchValue = array_intersect($subCategorieIds, $categoryIds);
                    $this->saveLog('Match Category Ids');
                    $this->saveLog($matchValue);
                    if (!empty($matchValue)) {
                        $this->_cartItemRepository->deleteById($quote->getId(), $quoteItem->getItemId());
                    }
                }
            }
        }

        // To add additional option to identify device products
        /* $item = $observer->getQuoteItem();
        $additionalOptions = array();
        if ($additionalOption = $item->getOptionByCode('additional_options')) {
            $additionalOptions = $this->_serializer->unserialize($additionalOption->getValue());
        }

        $additionalOptions['selected_product_type'] = [
            'label' => 'is_device_product',
            'value' => true
        ];

        if (count($additionalOptions) > 0) {
            $item->addOption(array(
                'product_id' => $item->getProductId(),
                'code' => 'additional_options',
                'value' => $this->_serializer->serialize($additionalOptions)
            ));
        } */
    }

    /**
     * Print log
     * 
     * @return void
     */
    public function saveLog($data)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/ClearCartBasedOnProduct.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('Clear Cart => ' . print_r($data, true));
    }
}
