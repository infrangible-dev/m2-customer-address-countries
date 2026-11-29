<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit\Model;

use Infrangible\CustomerAddressCountries\Model\CheckoutConfigProvider;
use Infrangible\CustomerAddressCountries\Test\Unit\HelperTestCase;

/**
 * Tests the countries that the checkout filters the saved addresses of the customer with.
 */
class CheckoutConfigProviderTest extends HelperTestCase
{
    /**
     * If the module is enabled, the checkout gets the countries for shipping and billing.
     */
    public function testProvidesTheCountriesIfEnabled(): void
    {
        $this->assertSame(
            [
                CheckoutConfigProvider::CONFIG_KEY => [
                    'shippingCountryIds' => self::SHIPPING_COUNTRIES,
                    'billingCountryIds'  => self::EU_COUNTRIES
                ]
            ],
            (new CheckoutConfigProvider($this->createHelper(true)))->getConfig()
        );
    }

    /**
     * If the module is disabled, the checkout gets no countries and lists all addresses.
     */
    public function testProvidesNothingIfDisabled(): void
    {
        $this->assertSame([], (new CheckoutConfigProvider($this->createHelper(false)))->getConfig());
    }
}
