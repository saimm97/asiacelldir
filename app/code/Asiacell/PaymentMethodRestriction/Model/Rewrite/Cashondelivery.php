<?php
/**
 * @category   Asiacell
 * @package    Asiacell_PaymentMethodRestriction
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\PaymentMethodRestriction\Model\Rewrite;

use Magento\Framework\DataObject;
use Magento\Quote\Model\ResourceModel\Quote\Item\Option\CollectionFactory as ItemOptionCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Cash on delivery payment method model
 *
 * @api
 * @since 100.0.2
 */
class Cashondelivery extends \Magento\OfflinePayments\Model\Cashondelivery
{
    /**
     * @var ItemOptionCollectionFactory
     */
    protected $_itemOptionCollectionFactory;

    /**
     * @var Json
     */
    protected $_json;

    /**
     * @param \Magento\Framework\Model\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory
     * @param \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory
     * @param \Magento\Payment\Helper\Data $paymentData
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param Logger $logger
     * @param ItemOptionCollectionFactory $itemOptionCollectionFactory
     * @param Json $json
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory,
        \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory,
        \Magento\Payment\Helper\Data $paymentData,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Payment\Model\Method\Logger $logger,
        ItemOptionCollectionFactory $itemOptionCollectionFactory,
        Json $json
    ) {
        $this->_itemOptionCollectionFactory = $itemOptionCollectionFactory;
        $this->_json = $json;
        parent::__construct(
            $context,
            $registry,
            $extensionFactory,
            $customAttributeFactory,
            $paymentData,
            $scopeConfig,
            $logger
        );
    }

    /**
     * Validate the add to cart request
     */
    protected function validatePostData($data)
    {
        $validate = false;
        if (!empty($data)
            && (isset($data['selected_number']) && trim($data['selected_number']['value']) !== '')
            && (isset($data['selected_number_reserve']) && trim($data['selected_number_reserve']['value']) !== '')
        ) {
            $validate = true;
        }
        return $validate;
    }

    /**
     * Check whether payment method can be used
     *
     * @param \Magento\Quote\Api\Data\CartInterface|null $quote
     * @return bool
     * @deprecated 100.2.0
     */
    public function isAvailable(\Magento\Quote\Api\Data\CartInterface $quote = null)
    {
        if (!$this->isActive($quote ? $quote->getStoreId() : null)) {
            return false;
        }

        if ($quote) {
            if ($quote->getIsVirtual()) {
                return false;
            }
        }

        if ($quote) {
            if ($quote->getItemsCount() > 0) {
                $quoteItems = $quote->getAllItems();
                foreach ($quoteItems as $quoteItem) {
                    /* if ($quoteItem->getIsVirtual()) {
                        return false;
                    } */
                    $optionCollection = $this->_itemOptionCollectionFactory->create()->addItemFilter($quoteItem);
                    if ($optionCollection->getSize() > 0) {
                        $options = $optionCollection->getOptionsByItem($quoteItem);
                        if ($options) {
                            $additionalOptions = [];
                            foreach ($options as $option) {
                                if ($option->getCode() === 'additional_options') {
                                    $additionalOptions = $this->_json->unserialize($option->getValue());
                                }
                            }
                            if (count($additionalOptions) > 0) {
                                $validatePostData = $this->validatePostData($additionalOptions);
                                if ($validatePostData) {
                                    if (isset($additionalOptions['sim_payment_option_type']) && $additionalOptions['sim_payment_option_type']['value'] != '2') {
                                        return false;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        $checkResult = new DataObject();
        $checkResult->setData('is_available', true);

        // for future use in observers
        $this->_eventManager->dispatch(
            'payment_method_is_active',
            [
                'result' => $checkResult,
                'method_instance' => $this,
                'quote' => $quote
            ]
        );

        return $checkResult->getData('is_available');
    }
}
