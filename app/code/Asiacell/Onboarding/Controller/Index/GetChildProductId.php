<?php

namespace Asiacell\Onboarding\Controller\Index;

use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Catalog\Helper\Output as CatalogHelperOutput;
use Magento\Store\Model\StoreManagerInterface;
use Asiacell\Onboarding\Helper\Data;
use Asiacell\Onboarding\ViewModel\SimOnboarding;

class GetChildProductId extends \Magento\Framework\App\Action\Action
{
    private $logger;

    private $formKeyValidator;

    protected $messageManager;

    private $catalogHelperOutput;

    private $storeManager;

    private $helperData;

    private $simOnboardingViewModel;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        PsrLoggerInterface $logger,
        Validator $formKeyValidator,
        ManagerInterface $messageManager,
        CatalogHelperOutput $catalogHelperOutput,
        StoreManagerInterface $storeManager,
        Data $helperData,
        SimOnboarding $simOnboardingViewModel
    ) {
        $this->logger = $logger;
        $this->formKeyValidator = $formKeyValidator;
        $this->messageManager = $messageManager;
        $this->catalogHelperOutput = $catalogHelperOutput;
        $this->storeManager = $storeManager;
        $this->helperData = $helperData;
        $this->simOnboardingViewModel = $simOnboardingViewModel;
        parent::__construct($context);
    }

    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $validatePostData = $this->_validatePostData($data);
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if ($this->getRequest()->isPost() && $validatePostData) {
                try {
                    $response = [];
                    $requestData = $this->getRequest()->getParams();
                    $response = $this->getChildProductOfConfigByAttrValue($requestData);
                    $resultJson->setData(
                        [
                            "success" => true,
                            "message" => $response
                        ]
                    );
                } catch (LocalizedException $e) {
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                } catch (\Exception $e) {
                    $this->logger->critical('Asiacell GetChildProductId error');
                    $this->logger->critical($e);
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                }
        } else {
            $message = __('Something went wrong with your request. Please try again later.');
            $this->messageManager->addErrorMessage($message);
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => $message
                ]
            );
        }

        return $resultJson;
    }

    protected function _validatePostData($data)
    {
        $validate = true;
        if (trim($data['config_product_id']) === '') {
            $validate = false;
        }
        if (trim($data['attr_code']) === '') {
            $validate = false;
        }
        if (trim($data['attr_value']) === '') {
            $validate = false;
        }
        if (trim($data['sim_type']) === '') {
            $validate = false;
        }
        return $validate;
    }

    public function getChildProductOfConfigByAttrValue($data)
    {
        $result = [];
        $result['number_price'] = 0;
        $result['selected_number_price'] = 0;
        $product = $this->simOnboardingViewModel->getLoadedProduct($data['config_product_id']);
        $storeId = $this->storeManager->getStore()->getId();
        $currencySymbol = $this->simOnboardingViewModel->getCurrencySymbol();
        if ($product->getTypeID() == \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE) {
            $productTypeInstance = $product->getTypeInstance();
            $productTypeInstance->setStoreFilter($storeId, $product);
            $usedProducts = $productTypeInstance->getUsedProducts($product);
            foreach ($usedProducts as $child) {
                $customValue = $child->getData($data['attr_code']);
				$result['special_benefits'] = @implode(", ",$child->getAttributeText('special_benefits'));
                if ($customValue == $data['attr_value']) {
                    $result['child_product_id'] = $child->getId();
                    $result['child_product_name'] = $child->getName();
                    $result['child_product_sku'] = $child->getSku();
                    $selectedProductLineType = $product->getAttributeText('line_type');
                    $childProduct = $this->simOnboardingViewModel->getLoadedProduct($child->getId());
                    if (strtolower($selectedProductLineType) == 'postpaid') {
                        $allowNumberSelection = $childProduct->getAllowNumberSelection();
                        $result['allow_number_selection'] = $allowNumberSelection;
                        $numberClassValues = explode(',', $childProduct->getNumberSelectionClassName());
                        $result['number_class'] = $numberClassValues;
                        $result['product_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $childProduct->getPrice())) . ' / ' . __('Month');
                        $result['due_monthly'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $childProduct->getPrice()));
                        $productUpfrontPrice = 0;
                        $simPrice = 0;
                        $upfrontPrice = 0;
                        if ($childProduct->getUpfrontPrice() != '') {
                            $upfrontPrice = $childProduct->getUpfrontPrice();
                        }
                        $simType = isset($data['sim_type']) ? $data['sim_type'] : '';
                        if (strtolower($simType) == 'esim') {
                            $simPrice = $childProduct->getEsimPrice();
                            if ($simPrice == '') {
                                $simPrice = $this->helperData->getConfigValue(Data::ESIM_PRICE);
                            }
                        }
                        $productUpfrontPrice = $upfrontPrice + $simPrice;
                        $result['upfront_price'] = $productUpfrontPrice;
                        $result['product_upfront_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $productUpfrontPrice));
                    } else if (strtolower($selectedProductLineType) == 'prepaid') {
                        $result['allow_number_selection'] = 1;
                        $result['number_class'] = ['Normal', 'Special'];
                        if ($childProduct->getAllowPremiumNumber()) {
                            $result['number_class'] = ['Premium'];
                        }
                        $planValidity = ($childProduct->getValidity()) ? $childProduct->getValidity() : 0;
                        $validitydays = floor($planValidity/365);
                        if ($validitydays == 1) {
                            $validityLabel = __('Year');
                        } else if ($validitydays < 1) {
                            $validitydays = floor($planValidity/30);
                            if ($validitydays <= 1) {
                                $validityLabel = __('Month');
                            } else {
                                $validityLabel = __('%1 Months', $validitydays);
                            }
                        }
                        $result['product_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $childProduct->getPrice())) . ' / ' . $validityLabel;
                        $result['due_monthly'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $childProduct->getPrice()));
                        $productUpfrontPrice = 0;
                        $numberPrice = isset($data['number_price']) ? (float) $data['number_price'] : 0;
                        $result['number_price'] = $numberPrice;
                        $result['selected_number_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $numberPrice));
                        if ($product->getAllowPremiumNumber()) {
                            $numberPrice = 0;
                        }
                        $simPrice = 0;
                        $upfrontPrice = $childProduct->getPrice();
                        $simType = isset($data['sim_type']) ? $data['sim_type'] : '';
                        if (strtolower($simType) == 'esim') {
                            $simPrice = $childProduct->getEsimPrice();
                            if ($simPrice == '') {
                                $simPrice = $this->helperData->getConfigValue(Data::ESIM_PRICE);
                            }
                        }
                        $productUpfrontPrice = $upfrontPrice + $simPrice + $numberPrice;
                        $result['upfront_price'] = $productUpfrontPrice;
                        $result['product_upfront_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $productUpfrontPrice));
                    }
                }
            }
        } else if ($product->getTypeID() == \Magento\Catalog\Model\Product\Type::TYPE_SIMPLE) {
            $result['child_product_id'] = $product->getId();
            $result['child_product_name'] = $product->getName();
            $result['child_product_sku'] = $product->getSku();
			$result['special_benefits'] = @implode(", ",$product->getAttributeText('special_benefits'));
            $selectedProductLineType = $product->getAttributeText('line_type');
            if (strtolower($selectedProductLineType) == 'postpaid') {
                $result['allow_number_selection'] = $product->getAllowNumberSelection();
                $numberClassValues = explode(',', $product->getNumberSelectionClassName());
                $result['number_class'] = $numberClassValues;
                $result['product_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $product->getPrice())) . ' / ' . __('Month');
                $result['due_monthly'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $product->getPrice()));
                $productUpfrontPrice = 0;
                $simPrice = 0;
                $upfrontPrice = 0;
                if ($product->getUpfrontPrice() != '') {
                    $upfrontPrice = $product->getUpfrontPrice();
                }
                $simType = isset($data['sim_type']) ? $data['sim_type'] : '';
                if (strtolower($simType) == 'esim') {
                    $simPrice = $product->getEsimPrice();
                    if ($simPrice == '') {
                        $simPrice = $this->helperData->getConfigValue(Data::ESIM_PRICE);
                    }
                }
                $productUpfrontPrice = $upfrontPrice + $simPrice;
                $result['upfront_price'] = $productUpfrontPrice;
                $result['product_upfront_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $productUpfrontPrice));
            } else if (strtolower($selectedProductLineType) == 'prepaid') {
                $result['allow_number_selection'] = 1;
                $result['number_class'] = ['Normal', 'Special'];
                if ($product->getAllowPremiumNumber()) {
                    $result['number_class'] = ['Premium'];
                }
                $planValidity = ($product->getValidity()) ? $product->getValidity() : 0;
                $validitydays = floor($planValidity/365);
                if ($validitydays == 1) {
                    $validityLabel = __('Year');
                } else if ($validitydays < 1) {
                    $validitydays = floor($planValidity/30);
                    if ($validitydays <= 1) {
                        $validityLabel = __('Month');
                    } else {
                        $validityLabel = __('%1 Months', $validitydays);
                    }
                }
                $result['product_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $product->getPrice())) . ' / ' . $validityLabel;
                $result['due_monthly'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $product->getPrice()));
                $productUpfrontPrice = 0;
                $numberPrice = isset($data['number_price']) ? (float) $data['number_price'] : 0;
                $result['number_price'] = $numberPrice;
                $result['selected_number_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $numberPrice));
                if ($product->getAllowPremiumNumber()) {
                    $numberPrice = 0;
                }
                $simPrice = 0;
                $upfrontPrice = $product->getPrice();
                $simType = isset($data['sim_type']) ? $data['sim_type'] : '';
                if (strtolower($simType) == 'esim') {
                    $simPrice = $product->getEsimPrice();
                    if ($simPrice == '') {
                        $simPrice = $this->helperData->getConfigValue(Data::ESIM_PRICE);
                    }
                }
                $productUpfrontPrice = $upfrontPrice + $simPrice + $numberPrice;
                $result['upfront_price'] = $productUpfrontPrice;
                $result['product_upfront_price'] = str_replace($currencySymbol, $currencySymbol.' ', $this->simOnboardingViewModel->getFormattedPrice((float) $productUpfrontPrice));
            }
        }

        if ($additional = $this->simOnboardingViewModel->getVisibleProductAttributes($product)) {
            $additionalData = [];
            $i = 0;
            foreach ($additional as $data) {
                $additionalData[$i]['label'] = $data['label'];
                $additionalData[$i]['value'] = $this->catalogHelperOutput->productAttribute($product, $data['value'], $data['code']);
                $i++;
            }
            $result['plan_additional_info'] = $additionalData;
        }
		if(empty($result['special_benefits']) && !empty($result['child_product_id'])){
			
			$child_product_id = $result['child_product_id'];
			
			$child_product = $this->simOnboardingViewModel->getLoadedProduct($child_product_id);
			$attribute_string = $child_product->getResource()->getAttribute('special_benefits')->getFrontend()->getValue($child_product);
			$result['special_benefits'] = $attribute_string;
			//$attribute_array = explode(', ', $attribute_string);
			//@implode(",",$child_product->getAttributeText('special_benefits'));
		}
		/*
         $childProduct = $this->configurable->getProductByAttributes($data['super_attribute'], $product);
        if ($childProduct->getId()) {
            $result['child_product_id'] = $childProduct->getId();
        } */

        return $result;
    }
}
