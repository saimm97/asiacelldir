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

namespace Magedelight\Storepickup\Model\Source;

use Magento\Framework\Option\ArrayInterface;
use Magento\Directory\Model\ResourceModel\Region\CollectionFactory as RegionCollectionFactory;

class Region implements ArrayInterface
{
    /**
     * @var RegionCollectionFactory
     */
    protected $regionCollectionFactory;

    /**
     * @var array
     */
    protected $options;

    /**
     * Region constructor
     *
     * @param RegionCollectionFactory $regionCollectionFactory
     */
    public function __construct(RegionCollectionFactory $regionCollectionFactory)
    {
        $this->regionCollectionFactory = $regionCollectionFactory;
    }

    /**
     * Get options as key value pair
     *
     * @return array
     */
    public function toOptionArray()
    {
        if ($this->options===null) {
            $this->options = $this->regionCollectionFactory->create()->toOptionArray(' ');
        }
        return $this->options;
    }

    /**
     * Get options
     *
     * @param array $options
     * @return array
     */
    public function getOptions(array $options = [])
    {
        $regionOptions = $this->toOptionArray($options);
        $_options = [];
        foreach ($regionOptions as $option) {
            $_options[$option['value']] = $option['label'];
        }
        return $_options;
    }
}
