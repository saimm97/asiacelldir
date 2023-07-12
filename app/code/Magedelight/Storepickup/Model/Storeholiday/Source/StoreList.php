<?php
/**
 * Magedelight
 * Copyright (C) 2019 Magedelight <info@magedelight.com>
 *
 * @category Magedelight
 * @package Magedelight_Storepickup
 * @copyright Copyright (c) 2019 Mage Delight (http://www.magedelight.com/)
 * @license http://opensource.org/licenses/gpl-3.0.html GNU General Public License,version 3 (GPL-3.0)
 * @author Magedelight <info@magedelight.com>
 */

namespace Magedelight\Storepickup\Model\Storeholiday\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magedelight\Storepickup\Model\ResourceModel\Storelocator\CollectionFactory;

class StoreList implements OptionSourceInterface
{
    /**
     * @var CollectionFactory
     */
    protected $collectionFactory;

    /**
     * StoreList constructor
     *
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        CollectionFactory $collectionFactory
    ) {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * Get options as key value pair
     *
     * @return array
     */
    public function toOptionArray()
    {
        $storelocator = $this->collectionFactory->create();
        if ($storelocator->getSize() < 1) {
            $_options[] = ['label' => '', 'value' => ''];
            return $_options;
        }
        foreach ($storelocator as $option) {
            $_options[] = [
                'value' => $option['storelocator_id'],
                'label' => $option['storename'],
            ];
        }
        return $_options;
    }
}
