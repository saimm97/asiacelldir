<?php
/**
 * Webkul Software.
 *
 * @category  Webkul
 * @package   Webkul_MpAssignProduct
 * @author    Webkul
 * @copyright Copyright (c) Webkul Software Private Limited (https://webkul.com)
 * @license   https://store.webkul.com/license.html
 */
namespace Asiacell\Acvendor\Controller\Rewrite\MpAssignProduct\Product;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;

class MassDelete extends \Webkul\MpAssignProduct\Controller\Product\MassDelete implements CsrfAwareActionInterface
{
    /**
     * @inheritDoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException 
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }

    /**
     * @return \Magento\Framework\View\Result\Page
     */
    public function execute()
    {
        $requestData = $this->getRequest()->getParams();
        $data = array();
        foreach($requestData as $key => $requestDataValue) {
            if (is_array($requestDataValue)) {
                foreach($requestDataValue as $key1 => $value) {
                    $data[strip_tags($key)][strip_tags($key1)] = strip_tags($value);
                }
            } else {
                $data[strip_tags($key)] = strip_tags($requestDataValue);
            }
        }

        if (!array_key_exists('wk_delete', $data)) {
            $this->messageManager->addError(__('Something went wrong.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/productlist');
        }
        $productDeleted = 0;
        $productDeletedError = 0;
        $this->coreRegistry->register('isSecureArea', true);
        $assignProductCollection = $this->_items->create()
                                  ->getCollection()
                                  ->addFieldToFilter('id', ['in' => $data['wk_delete']]);
        $assignProductIds = $assignProductCollection->getAllIds();
        if (!empty($assignProductIds)) {
            foreach ($assignProductIds as $productId) {
                try {
                    $product = $this->productRepository->getById($productId);
                    $this->productRepository->delete($product);
                    $productDeleted++;
                } catch (LocalizedException $exception) {
                    $productDeletedError++;
                } catch (\Exception $e) {
                    $this->messageManager->addError($e->getMessage());
                }
            }
        }
        if ($productDeleted) {
            $this->messageManager->addSuccessMessage(
                __('A total of %1 record(s) have been deleted.', $productDeleted)
            );
        }
        if ($productDeletedError) {
            $this->messageManager->addErrorMessage(
                __(
                    'A total of %1 record(s) haven\'t been deleted.',
                    $productDeletedError
                )
            );
        }
        $this->coreRegistry->unregister('isSecureArea');
        return $this->resultRedirectFactory->create()->setPath('*/*/productlist');
    }
}
