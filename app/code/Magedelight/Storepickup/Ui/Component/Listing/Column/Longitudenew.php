<?php


namespace Magedelight\Storepickup\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

class Longitudenew extends Column
{
    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as & $item) {
                if ($item['longitude']) {
                    $item['longitude'] = $item['longitude'];
                } else {
                    $item['longitude'] = "--";
                }

                if ($item['latitude']) {
                    $item['latitude'] = $item['latitude'];
                } else {
                    $item['latitude'] = "--";
                }

            }
        }

        return $dataSource;
    }
}
