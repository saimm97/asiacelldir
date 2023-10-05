<?php
/**
 * @category   Asiacell
 * @package    Asiacell_GeneralConfig
 * @author     Asiacell Team
 * @license    http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */
namespace Asiacell\GeneralConfig\Model;

use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

/**
 * Elastic search configuration
 */
class ElasticSearchHostNameConfig
{
    /**
     * @var DirectoryList
     */
    private $directoryList;

    /**
     * @var File
     */
    private $driverFile;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @param DirectoryList $directoryList
     * @param File $driverFile
     * @param SerializerInterface $serializer
     * @param LoggerInterface $logger
     */
    public function __construct(
        DirectoryList $directoryList,
        File $driverFile,
        SerializerInterface $serializer,
        LoggerInterface $logger
    ) {
        $this->directoryList = $directoryList;
        $this->driverFile = $driverFile;
        $this->serializer = $serializer;
        $this->logger = $logger;
    }

    public function afterPrepareClientOptions(
        \Magento\Elasticsearch\Model\Config $subject,
        $result,
        $options = []
    ) {
        $elasticSearchHostName = $this->getFileContents('elasticSearchConfig.json');
        if ($elasticSearchHostName != '') {
            $defaultOptions = [
                'hostname' => $elasticSearchHostName,
                'port' => $subject->getElasticsearchConfigData('server_port'),
                'index' => $subject->getElasticsearchConfigData('index_prefix'),
                'enableAuth' => $subject->getElasticsearchConfigData('enable_auth'),
                'username' => $subject->getElasticsearchConfigData('username'),
                'password' => $subject->getElasticsearchConfigData('password'),
                'timeout' => $subject->getElasticsearchConfigData('server_timeout') ? : \Magento\Elasticsearch\Model\Config::ELASTICSEARCH_DEFAULT_TIMEOUT,
            ];
            $options = array_merge($defaultOptions, $options);
            $allowedOptions = array_merge(array_keys($defaultOptions), ['engine']);

            return array_filter(
                $options,
                function (string $key) use ($allowedOptions) {
                    return in_array($key, $allowedOptions);
                },
                ARRAY_FILTER_USE_KEY
            );
        }

        return $result;
    }

    public function getFileContents($fileName)
    {
        $content = '';
        if ($fileName != '') {
            try {
                $path = $this->directoryList->getPath(DirectoryList::PUB).'/'.$fileName;
                if ($this->driverFile->isExists($path)) {
                    $fileContents = $this->driverFile->fileGetContents($path);
                    $configData = $this->serializer->unserialize($fileContents);
                    if (isset($configData['server_hostname'])) {
                        $content = $configData['server_hostname'];
                    }
                }
            } catch (FileSystemException $e) {
                $this->logger->error($e->getMessage());
            }
        }

        return $content;
    }
}
