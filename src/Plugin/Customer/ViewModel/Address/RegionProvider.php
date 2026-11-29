<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Plugin\Customer\ViewModel\Address;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Infrangible\CustomerAddressCountries\Model\Regions;
use Magento\Customer\ViewModel\Address\RegionProvider as Subject;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Adds the regions of the countries for billing to the regions of the address form of the customer account, which
 * Magento only provides for the countries of "Allow Countries".
 */
class RegionProvider
{
    /**
     * @param Data $helper
     * @param Regions $regions
     * @param Json $json
     */
    public function __construct(
        protected Data $helper,
        protected Regions $regions,
        protected Json $json
    ) {
    }

    /**
     * Returns the regions with the regions of the countries for billing.
     *
     * The format is the one of Magento's directory region provider: by country a list of regions with ID, name and
     * code.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     *
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterGetRegionJson(Subject $subject, string $result): string
    {
        if (! $this->helper->isEnabled()) {
            return $result;
        }

        $regionData = $this->regions->getRegionData($this->helper->getAdditionalBillingCountryIds());
        $regionJson = $regionData === [] ? null : $this->json->unserialize($result);

        if (! is_array($regionJson)) {
            return $result;
        }

        foreach ($regionData as $countryId => $regions) {
            $list = [];

            foreach ($regions as $regionId => $region) {
                $list[] = ['id' => $regionId, 'name' => $region[ 'name' ], 'code' => $region[ 'code' ]];
            }

            $regionJson[ $countryId ] = $list;
        }

        $json = $this->json->serialize($regionJson);

        return is_string($json) ? $json : $result;
    }
}
