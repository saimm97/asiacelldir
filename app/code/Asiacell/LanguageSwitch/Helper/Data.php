<?php
/**
 *
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Asiacell\LanguageSwitch\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Api\StoreRepositoryInterface;

/**
 * Handles store switching cookie for the frontend storage clean
 *
 * @SuppressWarnings(PHPMD.CookieAndSessionMisuse)
 */
class Data extends \Magento\Framework\App\Helper\AbstractHelper
{
    /**
     * @var CookieMetadataFactory
     */
    private $cookieMetadataFactory;

    /**
     * @var CookieManagerInterface
     */
    private $cookieManager;

    /**
     * @var StoreRepositoryInterface
     */
    protected $storeRepository;

    /**
     * @param Context $context
     * @param CookieMetadataFactory $cookieMetadataFactory
     * @param CookieManagerInterface $cookieManager
     * @param StoreRepositoryInterface $storeRepository,
     */
    public function __construct(
        Context $context,
        CookieMetadataFactory $cookieMetadataFactory,
        CookieManagerInterface $cookieManager,
        StoreRepositoryInterface $storeRepository,
    ) {
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->cookieManager = $cookieManager;
        $this->storeRepository = $storeRepository;
        parent::__construct($context);
    }

    /**
     * Set custom cookie for store
     *
     * @param StoreInterface $targetStore
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Stdlib\Cookie\CookieSizeLimitReachedException
     * @throws \Magento\Framework\Stdlib\Cookie\FailureToSendException
     */
    public function setAsiacellCustomCookieForStore(StoreInterface $targetStore, $cookieName, $cookieValue)
    {
        if ($cookieName == 'section_data_clean') {
            $cookieMetadata = $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setHttpOnly(false)
            ->setDuration(15)
            ->setPath($targetStore->getStorePath());
        } else if ($cookieName == 'store') {
            $cookieMetadata = $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setHttpOnly(false)
            ->setDurationOneYear()
            ->setPath($targetStore->getStorePath())
            ->setSameSite('Lax');
        } else {
            $cookieMetadata = $this->cookieMetadataFactory->createPublicCookieMetadata()
                ->setHttpOnly(false)
                ->setPath($targetStore->getStorePath());
        }
        $this->cookieManager->setPublicCookie($cookieName, $cookieValue, $cookieMetadata);
    }

    /**
     * Return from store object
     */
    public function getTargetStore($fromStoreCode)
    {
        $fromStore = $this->storeRepository->get($fromStoreCode);
        return $fromStore;
    }
}
