<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Plugin\Checkout\CustomerData;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Infrangible\CustomerAddressCountries\Model\Regions;
use Magento\Checkout\CustomerData\DirectoryData as Subject;
use Magento\Directory\Model\Country;
use Magento\Directory\Model\ResourceModel\Country\CollectionFactory;

/**
 * Adds the countries for billing with their names and regions to the section "directory-data" of the customer data,
 * from which the checkout shows the names of the countries and regions of addresses.
 */
class DirectoryData
{
    /**
     * @param Data $helper
     * @param Regions $regions
     * @param CollectionFactory $countryCollectionFactory
     */
    public function __construct(
        protected Data $helper,
        protected Regions $regions,
        protected CollectionFactory $countryCollectionFactory
    ) {
    }

    /**
     * Returns the countries of the section with the countries for billing that it does not contain.
     *
     * @param Subject $subject
     * @param array $result
     *
     * @phpstan-param array<int|string, mixed> $result
     *
     * @return array
     *
     * @phpstan-return array<int|string, mixed>
     *
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterGetSectionData(Subject $subject, array $result): array
    {
        if (! $this->helper->isEnabled()) {
            return $result;
        }

        $countryIds = array_values(array_diff($this->helper->getBillingCountryIds(), array_keys($result)));

        if ($countryIds === []) {
            return $result;
        }

        $regionData = $this->regions->getRegionData($countryIds);

        $collection = $this->countryCollectionFactory->create();
        $collection->addCountryIdFilter($countryIds);

        foreach ($collection as $country) {
            if (! $country instanceof Country) {
                continue;
            }

            $countryId = $country->getId();

            if (! is_string($countryId)) {
                continue;
            }

            $countryData = ['name' => $country->getName()];

            if (isset($regionData[ $countryId ])) {
                $countryData[ 'regions' ] = $regionData[ $countryId ];
            }

            $result[ $countryId ] = $countryData;
        }

        return $result;
    }
}
