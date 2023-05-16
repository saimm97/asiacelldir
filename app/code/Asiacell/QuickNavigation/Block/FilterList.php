<?php
/**
 * Mirasvit
 *
 * This source file is subject to the Mirasvit Software License, which is available at http://mirasvit.com/license/.
 * Do not edit or add to this file if you wish to upgrade the to newer versions in the future.
 * If you wish to customize this module for your needs, please refer to http://www.magentocommerce.com for more information.
 *
 * @copyright Copyright (C) 2018 Mirasvit (http://mirasvit.com/)
 */

namespace Asiacell\QuickNavigation\Block;

use Magento\Catalog\Model\Layer\Filter\Item;
use Magento\Catalog\Model\Layer\Resolver as LayerResolver;
use Magento\Framework\View\Element\Template;
use Mirasvit\QuickNavigation\Model\ConfigProvider;
use Asiacell\QuickNavigation\Service\PredictService;

class FilterList extends Template
{
    private $configProvider;

    private $predictService;

    private $layerResolver;

    public function __construct(
        ConfigProvider $configProvider,
        PredictService $predictService,
        LayerResolver $layerResolver,
        Template\Context $context,
        array $data = []
    ) {
        $this->configProvider = $configProvider;
        $this->predictService = $predictService;
        $this->layerResolver  = $layerResolver;

        parent::__construct($context, $data);
    }

    /**
     * @return Item[]
     */
    public function getFilterItems()
    {
        if (!$this->configProvider->isEnabled()) {
            return [];
        }

        return $this->predictService->getFilterItems();
    }

    public function isSelected(Item $item)
    {
        foreach ($this->layerResolver->get()->getState()->getFilters() as $filterItem) {
            if ($filterItem->getName() == $item->getName() &&
                $filterItem->getValueString() === $item->getValueString()) {
                return true;
            }
        }

        return false;
    }
}
