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

namespace Magedelight\Storepickup\ViewModel;

use Magedelight\Storepickup\Api\StorelocatorRepositoryInterface;
use Magedelight\Storepickup\Helper\Storelocator as LocatorHelper;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Catalog\Model\Product;
use Magento\Directory\Model\CountryFactory;

class StoreList implements ArgumentInterface
{
    /**
     * @var StorelocatorRepositoryInterface
     */
    private $storelocatorRepository;
    /**
     * @var SearchCriteriaBuilder
     */
    private $searchCriteriaBuilder;

    /**
     * @var Registry
     */
    protected $registry;

    /**
     * @var Product
     */
    private $product;

    /**
     * @var array
     */
    protected $storeIds = [];

    /**
     * @var LocatorHelper
     */
    protected $helper;

    /**
     * @var CountryFactory
     */
    protected $countryFactory;

    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    protected $storeManager;

    /**
     * StoreList constructor.
     * @param StorelocatorRepositoryInterface $storelocatorRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param LocatorHelper $helper
     * @param Registry $registry
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param CountryFactory $countryFactory
     */
    public function __construct(
        StorelocatorRepositoryInterface $storelocatorRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        LocatorHelper $helper,
        Registry $registry,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        CountryFactory $countryFactory
    ) {
        $this->storelocatorRepository = $storelocatorRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->helper = $helper;
        $this->registry = $registry;
        $this->storeManager = $storeManager;
        $this->countryFactory = $countryFactory;
    }

    /**
     * Getitems
     *
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getItems()
    {
        $searchCriteria = $this->searchCriteriaBuilder
                        ->addFilter('is_active', 1, 'eq')
                        ->create();
        $searchResult = $this->storelocatorRepository->getList($searchCriteria);
        return $searchResult->getItems();
    }

    /**
     * Get current product
     *
     * @return mixed
     * @throws LocalizedException
     */
    public function getCurrentProduct()
    {
        if ($this->product===null) {
            $this->product = $this->registry->registry('product');

            if (!$this->product->getId()) {
                throw new LocalizedException(__('Failed to initialize product'));
            }
        }

        return $this->product->getId();
    }

    /**
     * Get All validate
     *
     * @return array
     * @throws LocalizedException
     */
    public function getAllValidateStoreIds()
    {
        if (empty($this->storeIds)) {
            $stores = $this->getItems();
            $currentProduct = $this->getCurrentProduct();
            foreach ($stores as $store) {
                /* @var $store \Magedelight\Storepickup\Model\Storelocator */
                $allProducts = $store->getAllValidateProductIds();

                if ($store->getIsActive() &&
                    in_array($currentProduct, $allProducts) &&
                    in_array($this->getStoreId(), $store->getData('store_ids'))) {
                    $this->storeIds[] =  $store;
                }
            }
        }
        return $this->storeIds;
    }

    /**
     * Show product
     *
     * @return bool
     */
    public function showProductAvailability()
    {
        return $this->helper->isStoreAvailabilityEnabled();
    }

    /**
     * Filter output
     *
     * @param string $string
     * @return mixed
     */
    public function filterOutputHtml($string)
    {
        return str_replace('\n', ', ', $string);
    }

    /**
     * Get Country
     *
     * @param string $countryCode
     * @return string
     */
    public function getCountryByCode($countryCode)
    {
        return $this->countryFactory->create()->loadByCode($countryCode)->getName();
    }

    /**
     * Get store
     *
     * @return int
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getStoreId()
    {
        return $this->storeManager->getStore()->getId();
    }
}
