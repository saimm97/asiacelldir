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
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magedelight\StorepickupGraphQl\Model\CreatStorePickUpService;

/**
 * Class CreatStorePickUp
 * @package Magedelight\StorepickupGraphQl\Model\Resolver
 */
class CreatStorePickUp implements ResolverInterface
{
    /**
     * @var CreatStorePickUpService
     */
    protected $creatStorePickUpService;

    /**
     * CreatStorePickUp constructor.
     * @param CreatStorePickUpService $creatStorePickUpService
     */
    public function __construct(
        CreatStorePickUpService $creatStorePickUpService
    ) {
        $this->creatStorePickUpService = $creatStorePickUpService;
    }

    public function resolve(Field $field, $context, ResolveInfo $info, array $value = null, array $args = null)
    {
        if (empty($args['input']) || !is_array($args['input'])) {
            throw new GraphQlInputException(__('"input" value should be specified'));
        }

        $storeData = $this->creatStorePickUpService->execute($args['input']);

        return ['store_pick_up' => array(
            'storelocator_id' => $storeData->getStorelocatorId(),
            'storename' => $storeData->getStorename(),
            'storeemail' => $storeData->getStoreemail(),
            'is_active' => $storeData->getIsActive(),
            'url_key' => $storeData->getUrlKey(),
            'website_url' => $storeData->getWebsiteUrl(),
            'facebook_url' => $storeData->getFacebookUrl(),
            'twitter_url' => $storeData->getTwitterUrl(),
            'description' => $storeData->getDescription(),
            'address' => $storeData->getAddress(),
            'country_id' => $storeData->getCountryId(),
            'region' => $storeData->getRegion(),
            'region_id' => $storeData->getRegionId(),
            'city' => $storeData->getCity(),
            'zipcode' => $storeData->getZipcode(),
            'telephone' => $storeData->getTelephone(),
            'longitude' => $storeData->getLongitude(),
            'latitude' => $storeData->getLatitude(),
            'storeimage' => $storeData->getStoreimage(),
            'storetime' => $storeData->getStoretime(),
            'meta_title' => $storeData->getMetaTitle(),
            'meta_keywords' => $storeData->getMetaKeywords(),
            'meta_description' => $storeData->getDescription(),
            'conditions' => $storeData->getConditions())
        ];
    }
}