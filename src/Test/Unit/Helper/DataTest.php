<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit\Helper;

use Infrangible\CustomerAddressCountries\Test\Unit\HelperTestCase;

/**
 * Tests which countries are allowed for shipping and billing addresses.
 */
class DataTest extends HelperTestCase
{
    /**
     * Shipping addresses are always allowed in the countries of "Allow Countries".
     */
    public function testShippingCountriesAreTheAllowedCountries(): void
    {
        $this->assertSame(self::SHIPPING_COUNTRIES, $this->createHelper(true)->getShippingCountryIds());
        $this->assertSame(self::SHIPPING_COUNTRIES, $this->createHelper(false)->getShippingCountryIds());
    }

    /**
     * If the module is enabled, billing addresses are allowed in the countries of "European Union Countries".
     */
    public function testBillingCountriesAreTheEuCountriesIfEnabled(): void
    {
        $helper = $this->createHelper(true, 'DE,AT', ' AT, DE ,FR,,IT');

        $this->assertTrue($helper->isEnabled());
        $this->assertSame(self::EU_COUNTRIES, $helper->getEuCountryIds());
        $this->assertSame(self::EU_COUNTRIES, $helper->getBillingCountryIds());
        $this->assertSame(['FR', 'IT'], $helper->getAdditionalBillingCountryIds());
        $this->assertSame(['DE', 'AT', 'FR', 'IT'], $helper->getAddressCountryIds());
    }

    /**
     * If the module is disabled, billing addresses are allowed in the same countries as shipping addresses.
     */
    public function testBillingCountriesAreTheShippingCountriesIfDisabled(): void
    {
        $helper = $this->createHelper(false);

        $this->assertFalse($helper->isEnabled());
        $this->assertSame(self::SHIPPING_COUNTRIES, $helper->getBillingCountryIds());
        $this->assertSame([], $helper->getAdditionalBillingCountryIds());
        $this->assertSame(self::SHIPPING_COUNTRIES, $helper->getAddressCountryIds());
    }

    /**
     * Without countries in "European Union Countries", billing addresses are allowed in the countries for shipping.
     */
    public function testBillingCountriesAreTheShippingCountriesWithoutEuCountries(): void
    {
        $helper = $this->createHelper(true, 'DE,AT', '');

        $this->assertSame(self::SHIPPING_COUNTRIES, $helper->getBillingCountryIds());
        $this->assertSame([], $helper->getAdditionalBillingCountryIds());
    }

    /**
     * Checks single countries for the types of addresses.
     */
    public function testChecksCountriesForTheTypesOfAddresses(): void
    {
        $helper = $this->createHelper(true);

        $this->assertTrue($helper->isShippingCountry('DE'));
        $this->assertFalse($helper->isShippingCountry('FR'));
        $this->assertFalse($helper->isShippingCountry(null));
        $this->assertTrue($helper->isBillingCountry('FR'));
        $this->assertTrue($helper->isBillingCountry('DE'));
        $this->assertFalse($helper->isBillingCountry('CH'));
        $this->assertFalse($helper->isBillingCountry(null));

        $helper = $this->createHelper(false);

        $this->assertFalse($helper->isBillingCountry('FR'));
        $this->assertTrue($helper->isBillingCountry('AT'));
    }
}
