<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SimPurchase
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Asiacell\User\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;

class HideHeaderFooterOnQueryParams implements ObserverInterface
{
    /**
     * Set theme query param to cookie
     *
     * @param EventObserver $observer
     * @return $this
     */
    public function execute(EventObserver $observer)
    {
        if ((isset($_GET['theme']) && $_GET['theme'] != '' && $_GET['theme'] == 'mobile') || (str_contains($_SERVER['HTTP_USER_AGENT'], 'wv')) || (str_contains($_SERVER['HTTP_USER_AGENT'], '; wv')) || (str_contains($_SERVER['HTTP_USER_AGENT'], 'WKWebView'))) {
            setcookie('asiacell_theme', 'mobile');
        }
    }
}
