<?php

namespace AsiaCell\Navigation\Model\Layer\Filter;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\StateException;
use Mirasvit\LayeredNavigation\Api\Data\AttributeConfigInterface;
use Mirasvit\LayeredNavigation\Model\Config\HorizontalBarConfig;
use Mirasvit\LayeredNavigation\Model\Config\Source\HorizontalFilterOptions;
use Mirasvit\LayeredNavigation\Model\ResourceModel\Fulltext\Collection;
use Mirasvit\LayeredNavigation\Service\FilterDataService;

class DecimalPlugin
{
    protected static bool $isAdded = true;
    /**
     * @var array
     */
    protected $facetedData;

    protected FilterDataService $filterDataService;
    protected HorizontalBarConfig $horizontalBarConfig;

    public function __construct(
        HorizontalBarConfig $horizontalFiltersConfig,
        FilterDataService $filterDataService,
        HorizontalBarConfig $horizontalBarConfig
    ) {
        $this->filterDataService       = $filterDataService;
        $this->horizontalBarConfig = $horizontalBarConfig;
    }

    /**
     * @throws StateException
     * @throws LocalizedException
     */
    public function aroundGetFacetedData(
        \Mirasvit\LayeredNavigation\Model\Layer\Filter\Decimal $subject,
        \Closure $proceed,
    ) {

        // Custom logic here
        // You can modify the behavior of the method or add additional functionality
        // Call the original method
//        $result = $proceed();
        if ($this->facetedData === null) {
            /** @var Collection $productCollection */
            $productCollection = $subject->getLayer()->getProductCollection();
            $attribute         = $subject->getAttributeModel();
            $attributeConfig   = $subject->getAttributeConfig($subject->getRequestVar());

            if (true) {
                if (($horizontalFiltersConfig = $this->horizontalBarConfig->getFilters($subject->getStoreId()))
                    && ((is_array($horizontalFiltersConfig) && isset($horizontalFiltersConfig[0])
                            && $horizontalFiltersConfig[0] == 'price')
                        || ($horizontalFiltersConfig == HorizontalFilterOptions::ALL_FILTERED_ATTRIBUTES))) {
                    $productCollection->getData(); /*todo need if only price horizontal enabled*/
                }

                $requestBuilder = clone $productCollection->getCloneRequestBuilder();

                $requestBuilder->removePlaceholder($attribute->getAttributeCode());
                $requestBuilder->removePlaceholder($attribute->getAttributeCode() . '.from');
                $requestBuilder->removePlaceholder($attribute->getAttributeCode() . '.to');

                $queryRequest = $requestBuilder->create();

                $facets = $this->filterDataService->getFilterBucketData($queryRequest, $attribute->getAttributeCode());
            } elseif (self::$isAdded) {
                return [];
            } else {
                $facets = $productCollection->getFacetedData($attribute->getAttributeCode());
            }
//            dd("sdfsdf");

            $this->facetedData = $facets;
            $result = $this->facetedData;
        }
        // Modify or process the result if needed

        // Return the modified or processed result
        return $result;
    }
}
