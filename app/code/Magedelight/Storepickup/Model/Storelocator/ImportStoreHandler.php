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

namespace Magedelight\Storepickup\Model\Storelocator;

use Magento\Framework\File\Csv;
use Magedelight\Storepickup\Model\StorelocatorFactory;
use Magento\Framework\HTTP\PhpEnvironment\Request;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Directory\Model\ResourceModel\Region\CollectionFactory;
use Magento\Directory\Model\CountryFactory;
use Magento\MediaStorage\Model\File\Uploader;
use Magento\Store\Model\StoreManagerInterface;

class ImportStoreHandler
{
    /**
     * @var Uploader
     */
    protected $_uploaderFactory;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var Csv
     */
    private $csvProcessor;

    /**
     * @var StorelocatorFactory
     */
    protected $storelocatorFactory;

    /**
     * @var Json
     */
    protected $serialize;

    /**
     * @var CollectionFactory
     */
    protected $collectionFactory;

    /**
     * @var CountryFactory
     */
    protected $countryFactory;

    /**
     * @var Request
     */
    private $request;

    /**
     * ImportStoreHandler constructor.
     * @param \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory
     * @param StoreManagerInterface $storeManager
     * @param Csv $csvProcessor
     * @param StorelocatorFactory $storelocatorFactory
     * @param Json $serialize
     * @param CollectionFactory $collectionFactory
     * @param CountryFactory $countryFactory
     * @param Request $request
     */
    public function __construct(
        \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory,
        StoreManagerInterface $storeManager,
        Csv $csvProcessor,
        StorelocatorFactory $storelocatorFactory,
        Json $serialize,
        CollectionFactory $collectionFactory,
        CountryFactory $countryFactory,
        Request $request
    ) {
        $this->_uploaderFactory = $uploaderFactory;
        $this->storeManager = $storeManager;
        $this->csvProcessor = $csvProcessor;
        $this->storelocatorFactory = $storelocatorFactory;
        $this->serialize = $serialize;
        $this->collectionFactory = $collectionFactory;
        $this->countryFactory = $countryFactory;
        $this->request = $request;
    }

    /**
     * Get required fields
     *
     * @return array
     */
    public function getRequiredCsvFields()
    {
        // indexes are specified for clarity, they are used during import
        return [
            0 => __('storelocator_id'),
            1 => __('storename'),
            2 => __('url_key'),
            3 => __('description'),
            4 => __('website_url'),
            5 => __('facebook_url'),
            6 => __('twitter_url'),
            7 => __('is_active'),
            8 => __('address'),
            9 => __('city'),
            10 => __('region'),
            //11 => __('region_id'),
            11 => __('country_id'),
            12 => __('zipcode'),
            13 => __('longitude'),
            14 => __('latitude'),
            //15 => __('phone_frontend_status'),
            15 => __('telephone'),
            16 => __('storetime'),
            17 => __('meta_title'),
            18 => __('meta_keywords'),
            19 => __('meta_description'),
            20 => __('store_ids'),
            21 => __('storeemail')
        ];
    }

    /**
     * Upload and Import
     *
     * @param \Magento\Framework\DataObject $object
     * @return ImportStoreHandler
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function uploadAndImport(\Magento\Framework\DataObject $object)
    {
        $files = $this->request->getFiles()->toArray(); // same as $_FIELS
        if (isset($files['storeimport']['tmp_name'])) {
            return $this;
        }
        // phpcs:disable
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $uploader = $objectManager->create('Magento\MediaStorage\Model\File\Uploader', ['fileId' => 'storeimport']);

        $uploader->setAllowedExtensions(['csv']);

        $csvFile = $uploader->validateFile()['tmp_name'];
        $website = $this->storeManager->getWebsite($object->getScopeId());

        if (!isset($csvFile)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Invalid file upload attempt.'));
        }

        $storeRawData = $this->csvProcessor->getData($csvFile);
        if (count($storeRawData) <=1) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Could not upload blank "CSV" file, Fill the data and try again.'));
        }
        $fileFields = $storeRawData[0];
        $validFields = $this->_filterFileFields($fileFields);
        $invalidFields = array_diff_key($fileFields, $validFields);
        $storeData = $this->_filterStoreData($storeRawData, $invalidFields, $validFields);

        foreach ($storeData as $rowIndex => $dataRow) {
            // skip headers
            if ($rowIndex == 0) {
                continue;
            }
            $this->importStorecode($dataRow);
        }
    }

    /**
     * File filter
     *
     * @param array $fileFields
     * @return array
     */
    protected function _filterFileFields(array $fileFields)
    {
        $filteredFields = $this->getRequiredCsvFields();
        $requiredFieldsNum = count($this->getRequiredCsvFields());
        $fileFieldsNum = count($fileFields);

        // process title-related fields that are located right after required fields with store code as field name)
        for ($index = $requiredFieldsNum; $index < $fileFieldsNum; $index++) {
            $titleFieldName = $fileFields[$index];
            $filteredFields[$index] = $titleFieldName;
        }

        return $filteredFields;
    }

