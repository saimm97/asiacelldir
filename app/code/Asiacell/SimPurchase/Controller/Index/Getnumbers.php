<?php
namespace Asiacell\SimPurchase\Controller\Index;

use Magento\Framework\App\Action\Context;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\Curl;

class Getnumbers extends \Magento\Framework\App\Action\Action
{
    protected $resultFactory;

    private $logger;
    
    protected $messageManager;

    private $curlClient;
    
    public function __construct(
        Context $context,
        ResultFactory $resultFactory,
        PsrLoggerInterface $logger,
        ManagerInterface $messageManager,
        Curl $curl
    ) {
        $this->resultFactory = $resultFactory;
        $this->logger = $logger;
        $this->messageManager = $messageManager;
        $this->curlClient = $curl;
        parent::__construct($context);
    }

    public function execute()
    {
        $data = $this->getRequest()->getPost();
        $validatePostData = $this->_validatePostData($data);
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if ($this->getRequest()->isPost() && $validatePostData) {
                try {
                    $response = [];
                    $requestData = $this->getRequest()->getParams();
                    $response = $this->getAvailableNumbers($requestData);
                    $resultJson->setData(
                        [
                            "success" => true,
                            "message" => $response
                        ]
                    );
                } catch (LocalizedException $e) {
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                } catch (\Exception $e) {
                    $this->logger->critical('Ooredoo GetNumbers error');
                    $this->logger->critical($e);
                    $resultJson->setData(
                        [
                            "success" => false,
                            "message" => $e->getMessage()
                        ]
                    );
                }
        } else {
            $message = __('Something went wrong with your request. Please try again later.');
            $this->messageManager->addErrorMessage($message);
            $resultJson->setData(
                [
                    "success" => false,
                    "message" => $message
                ]
            );
        }

        return $resultJson;
    }
    protected function _validatePostData($data)
    {
        $validate = true;
        if (trim($data['number_type']) === '') {
            $validate = false;
        }
        if (trim($data['product_id']) === '') {
            $validate = false;
        }
        if (trim($data['number_search']) === '') {
            $validate = false;
        }
        return $validate;
    }
    public function getAvailableNumbers($params = [])
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/pub/NumbersApi.txt');
        $logger = new \Zend_Log();
        $logger->addWriter($writer);
        $logger->info('getAvailableNumbers');
        $result = [];
        if (is_array($params) && !empty($params)) {
            $logger->info('params');
            $logger->info(print_r($params, true));
            $apiUrl = '';
            $xml_post_string = '';
            /* if (isset($params['number_search']) && trim($params['number_search']) != '') {
                $queryParam = "MNM_MOBILE_NUMBER LIKE '%".$params['number_search']."%'";
                $xml = new \SimpleXMLElement($xml_post_string);
                $nmOpts = $xml->getNamespaces(true);
                $xml->registerXPathNamespace('ser', $nmOpts['ser']);
                $child = $xml->xpath('//ser:getAvailableNumbersBeanIn')[0]->addChild('ser:QUERY_PATTERN', $queryParam);
                $xml_post_string = $xml->asXML();
            } */
            try {
                $response = '';
                $logger->info('apiUrl');
                $logger->info($apiUrl);
                $logger->info('xml_post_string');
                $logger->info($xml_post_string);
                /* $this->curlClient->addHeader("Content-Type", "text/xml");
                $this->curlClient->post($apiUrl, $xml_post_string);
                $response = $this->curlClient->getBody(); */
                $logger->info('response');
                $logger->info($response);
                    $response = '<env:Envelope xmlns:env="http://schemas.xmlsoap.org/soap/envelope/">
                        <env:Header/>
                        <env:Body>
                            <GetAvailableNumbersResponse xmlns="http://services.nil.wataniya.com/">
                                <getAvailableNumbers>
                                    <listOfAvailableNumbers>
                                        <AvailableNumbers MSISDN="60021391" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="60026753" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="65589831" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="66904132" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="67016775" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="67019730" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649391" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649392" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649393" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649394" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649395" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649396" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649397" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649398" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649399" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649490" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649491" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649492" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649493" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649494" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649495" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649496" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649497" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649498" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649499" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649590" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649591" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649592" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649593" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649594" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649595" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649596" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649597" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649598" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649599" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649690" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649691" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649692" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649693" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649694" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649695" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649696" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649697" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649698" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <AvailableNumbers MSISDN="69649699" CLASS_TYPE="NORMAL" PRICE="0.0" POOL_TYPE="Ooredoo Postpaid Pool"/>
                                        <Status>SUCCESS</Status>
                                        <ErrorCode>NIL1001</ErrorCode>
                                        <ErrorMessage>Positive NMS Response - Order(s) can be processed sucessfully.</ErrorMessage>
                                    </listOfAvailableNumbers>
                                </getAvailableNumbers>
                            </GetAvailableNumbersResponse>
                        </env:Body>
                    </env:Envelope>';

                if ($response != '') {
                    $doc = new \DOMDocument();
                    $doc->loadXML($response);
                    $availableNumbers = $doc->getElementsByTagName("AvailableNumbers");
                    $i = 0;
                    foreach ($availableNumbers as $availableNumber) {
                        $result[$i]['msisdn'] = $availableNumber->getAttribute('MSISDN');
                        $result[$i]['price'] = $availableNumber->getAttribute('PRICE');
                        $i++;
                    }
                    shuffle($result);
                }
                $logger->info('reserveRandomNumber: '.$reserveRandomNumber);
                if (is_array($result) && !empty($result) && $reserveRandomNumber && $routerProduct) {
                    $s = 1;
                    $selectedNumber = '';
                    foreach ($result as $availableNumber) {
                        $reserveNumResponse = '';
                        $logger->info('availableNumber');
                        $logger->info('availableNumber: '.$availableNumber['msisdn']);
                        $logger->info('s: '.$s);
                        if ($s <= 1) {
                            $params['additional_number'] = $availableNumber['msisdn'];
                            $reserveNumResponse = $this->getAdditionalReservednumber($params);
                            $logger->info('reserveNumResponse');
                            $logger->info(print_r($reserveNumResponse, 1));
                            if (is_array($reserveNumResponse) && !empty($reserveNumResponse) && isset($reserveNumResponse['status']) && $reserveNumResponse['status'] != 'FAILED') {
                                $selectedNumber = $availableNumber['msisdn'];
                                $s++;
                            }
                        } else {
                            break;
                        }
                    }
                    $logger->info('selectedNumber == '.$selectedNumber);
                    if (trim($selectedNumber) != '') {
                        $result['reserved_number'] = $selectedNumber;
                    }
                }
            } catch (\Exception $e) {
                $this->logger->critical('getAvailableNumbers Error message', ['exception' => $e]);
                $logger->info('getAvailableNumbers Error message', ['exception' => $e]);
            }
        }
        $logger->info('+++++++++++++++++++++++++++++++++++++');

        return $result;
    }
}