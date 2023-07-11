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

namespace Magedelight\Storepickup\Plugin\Order\View;

class History
{

    /**
     * @var \Magedelight\Storepickup\Helper\Data
     */
    protected $mdHelper;

    /**
     * History constructor.
     * @param \Magedelight\Storepickup\Helper\Data $mdHelper
     */
    public function __construct(
        \Magedelight\Storepickup\Helper\Data $mdHelper
    ) {
        $this->mdHelper = $mdHelper;
    }

    /**
     * After get success
     *
     * @param \Magento\Sales\Block\Adminhtml\Order\View\History $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterGetStatuses(\Magento\Sales\Block\Adminhtml\Order\View\History $subject, $result)
    {
        if (!$this->mdHelper->isEnabled()) {
            unset($result['ready_for_pickup']);
        }
        return $result;
    }
}
