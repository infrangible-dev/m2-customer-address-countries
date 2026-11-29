<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Model;

use Magento\Directory\Model\Region;
use Magento\Directory\Model\ResourceModel\Region\CollectionFactory;

/**
 * The regions of countries, in the format of Magento's region data (Magento\Directory\Helper\Data::getRegionData()):
 * Magento only provides the regions of the countries of "Allow Countries", not of the countries for billing.
 */
class Regions
{
    /**
     * @param CollectionFactory $regionCollectionFactory
     */
    public function __construct(protected CollectionFactory $regionCollectionFactory)
    {
    }

    /**
     * Returns the regions of the countries by country code and region ID, each with its code and name.
     *
     * @param string[] $countryIds
     *
     * @return array<string, array<string, array{code: string, name: string}>>
     */
    public function getRegionData(array $countryIds): array
    {
        $regionData = [];

        if ($countryIds === []) {
            return $regionData;
        }

        $collection = $this->regionCollectionFactory->create();
        $collection->addCountryFilter($countryIds);

        foreach ($collection as $region) {
            if (! $region instanceof Region) {
                continue;
            }

            $regionId = $region->getId();
            $countryId = $region->getData('country_id');
            $code = $region->getData('code');

            if (! is_scalar($regionId) || ! is_string($countryId) || $countryId === '') {
                continue;
            }

            $regionData[ $countryId ][ (string)$regionId ] = [
                'code' => is_scalar($code) ? (string)$code : '',
                'name' => $region->getName()
            ];
        }

        return $regionData;
    }
}
