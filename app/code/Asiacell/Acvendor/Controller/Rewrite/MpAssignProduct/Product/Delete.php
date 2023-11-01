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

class Delete extends \Webkul\MpAssignProduct\Controller\Product\Delete
{
    /**
     * @return \Magento\Framework\View\Result\Page
     */
    public function execute()
    {
        $helper = $this->_assignHelper;
        $data = $this->getRequest()->getParams();
        $assignId = (int) strip_tags($data['id']);
        $assignProduct = $helper->getAssignDataByAssignId($assignId);
        $this->coreRegistry->register('isSecureArea', true);
        if ($assignProduct->getAssignProductId()) {
            try {
                $product = $this->productRepository->getById($assignProduct->getAssignProductId());
                $this->productRepository->delete($product);
                if ($assignProduct->getType() == "configurable") {
                    $helper->deleteAssociatedProducts($assignProduct->getId());
                }
                $this->messageManager->addSuccess(__('Product deleted successfully.'));
            } catch (\Exception $e) {
                $this->messageManager->addError($e->getMessage());
            }
        } else {
            $this->messageManager->addError(__('Something went wrong.'));
        }
        $this->coreRegistry->unregister('isSecureArea');
        return $this->resultRedirectFactory->create()->setPath('*/*/productlist');
    }
}
