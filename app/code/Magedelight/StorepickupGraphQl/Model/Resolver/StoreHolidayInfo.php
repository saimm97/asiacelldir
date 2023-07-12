<?php
/**
 * Magedelight
 * Copyright (C) 2019 Magedelight <info@magedelight.com>
 *
 * @category Magedelight
 * @package Magedelight_StorepickupGraphQl
 * @copyright Copyright (c) 2019 Mage Delight (http://www.magedelight.com/)
 * @license http://opensource.org/licenses/gpl-3.0.html GNU General Public License,version 3 (GPL-3.0)
 * @author Magedelight <info@magedelight.com>
 */
 
declare(strict_types=1);

namespace Magedelight\StorepickupGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Resolver\Argument\SearchCriteria\Builder as SearchCriteriaBuilder;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magedelight\Storepickup\Api\StoreInformationManagementInterface;

/**
 * Class StoreHolidayInfo
 * @package Magedelight\StorepickupGraphQl\Model\Resolver
 */
class StoreHolidayInfo implements ResolverInterface
{
    /**
     * @var StoreInformationManagementInterface
     */
    protected $storeInformationManagement;

    /**
     * StoreHolidayInfo constructor.
     * @param StoreInformationManagementInterface $storeInformationManagement
     */
    public function __construct(
        StoreInformationManagementInterface $storeInformationManagement
    ) {
        $this->storeInformationManagement = $storeInformationManagement;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, array $value = null, array $args = null)
    {
        if (!isset($args['storelocator_id']) || empty($args['storelocator_id'])) {
            throw new GraphQlInputException(__('"storelocator_id" argument should be specified and not empty'));
        }

        $storeHoliday = $this->storeInformationManagement->getStoreHolidayInformation($args['storelocator_id']);

        return [
            'dates' => array(
                'repetitive' => $storeHoliday[0]['dates']['repetitive'],
                'normal' => $storeHoliday[0]['dates']['normal'],
                'shipping_off_day' => $storeHoliday[0]['dates']['shipping_off_day']
            ),
            'days' => $storeHoliday[0]['days'],
            'details' => $storeHoliday[0]['details']
        ];
    }
}