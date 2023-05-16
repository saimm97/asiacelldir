<?php

namespace AsiaCell\Navigation\Service;

use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Resolver as LayerResolver;
use Magento\Framework\Exception\LocalizedException;
use Mirasvit\LayeredNavigation\Model\Config\StateBarConfig;
use Mirasvit\LayeredNavigation\Service\FilterService;

class FilterServicePlugin
{

    /**
     * @var Layer
     */
    private $layerResolver;

    public function __construct(
        LayerResolver $layerResolver,
        StateBarConfig $filterClearBlockConfig
    ) {
        $this->filterClearBlockConfig = $filterClearBlockConfig;
        $this->layerResolver          = $layerResolver->get();
    }

    /**
     * @throws LocalizedException
     */
    public function aroundIsFilterItemChecked(
        FilterService $subject,
        \Closure $proceed,
        $filterItem,
        $multiselect = true
    ) {
        if ($multiselect) {
            // Custom logic for multiselect enabled
            // Modify or replace the logic as per your requirements
            // ...
            return $subject->isMultiselectFilterChecked($filterItem);
        }

        if ($filterItem->getFilter()->getRequestVar() == 'cat') {
            // Custom logic for 'cat' request var
            // Modify or replace the logic as per your requirements
            // ...
            return $filterItem->getValue() == $this->layerResolver->getCurrentCategory()->getId();
        } else {
            $activeFilters = $subject->getActiveFilters();
            $attributeCode = $filterItem->getFilter()->getRequestVar();
            $attributeValue = $filterItem->getValueString();

            if (isset($activeFilters[$attributeCode]) && $activeFilters[$attributeCode] == $attributeValue) {
                // Custom logic for matching active filters
                // Modify or replace the logic as per your requirements
                // ...
                return true;
            }
        }

        // Default behavior if none of the conditions match
        // Modify or replace the logic as per your requirements
        // ...
        return false;
    }

    public function aroundIsFilterCheckedSwatch(
        FilterService $subject,
        \Closure $proceed,
        $attributeCode,
        $option
    ) {
        $activeFilters = $subject->getActiveFilters();
        foreach ($activeFilters as $key => $filter) {
            if ($filter->getFilter()->getRequestVar() == $attributeCode
                && ($filter->getValueString() == $option
                    || $this->inOneRowExist($filter->getValueString(), $option))
            ) {
                return true;
            }
        }

        return false;
    }


    /**
     * @param string $filterValueString
     * @param string $option
     *
     * @return bool
     */
    private function inOneRowExist($filterValueString, $option)
    {
        if ($this->filterClearBlockConfig->isFilterClearBlockInOneRow()) {
            $filterValueStringArray = explode(',', $filterValueString);
            if (array_search($option, $filterValueStringArray) !== false) {
                return true;
            }
        }

        return false;
    }



}
