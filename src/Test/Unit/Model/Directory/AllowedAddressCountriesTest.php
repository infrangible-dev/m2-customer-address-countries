<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit\Model\Directory;

use Infrangible\CustomerAddressCountries\Model\Directory\AllowedAddressCountries;
use Infrangible\CustomerAddressCountries\Test\Unit\HelperTestCase;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Tests the countries that Magento's country validator allows for addresses.
 */
class AllowedAddressCountriesTest extends HelperTestCase
{
    /**
     * Returns the countries that the validator allows in a store.
     *
     * @param bool $enabled
     *
     * @return list<string>
     */
    private function getAllowedCountries(bool $enabled): array
    {
        $allowedCountries = new AllowedAddressCountries(
            $this->createScopeConfig($enabled),
            $this->createStub(StoreManagerInterface::class),
            $this->createHelper($enabled)
        );

        $countryIds = array_values(
            array_filter($allowedCountries->getAllowedCountries(ScopeInterface::SCOPE_STORE, '1'), 'is_string')
        );

        sort($countryIds);

        return $countryIds;
    }

    /**
     * If the module is enabled, the countries for shipping and billing are allowed.
     */
    public function testAllowsTheCountriesForShippingAndBillingIfEnabled(): void
    {
        $this->assertSame(['AT', 'DE', 'FR', 'IT'], $this->getAllowedCountries(true));
    }

    /**
     * If the module is disabled, only the countries of "Allow Countries" are allowed.
     */
    public function testAllowsTheAllowedCountriesIfDisabled(): void
    {
        $this->assertSame(['AT', 'DE'], $this->getAllowedCountries(false));
    }
}