    /**
     * Store data
     *
     * @param array $storeRawData
     * @param array $invalidFields
     * @param array $validFields
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function _filterStoreData(array $storeRawData, array $invalidFields, array $validFields)
    {
        $validFieldsNum = count($validFields);
        $storeModel = $this->storelocatorFactory->create();

        foreach ($storeRawData as $rowIndex => $dataRow) {
            // skip empty rows
            if (count($dataRow) <= 1) {
                unset($storeRawData[$rowIndex]);
                continue;
            }

            // unset invalid fields from data row
            foreach ($dataRow as $fieldIndex => $fieldValue) {
                if (isset($invalidFields[$fieldIndex])) {
                    unset($storeRawData[$rowIndex][$fieldIndex]);
                }
            }

            // check if number of fields in row match with number of valid fields
            if (count($storeRawData[$rowIndex]) != $validFieldsNum) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Invalid file format.'));
            }
        }
        return $storeRawData;
    }

    /**
     * Store insert data
     *
     * @param mixed $storeData
     * @return array
     */
    private function prepareStoreInsertData($storeData)
    {
        // data with index 0 must represent storelocatorId
        $storelocatorId = $storeData[0];

        return [
            'storelocator_id' => $storelocatorId,
            'storename' => $storeData[1],
            'url_key' => $storeData[2],
            'description' => $storeData[3],
            'website_url' => $storeData[4],
            'facebook_url' => $storeData[5],
            'twitter_url' => $storeData[6],
            'is_active' => $storeData[7],
            'address' => $storeData[8],
            'city' => $storeData[9],
            'region' => $storeData[10],
            'region_id' => $storeData[11],
            'country_id' => $storeData[12],
            'zipcode' => $storeData[13],
            'longitude' => $storeData[14],
            'latitude' => $storeData[15],
            //'phone_frontend_status' => $storeData[16],
            'telephone' => $storeData[16],
            'storetime' => $storeData[17],
            'meta_title' => $storeData[18],
            'meta_keywords' => $storeData[19],
            'meta_description' => $storeData[20],
            'store_ids' => $storeData[21],
            'storeemail' => $storeData[22]
        ];
    }

    /**
     * Store code
     *
     * @param array $storeData
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function importStorecode(array $storeData)
    {
        if (!empty($storeData)) {

            if (empty($storeData[1])) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Store Name" should not be blank.'));
            }

            if (empty($storeData[21])) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Store Email" should not be blank.'));
            }

            if (empty($storeData[9])) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "City" should not be blank.'));
            }

            if (empty($storeData[12])) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Zipcode" should not be blank.'));
            }

            if (empty($storeData[13])) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Longitude" should not be blank.'));
            }

            if (empty($storeData[14])) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Latitude" should not be blank.'));
            }

            if (!empty($storeData[10])) {
                $regionId = $this->collectionFactory->create()
                    ->addRegionNameFilter($storeData[10])
                    ->getFirstItem()
                    ->toArray();
                if (!empty($regionId)) {
                    array_splice($storeData, 11, 0, $regionId['region_id']);
                } else {
                    array_splice($storeData, 11, 0, 0);
                }
            } else {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "State" should not be blank.'));
            }

            if (!empty($storeData[12])) {
                $countryCollection = $this->countryFactory->create()->getCollection();
                $countryId = '';
                foreach ($countryCollection as $country) {
                    if ($storeData[12] == $country->getName()) {
                        $countryId = $country->getCountryId();
                        break;
                    }
                }
                $storeData[12] = $countryId;
            } else {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Country" should not be blank.'));
            }

            $modelData = $this->prepareStoreInsertData($storeData);
            $newarray = $modelData;

            if (!empty($modelData['address'])) {
                $newarray['address'] = str_replace(',', '\n', $modelData['address']);
            } else {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Address" should not be blank.'));
            }

            if (isset($modelData['storetime'])) {
                if (!empty($modelData['storetime'])) {

                    /*** Store time regex validation ***/
                    $search = 'day_status';
                    if (!preg_match("/{$search}/i", $modelData['storetime'])) {
                        throw new \Magento\Framework\Exception\LocalizedException(__('Please enter a valid "Store Time" value.'));
                    }

                    $timeArray = explode('|', $modelData['storetime']);
                    $i = 0;
                    $timeslots = [];
                    foreach ($timeArray as $timedata) {
                        $time = explode(';', $timedata);
                        foreach ($time as $key => $value) {
                            $timekey = explode(':', $value);
                            $timeslots[$i][$timekey[0]] = $timekey[1];
                        }
                        $i++;
                    }
                    $newarray['storetime'] = (!empty($timeslots)) ? $this->serialize->serialize($timeslots) : '';
                }

            }
            if ($modelData['store_ids'] !== '') {
                $newarray['store_ids'] = explode(', ', $modelData['store_ids']);
            } else {
                throw new \Magento\Framework\Exception\LocalizedException(__('Column "Store Id" should not be blank.'));
            }

            /** @var $storeModel \Magedelight\Storepickup\Model\Storelocator  */
            $storeModel = $this->storelocatorFactory->create();
            if ($newarray['storelocator_id']) {
                $storeModel->load($newarray['storelocator_id']);
                if ($storeModel->isEmpty()) {
                    throw new \Magento\Framework\Exception\LocalizedException(__('The provide Storelocator Id "%1" not exist. Add another and try again.', $newarray['storelocator_id']));
                }
            } else {
                unset($newarray['storelocator_id']);
            }

            $storeModel->setData($newarray);
            $storeModel->save();
        }
    }
}
