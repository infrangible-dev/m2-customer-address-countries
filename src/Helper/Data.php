<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Helper;

use Magento\Directory\Model\AllowedCountries;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Shipping\Helper\Carrier;
use Magento\Store\Model\ScopeInterface;

/**
 * The setting of the module and the countries allowed for shipping and billing addresses.
 *
 * Shipping addresses are allowed in the countries of "Allow Countries" (general/country/allow). If the module is
 * enabled, billing addresses are allowed in the countries of "European Union Countries"
 * (general/country/eu_countries), otherwise, or if that list is empty, in the same countries as shipping addresses.
 */
class Data
{
    /** The path of the setting that enables the module. */
    public const XML_PATH_ENABLED = 'infrangible_customeraddresscountries/general/enabled';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param AllowedCountries $allowedCountries
     */
    public function __construct(
        protected ScopeConfigInterface $scopeConfig,
        protected AllowedCountries $allowedCountries
    ) {
    }

    /**
     * Checks whether the module is enabled, by default in the current store.
     *
     * @param string $scope
     * @param int|string|null $scopeCode
     *
     * @return bool
     */
    public function isEnabled(string $scope = ScopeInterface::SCOPE_STORE, int|string|null $scopeCode = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, $scope, $scopeCode);
    }

    /**
     * Returns the codes of the countries in "European Union Countries", by default of the current store.
     *
     * @param string $scope
     * @param int|string|null $scopeCode
     *
     * @return list<string>
     */
    public function getEuCountryIds(
        string $scope = ScopeInterface::SCOPE_STORE,
        int|string|null $scopeCode = null
    ): array {
        $value = $this->scopeConfig->getValue(Carrier::XML_PATH_EU_COUNTRIES_LIST, $scope, $scopeCode);

        return $this->filterCountryIds(is_string($value) ? explode(',', $value) : []);
    }

    /**
     * Returns the codes of the countries allowed for shipping addresses, by default in the current store.
     *
     * @param int|null $storeId
     *
     * @return list<string>
     */
    public function getShippingCountryIds(?int $storeId = null): array
    {
        return $this->filterCountryIds(
            $this->allowedCountries->getAllowedCountries(
                ScopeInterface::SCOPE_STORE,
                $storeId === null ? null : (string)$storeId
            )
        );
    }

    /**
     * Returns the codes of the countries allowed for billing addresses, by default in the current store.
     *
     * @param int|null $storeId
     *
     * @return list<string>
     */
    public function getBillingCountryIds(?int $storeId = null): array
    {
        if ($this->isEnabled(ScopeInterface::SCOPE_STORE, $storeId)) {
            $euCountryIds = $this->getEuCountryIds(ScopeInterface::SCOPE_STORE, $storeId);

            if ($euCountryIds !== []) {
                return $euCountryIds;
            }
        }

        return $this->getShippingCountryIds($storeId);
    }

    /**
     * Returns the codes of the countries allowed for billing but not for shipping addresses.
     *
     * Magento itself does not offer these countries.
     *
     * @param int|null $storeId
     *
     * @return list<string>
     */
    public function getAdditionalBillingCountryIds(?int $storeId = null): array
    {
        return array_values(array_diff($this->getBillingCountryIds($storeId), $this->getShippingCountryIds($storeId)));
    }

    /**
     * Returns the codes of the countries allowed for any address: for shipping or for billing.
     *
     * @param int|null $storeId
     *
     * @return list<string>
     */
    public function getAddressCountryIds(?int $storeId = null): array
    {
        return array_values(
            array_unique(array_merge($this->getShippingCountryIds($storeId), $this->getBillingCountryIds($storeId)))
        );
    }

    /**
     * Checks whether a country is allowed for shipping addresses.
     *
     * @param string|null $countryId
     * @param int|null $storeId
     *
     * @return bool
     */
    public function isShippingCountry(?string $countryId, ?int $storeId = null): bool
    {
        return $countryId !== null && in_array($countryId, $this->getShippingCountryIds($storeId), true);
    }

    /**
     * Checks whether a country is allowed for billing addresses.
     *
     * @param string|null $countryId
     * @param int|null $storeId
     *
     * @return bool
     */
    public function isBillingCountry(?string $countryId, ?int $storeId = null): bool
    {
        return $countryId !== null && in_array($countryId, $this->getBillingCountryIds($storeId), true);
    }

    /**
     * Returns the trimmed, non-empty and unique codes of a list of countries.
     *
     * @param array $countryIds
     *
     * @phpstan-param array<int|string, mixed> $countryIds
     *
     * @return list<string>
     */
    private function filterCountryIds(array $countryIds): array
    {
        $result = [];

        foreach ($countryIds as $countryId) {
            $countryId = is_string($countryId) ? trim($countryId) : '';

            if ($countryId !== '' && ! in_array($countryId, $result, true)) {
                $result[] = $countryId;
            }
        }

        return $result;
    }
}
