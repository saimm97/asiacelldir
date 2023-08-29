<?php
/**
 * @category   Asiacell
 * @package    Asiacell_AlOulaPayment
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\AlOulaPayment\Plugin\Model;

class MethodList
{
 public function afterGetAvailableMethods(
    \Magento\Payment\Model\MethodList $subject,
    $availableMethods,
    \Magento\Quote\Api\Data\CartInterface $quote = null
 ) {
        foreach ($availableMethods as $key => $method) {
            foreach ($quote->getAllVisibleItems() as $item) {
                $product = $this->getProduct($item->getProduct()->getId());
                if(($method->getCode() == 'al_qula') && (!$product->getIsInstallment())) {
                    unset($availableMethods[$key]);
                }    
            }
        } 
        return $availableMethods;
    }

    public function getProduct($productid){
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        return $objectManager->get('Magento\Catalog\Api\ProductRepositoryInterface')->getById($productid);
    }
 
}