<?php

namespace Asiacell\User\Helper;

use Magento\Framework\App\Helper\Context;
use Magento\SalesRule\Api\RuleRepositoryInterface;
use Magento\SalesRule\Model\Rule;

class Coupon extends \Magento\Framework\App\Helper\AbstractHelper
{
    private $ruleRepository;
    private $shoppingCartPriceRule;

    protected $_objectManager;
    private $couponFactory;

    public function __construct(Context $context, RuleRepositoryInterface $ruleRepository, Rule $shoppingCartPriceRule, \Magento\SalesRule\Model\CouponFactory $couponFactory)
    {
        parent::__construct($context);
        $this->ruleRepository = $ruleRepository;
        $this->shoppingCartPriceRule = $shoppingCartPriceRule;
        $this->couponFactory = $couponFactory;
        $this->_objectManager = \Magento\Framework\App\ObjectManager::getInstance();
    }
    /**
     *  create a coupon with passed properties
     *
     * @param string $name
     * @param string $desc
     * @param string $name
     * @param Date $validFrom (m-d-Y)
     * @param Date $validTo (m-d-Y)
     * @param float $discount_amount
     * @param string $voucher_code
     */
    public function createCoupon($name, $desc, $validFrom, $validTo, $discount_amount, $voucher_code)
    {
        $validTo = date_create($validTo);
        $validTo = date_format($validTo, 'Y-m-d');
        $validFrom = date_create($validFrom);
        $validFrom = date_format($validFrom, 'Y-m-d');
        $coupon['name'] = $name;
        $coupon['desc'] = $desc;
        $coupon['start'] = $validFrom;
        $coupon['end'] = $validTo;
        $coupon['max_redemptions'] = 1;
        $coupon['discount_type'] ='by_percent';
        $coupon['discount_amount'] = $discount_amount;
        $coupon['redemptions'] = 1;
        $coupon['code'] = $voucher_code;
        $this->shoppingCartPriceRule->setName($coupon['name'])
            ->setDescription($coupon['desc'])
            ->setFromDate($coupon['start'])
            ->setToDate($coupon['end'])
            ->setUsesPerCustomer($coupon['max_redemptions'])
            ->setCustomerGroupIds(['0','1','2','3'])
            ->setIsActive(1)
            ->setSimpleAction($coupon['discount_type'])
            ->setDiscountAmount($coupon['discount_amount'])
            ->setDiscountQty(1)
            ->setTimesUsed($coupon['redemptions'])
            ->setWebsiteIds(['1'])
            ->setCouponType(2)
            ->setCouponCode($coupon['code'])
            ->setUsesPerCoupon(1);
        $this->shoppingCartPriceRule->save();
    }
    /**
     *  remove coupon from quote
     *
     * @param  $CartQuote
     */

    public function removeCoupon($cartQuote)
    {
        $cartQuote->setCouponCode('');
    }
    /**
     * delete coupon from database if found
     * @param  string $voucherCode
     * @return bool
     */

    public function deleteCoupon($voucherCode)
    {
        $coupon = $this->couponFactory->create();
        $coupon->load($voucherCode, 'code');
        $ruleDelete = false;
        if ($coupon->getData() != null) {
            try {
                $ruleDelete = $this->ruleRepository->deleteById($coupon->getRuleId());
            } catch (Exception $e) {
                $this->_objectManager->get(\Psr\Log\LoggerInterface::class)->critical($e);
            }
        }
        return $ruleDelete;
    }
}
