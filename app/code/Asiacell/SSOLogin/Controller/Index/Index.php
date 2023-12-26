<?php
/**
 * @category   Asiacell
 * @package    Asiacell_SSOLogin
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\SSOLogin\Controller\Index;

use Magento\Framework\App\Action\Context;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Integration\Model\Oauth\TokenFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Asiacell\SSOLogin\Helper\Data as SSODataHelper;

/**
 * Auto login controller
 */
class Index extends \Magento\Framework\App\Action\Action
{
    /**
     * @var CustomerSession
     */
    protected $_customerSession;

    /**
     * @var TokenFactory
     */
    protected $_tokenFactory;

    /**
     * @var RedirectFactory
     */
    protected $_resultRedirectFactory;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $_customerRepositoryInterface;

    /**
     * @var SSODataHelper
     */
    protected $_ssoDataHelper;

    /**
     * @param Context $context
     * @param CustomerSession $customerSession
     * @param TokenFactory $tokenFactory
     * @param RedirectFactory $resultRedirectFactory
     * @param CustomerRepositoryInterface $customerRepositoryInterface
     * @param SSODataHelper $ssoDataHelper
     */
    public function __construct(
        Context $context,
        CustomerSession $customerSession,
        TokenFactory $tokenFactory,
        RedirectFactory $resultRedirectFactory,
        CustomerRepositoryInterface $customerRepositoryInterface,
        SSODataHelper $ssoDataHelper
    ) {
        $this->_customerSession = $customerSession;
        $this->_tokenFactory = $tokenFactory;
        $this->_resultRedirectFactory = $resultRedirectFactory;
        $this->_customerRepositoryInterface = $customerRepositoryInterface;
        $this->_ssoDataHelper = $ssoDataHelper;
        parent::__construct($context);
    }

    /**
     * Auto login action
     *
     * @return Forward|Redirect
     */
    public function execute()
    {
        $resultRedirect = $this->_resultRedirectFactory->create();
        $loginToken = '';
        $params = $this->getRequest()->getParams();
        $argument = array();
        if (isset($params['lang']) && $params['lang'] != '') {
            $argument['lang'] = $params['lang'];
        }
        if (isset($params['theme']) && $params['theme'] != '') {
            $argument['theme'] = $params['theme'];
        }
        try {
            if (!empty($params)) {
                $this->saveLog("params");
                $this->saveLog($params);
                if (isset($params['autoLoginToken']) && $params['autoLoginToken'] != '') {
                    $customerToken = rtrim($params['autoLoginToken']);
                    $customerAccessToken = str_replace(" ", "+", $customerToken);
                    //$this->saveLog("Before Dedecrypt");
                    //$this->saveLog($customerAccessToken);
                    $tokenDecrypt = $this->_ssoDataHelper->decryptCustomerLoginToken($customerAccessToken);
                    //$this->saveLog("After Dedecrypt");
                    //$this->saveLog($tokenDecrypt);
                    $customerTokenFactory = $this->_tokenFactory->create();
                    $tokenData = $customerTokenFactory->loadByToken($tokenDecrypt);
                    if (!$tokenData->getId()) {
                        throw new \Exception("Unauthorized user.");
                    } else {
                        if ($tokenData->getCustomerId() == '') {
                            throw new \Exception("Unauthorized user.");
                        } else {
                            $customerVerified = $this->_customerRepositoryInterface->getById($tokenData->getCustomerId());
                            $this->_customerSession->setCustomerDataAsLoggedIn($customerVerified);
                            $customerFirstname = trim($customerVerified->getFirstname());
                            $customerLastname = trim($customerVerified->getLastname());
                            if ($customerFirstname == '' || $customerLastname == '' || $customerFirstname == 'Asiacell Firstname' || $customerLastname == 'Asiacell Lastname') {
                                return $resultRedirect->setPath('autologin/index/popup', ['_query' => $argument]);
                            } else {
                                if (!empty($argument)) {
                                    return $resultRedirect->setPath('/', ['_query' => $argument]);
                                } else {
                                    return $resultRedirect->setPath('/');
                                }
                            }
                        }
                    }
                } else {
                    throw new \Exception("Unauthorized user.");
                }
            }

            $headersData = getallheaders();
            $this->saveHeaderEnrichmentLog("Header Enrichment Web Data");
            $this->saveHeaderEnrichmentLog($headersData);
            if (isset($headersData['msisdn']) && $headersData['msisdn'] != '') {
                $mobile = @mb_substr($headersData['msisdn'], -10);
                $loginToken = $this->_ssoDataHelper->generateTokenAndMakeAutoLogin($mobile);
                $this->saveHeaderEnrichmentLog("loginToken");
                $this->saveHeaderEnrichmentLog($loginToken);
            } else {
                $this->messageManager->addErrorMessage(
                    __("Something went wrong. Please try again.")
                );
                if (!empty($argument)) {
                    return $resultRedirect->setPath('/', ['_query' => $argument]);
                } else {
                    return $resultRedirect->setPath('/');
                }
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            if (!empty($argument)) {
                return $resultRedirect->setPath('/', ['_query' => $argument]);
            } else {
                return $resultRedirect->setPath('/');
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__($e->getMessage()));
            if (!empty($argument)) {
                return $resultRedirect->setPath('/', ['_query' => $argument]);
            } else {
                return $resultRedirect->setPath('/');
            }
        }
        $redirectPath = 'autologin?autoLoginToken='.$loginToken;
        $url = $this->_ssoDataHelper->getUrl($redirectPath);
        $this->saveHeaderEnrichmentLog("Redirect URL");
        $this->saveHeaderEnrichmentLog($url);
        if (!empty($argument)) {
            return $resultRedirect->setPath($url, ['_query' => $argument]);
        } else {
            return $resultRedirect->setPath($url);
        }
        //return $resultRedirect->setPath($url);
    }

    /**
     * Print Log
     * 
     * @return void|null
     */
    public function saveLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SSOLogin.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }

    /**
     * Print Log
     * 
     * @return void|null
     */
    public function saveHeaderEnrichmentLog($data) {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/SSOHeaderEnrichmentLogin.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info(print_r($data, true));
    }
}
