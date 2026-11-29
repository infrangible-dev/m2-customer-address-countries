<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Model\Directory;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Directory\Model\AllowedCountries;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The countries allowed for any customer address: if the module is enabled, the countries for billing addresses are
 * allowed besides the countries of "Allow Countries".
 *
 * Magento's country validator of addresses reads the allowed countries with this class (see etc/di.xml), so that
 * addresses in the countries for billing are valid. Whether a country is allowed for the type of address is checked
 * where the type is known: in the checkout, before the order is placed and when a default address is saved.
 */
class AllowedAddressCountries extends AllowedCountries
{
    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param Data $helper
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        protected Data $helper
    ) {
        parent::__construct($scopeConfig, $storeManager);
    }

    /**
     * Returns the allowed countries of a scope.
     *
     * If the module is enabled in the scope, the countries of "European Union Countries" are allowed as well.
     *
     * @param string $scope
     * @param int $scopeCode
     *
     * @return array
     *
     * @phpstan-return list<string>
     */
    public function getCountriesFromConfig($scope, $scopeCode): array
    {
        $countryIds = [];

        foreach (parent::getCountriesFromConfig($scope, $scopeCode) as $countryId) {
            if (is_string($countryId)) {
                $countryIds[] = $countryId;
            }
        }

        if ($this->helper->isEnabled($scope, $scopeCode)) {
            $countryIds = array_values(
                array_unique(array_merge($countryIds, $this->helper->getEuCountryIds($scope, $scopeCode)))
            );
        }

        return $countryIds;
    }
}
